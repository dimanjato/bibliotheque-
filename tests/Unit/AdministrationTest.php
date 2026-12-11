<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Administration;
use PDO;
use PHPUnit\Framework\TestCase;

class AdministrationTest extends TestCase
{
    /** @var PDO */
    private $connexion;

    /** @var Administration */
    private $administrationModel;

    protected function setUp(): void
    {
        $this->connexion = new PDO('sqlite::memory:');
        $this->connexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->creerSchema();
        $this->administrationModel = new Administration($this->connexion);
    }

    public function testCreateStaffAccountHashesPasswordAndAssignsRequestedRole(): void
    {
        $idUtilisateur = $this->administrationModel->createStaffAccount(
            'Bibliothecaire Test',
            'bibliothecaire@test.local',
            'motdepasse-test',
            'Bibliothecaire'
        );
        $requetePreparee = $this->connexion->prepare(
            'SELECT u.pwd_hash, u.statut, r.nom AS role_nom
             FROM utilisateur u INNER JOIN role r ON r.id = u.id_role
             WHERE u.id = ?'
        );
        $requetePreparee->execute([$idUtilisateur]);
        $compte = $requetePreparee->fetch(PDO::FETCH_ASSOC);

        self::assertIsArray($compte);
        self::assertTrue(password_verify('motdepasse-test', (string) $compte['pwd_hash']));
        self::assertNotSame('motdepasse-test', $compte['pwd_hash']);
        self::assertSame('actif', $compte['statut']);
        self::assertSame('Bibliothecaire', $compte['role_nom']);
    }

    public function testStaffAccountsCanBeSortedByNameAndEmail(): void
    {
        $this->creerBibliothecaire();
        $this->creerCompteStaff('Admin Secondaire', 'z-admin@test.local', 1);

        $parNom = $this->administrationModel->getStaffAccounts('nom', 'asc');
        self::assertSame('Admin Secondaire', $parNom[0]['nom']);

        $parEmail = $this->administrationModel->getStaffAccounts('email', 'desc');
        self::assertSame('z-admin@test.local', $parEmail[0]['email']);

        $triInconnu = $this->administrationModel->getStaffAccounts('injection SQL', 'desc');
        self::assertSame(
            array_column($parNom, 'nom'),
            array_column($triInconnu, 'nom')
        );
    }

    public function testDeleteStaffAccountProtectsTheConnectedAndLastAdministrator(): void
    {
        $this->creerAdministrateur('Premier admin', 'premier-admin@test.local');
        $this->creerAdministrateur('Dernier admin', 'dernier-admin@test.local');

        self::assertFalse($this->administrationModel->deleteStaffAccount(1, 1));
        self::assertTrue($this->administrationModel->deleteStaffAccount(2, 1));
        self::assertFalse($this->administrationModel->deleteStaffAccount(1, 2));
        self::assertSame(1, (int) $this->connexion->query('SELECT COUNT(*) FROM utilisateur')->fetchColumn());
    }

    public function testDeleteStaffAccountCanRemoveAnUnusedLibrarian(): void
    {
        $this->creerAdministrateur('Admin', 'admin@test.local');
        $this->creerBibliothecaire();

        self::assertTrue($this->administrationModel->deleteStaffAccount(2, 1));
        self::assertSame(1, (int) $this->connexion->query('SELECT COUNT(*) FROM utilisateur')->fetchColumn());
    }

    private function creerSchema(): void
    {
        $this->connexion->exec(
            'CREATE TABLE role (id INTEGER PRIMARY KEY AUTOINCREMENT, nom TEXT NOT NULL UNIQUE);
             CREATE TABLE utilisateur (
                 id INTEGER PRIMARY KEY AUTOINCREMENT, nom TEXT NOT NULL, email TEXT NOT NULL UNIQUE,
                 pwd_hash TEXT NOT NULL, id_role INTEGER NOT NULL, statut TEXT, date_inscription TEXT
             );
             CREATE TABLE auth_token (id INTEGER PRIMARY KEY, id_utilisateur INTEGER);
             CREATE TABLE emprunt (id INTEGER PRIMARY KEY, id_utilisateur INTEGER);
             CREATE TABLE avis (id INTEGER PRIMARY KEY, id_utilisateur INTEGER);
             CREATE TABLE favori (id INTEGER PRIMARY KEY, id_utilisateur INTEGER);
             CREATE TABLE employer (id INTEGER PRIMARY KEY, id_utilisateur INTEGER);
             CREATE TABLE livre (id INTEGER PRIMARY KEY);
             CREATE TABLE exemplaire (id INTEGER PRIMARY KEY, disponible INTEGER, etat TEXT);
             CREATE TABLE auteur (id INTEGER PRIMARY KEY, nom TEXT, prenom TEXT);
             CREATE TABLE genre (id INTEGER PRIMARY KEY);
             INSERT INTO role (id, nom) VALUES (1, "Administrateur"), (2, "Bibliothecaire"), (3, "Utilisateur")'
        );
    }

    private function creerAdministrateur(string $nom, string $email): void
    {
        $this->creerCompteStaff($nom, $email, 1);
    }

    private function creerBibliothecaire(): void
    {
        $this->creerCompteStaff('Bibliothecaire', 'bibliothecaire@test.local', 2);
    }

    private function creerCompteStaff(string $nom, string $email, int $idRole): void
    {
        $requetePreparee = $this->connexion->prepare(
            'INSERT INTO utilisateur (nom, email, pwd_hash, id_role, statut, date_inscription)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $requetePreparee->execute([$nom, $email, password_hash('motdepasse-test', PASSWORD_DEFAULT), $idRole, 'actif', date('Y-m-d H:i:s')]);
    }
}

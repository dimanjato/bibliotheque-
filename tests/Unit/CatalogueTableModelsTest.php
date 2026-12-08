<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\AuthToken;
use App\Model\Categorie;
use App\Model\Exemplaire;
use App\Model\Genre;
use App\Model\Rayon;
use App\Model\Role;
use PDO;
use PHPUnit\Framework\TestCase;

class CatalogueTableModelsTest extends TestCase
{
    /** @var PDO */
    private $db;

    protected function setUp(): void
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->exec(
            'CREATE TABLE categorie (id INTEGER PRIMARY KEY AUTOINCREMENT, nom TEXT NOT NULL UNIQUE);
             CREATE TABLE genre (id INTEGER PRIMARY KEY AUTOINCREMENT, nom TEXT NOT NULL UNIQUE, id_categorie INTEGER);
             CREATE TABLE rayon (id INTEGER PRIMARY KEY AUTOINCREMENT, nom TEXT NOT NULL UNIQUE);
             CREATE TABLE livre (id INTEGER PRIMARY KEY AUTOINCREMENT, id_genre INTEGER, id_rayon INTEGER, rayon TEXT);
             CREATE TABLE exemplaire (
                 id INTEGER PRIMARY KEY AUTOINCREMENT, id_livre INTEGER, code_inventaire TEXT,
                 etat TEXT, disponible INTEGER, cree_le TEXT
             );
             CREATE TABLE emprunt (id INTEGER PRIMARY KEY AUTOINCREMENT, id_exemplaire INTEGER, id_livre INTEGER);
             CREATE TABLE emprunt_livre (
                 id INTEGER PRIMARY KEY AUTOINCREMENT, id_emprunt INTEGER, id_livre INTEGER,
                 id_exemplaire INTEGER, statut TEXT
             );
             CREATE TABLE role (id INTEGER PRIMARY KEY AUTOINCREMENT, nom TEXT NOT NULL UNIQUE);
             CREATE TABLE utilisateur (id INTEGER PRIMARY KEY AUTOINCREMENT, id_role INTEGER);
             CREATE TABLE auth_token (
                 id INTEGER PRIMARY KEY AUTOINCREMENT, id_utilisateur INTEGER, code TEXT, expire_le TEXT, cree_le TEXT
             );
             INSERT INTO livre (id, id_genre, id_rayon, rayon) VALUES (1, NULL, NULL, \"A1\");
             INSERT INTO exemplaire (id, id_livre, code_inventaire, etat, disponible)
                 VALUES (1, 1, \"INV-1\", \"bon_etat\", 1)'
        );
    }

    public function testTaxonomyModelsKeepValidationAndReferenceGuards(): void
    {
        $categories = new Categorie($this->db);
        $genres = new Genre($this->db);
        $rayons = new Rayon($this->db);

        self::assertTrue($categories->create('Fiction'));
        self::assertFalse($categories->create('Fiction'));
        self::assertTrue($genres->create('Roman', 1));
        self::assertFalse($categories->delete(1));
        self::assertTrue($rayons->create('A1'));
        self::assertSame(1, $rayons->getOrCreateId('A1'));
        self::assertFalse($rayons->delete(1));
    }

    public function testExemplaireModelOwnsReservationAndAvailabilityTransitions(): void
    {
        $exemplaires = new Exemplaire($this->db);

        self::assertSame(1, $exemplaires->countAvailable());
        self::assertTrue($exemplaires->reserve(1, 1));
        self::assertFalse($exemplaires->reserve(1, 1));
        self::assertSame(0, $exemplaires->countAvailable());
        self::assertTrue($exemplaires->markReturned(1, 'abime'));
        self::assertSame(0, $exemplaires->countAvailable());
        self::assertTrue($exemplaires->markReturned(1, 'bon_etat'));
        self::assertSame(1, $exemplaires->countAvailable());
    }

    public function testExemplaireModelCountsPendingReservationsSeparatelyFromCurrentLoans(): void
    {
        $this->db->exec(
            "INSERT INTO emprunt_livre (id_emprunt, id_livre, id_exemplaire, statut)
             VALUES (1, 1, 1, 'en_attente'), (2, 1, 1, 'en_cours')"
        );

        self::assertSame(
            ['reserves' => 1, 'en_cours' => 1],
            (new Exemplaire($this->db))->getReservationStatsByLivre(1)
        );
    }

    public function testRoleAndAuthTokenModelsKeepOperationsOutOfUtilisateur(): void
    {
        $roleModel = new Role($this->db);
        $idRole = $roleModel->getOrCreateId('Utilisateur');
        self::assertSame($idRole, $roleModel->getIdByName('Utilisateur'));

        $this->db->exec('INSERT INTO utilisateur (id_role) VALUES (1)');
        self::assertSame(1, $roleModel->countUsersByName('Utilisateur'));

        $tokenModel = new AuthToken($this->db);
        $code = $tokenModel->create(1);
        self::assertMatchesRegularExpression('/^[0-9]{6}$/', $code);
        self::assertNotNull($tokenModel->getValid(1, $code));
        $tokenModel->deleteByUser(1);
        self::assertNull($tokenModel->getValid(1, $code));
    }
}

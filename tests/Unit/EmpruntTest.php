<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Emprunt;
use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class EmpruntTest extends TestCase
{
    /** @var PDO */
    private $connexion;

    /** @var Emprunt */
    private $empruntModel;

    protected function setUp(): void
    {
        $this->connexion = new PDO('sqlite::memory:');
        $this->connexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->creerSchema();
        $this->empruntModel = new Emprunt($this->connexion);
    }

    public function testCreateDemandeDoesNotReserveAnUnavailableExemplaire(): void
    {
        $this->connexion->exec('UPDATE exemplaire SET disponible = 0 WHERE id = 1');

        try {
            $this->empruntModel->createDemande(1, 1, 1, 14);
            self::fail('Une demande ne doit pas prendre un exemplaire indisponible.');
        } catch (RuntimeException $exception) {
            self::assertSame('Aucun exemplaire disponible pour cette demande.', $exception->getMessage());
        }

        self::assertSame(0, (int) $this->connexion->query('SELECT COUNT(*) FROM emprunt')->fetchColumn());
        self::assertSame(0, (int) $this->connexion->query('SELECT disponible FROM exemplaire WHERE id = 1')->fetchColumn());
    }

    public function testCreateDemandeReservesTheExemplaireAndCreatesPendingLoan(): void
    {
        $idEmprunt = $this->empruntModel->createDemande(1, 1, 1, 21);
        $emprunt = $this->empruntModel->getEmpruntById($idEmprunt);

        self::assertSame(0, (int) $this->connexion->query('SELECT disponible FROM exemplaire WHERE id = 1')->fetchColumn());
        self::assertNotNull($emprunt);
        self::assertSame('en_attente', $emprunt['statut']);
        self::assertSame(
            date('Y-m-d H:i:s', strtotime((string) $emprunt['date_emp'] . ' +21 days')),
            $emprunt['date_retour_prevue']
        );
    }

    public function testValidateEmpruntReportsWhenThePendingStateChangedBeforeUpdate(): void
    {
        $this->creerEmprunt('en_attente');
        $this->connexion->exec(
            "CREATE TRIGGER annuler_validation_concurrente
             BEFORE UPDATE OF statut ON emprunt
             WHEN OLD.statut = 'en_attente' AND NEW.statut = 'en_cours'
             BEGIN
                 UPDATE emprunt SET statut = 'annule' WHERE id = OLD.id;
                 SELECT RAISE(IGNORE);
             END"
        );

        self::assertFalse($this->empruntModel->validateEmprunt(1, 14));
    }

    public function testRenewEmpruntRejectsAnOngoingLoanWithoutAPlannedReturnDate(): void
    {
        $this->creerEmprunt('en_cours');
        $this->connexion->exec("UPDATE emprunt SET date_retour_prevue = '' WHERE id = 1");

        self::assertFalse($this->empruntModel->renewEmprunt(1, 7, 1));
    }

    public function testRenewEmpruntExtendsAnOnTimeLoanWithinItsRenewalLimit(): void
    {
        $this->creerEmprunt('en_cours');
        $dateRetourPrevue = date('Y-m-d H:i:s', strtotime('+2 days'));
        $this->connexion->prepare('UPDATE emprunt SET date_retour_prevue = ? WHERE id = 1')
            ->execute([$dateRetourPrevue]);

        self::assertTrue($this->empruntModel->renewEmprunt(1, 7, 1));
        self::assertSame(
            date('Y-m-d H:i:s', strtotime($dateRetourPrevue . ' +7 days')),
            $this->connexion->query('SELECT date_retour_prevue FROM emprunt WHERE id = 1')->fetchColumn()
        );
        self::assertSame(1, (int) $this->connexion->query('SELECT nombre_renouvellements FROM emprunt WHERE id = 1')->fetchColumn());
    }

    public function testReturnEmpruntDoesNotChangeExemplaireWhenLoanStateChanged(): void
    {
        $this->creerEmprunt('en_cours');
        $this->connexion->exec(
            "CREATE TRIGGER annuler_retour_concurrent
             BEFORE UPDATE OF statut ON emprunt
             WHEN OLD.statut = 'en_cours' AND NEW.statut = 'rendu'
             BEGIN
                 UPDATE emprunt SET statut = 'annule' WHERE id = OLD.id;
                 SELECT RAISE(IGNORE);
             END"
        );

        self::assertFalse($this->empruntModel->returnEmprunt(1, 'abime', 0.20));
        self::assertSame('en_cours', $this->getStatutEmprunt());
        self::assertSame('bon_etat', $this->connexion->query('SELECT etat FROM exemplaire WHERE id = 1')->fetchColumn());
        self::assertSame(0, (int) $this->connexion->query('SELECT disponible FROM exemplaire WHERE id = 1')->fetchColumn());
    }

    public function testCancelEmpruntDoesNotReleaseExemplaireWhenLoanStateChanged(): void
    {
        $this->creerEmprunt('en_cours');
        $this->connexion->exec(
            "CREATE TRIGGER terminer_annulation_concurrente
             BEFORE UPDATE OF statut ON emprunt
             WHEN OLD.statut = 'en_cours' AND NEW.statut = 'annule'
             BEGIN
                 UPDATE emprunt SET statut = 'rendu' WHERE id = OLD.id;
                 SELECT RAISE(IGNORE);
             END"
        );

        self::assertFalse($this->empruntModel->cancelEmprunt(1));
        self::assertSame('en_cours', $this->getStatutEmprunt());
        self::assertSame(0, (int) $this->connexion->query('SELECT disponible FROM exemplaire WHERE id = 1')->fetchColumn());
    }

    private function creerSchema(): void
    {
        $this->connexion->exec(
            'CREATE TABLE auteur (id INTEGER PRIMARY KEY, nom TEXT, prenom TEXT);
             CREATE TABLE genre (id INTEGER PRIMARY KEY, nom TEXT);
             CREATE TABLE livre (id INTEGER PRIMARY KEY, titre TEXT, couverture TEXT, rayon TEXT, id_auteur INTEGER, id_genre INTEGER);
             CREATE TABLE utilisateur (id INTEGER PRIMARY KEY, nom TEXT, email TEXT);
             CREATE TABLE exemplaire (id INTEGER PRIMARY KEY, id_livre INTEGER, code_inventaire TEXT, etat TEXT, disponible INTEGER);
             CREATE TABLE emprunt (
                 id INTEGER PRIMARY KEY AUTOINCREMENT, id_livre INTEGER, id_utilisateur INTEGER, id_exemplaire INTEGER,
                 date_emp TEXT, date_retour_prevue TEXT NOT NULL, statut TEXT, nombre_renouvellements INTEGER, penalite REAL,
                 date_validation TEXT, date_rendu TEXT, date_retour_effective TEXT
             )'
        );

        $this->connexion->exec(
            "INSERT INTO auteur (id, nom, prenom) VALUES (1, 'Auteur', 'Test');
             INSERT INTO genre (id, nom) VALUES (1, 'Roman');
             INSERT INTO livre (id, titre, couverture, rayon, id_auteur, id_genre)
                 VALUES (1, 'Livre test', '', 'A1', 1, 1);
             INSERT INTO utilisateur (id, nom, email) VALUES (1, 'Lecteur test', 'lecteur@test.local');
             INSERT INTO exemplaire (id, id_livre, code_inventaire, etat, disponible)
                 VALUES (1, 1, 'INV-001', 'bon_etat', 1)"
        );
    }

    private function creerEmprunt(string $statut): void
    {
        $dateRetourPrevue = date('Y-m-d H:i:s');
        $requete = $this->connexion->prepare(
            'INSERT INTO emprunt
                (id_livre, id_utilisateur, id_exemplaire, date_emp, date_retour_prevue, statut,
                 nombre_renouvellements, penalite)
             VALUES (1, 1, 1, ?, ?, ?, 0, 0)'
        );
        $requete->execute([date('Y-m-d H:i:s'), $dateRetourPrevue, $statut]);
    }

    private function getStatutEmprunt(): string
    {
        return (string) $this->connexion->query('SELECT statut FROM emprunt WHERE id = 1')->fetchColumn();
    }
}

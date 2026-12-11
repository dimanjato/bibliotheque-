<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Livre;
use PDO;
use PHPUnit\Framework\TestCase;

class LivreCorbeilleTest extends TestCase
{
    private PDO $connexion;
    private Livre $livreModel;

    protected function setUp(): void
    {
        $this->connexion = new PDO('sqlite::memory:');
        $this->connexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $this->connexion->exec(
            "CREATE TABLE auteur (id INTEGER PRIMARY KEY, nom TEXT, prenom TEXT);
             CREATE TABLE genre (id INTEGER PRIMARY KEY, nom TEXT);
             CREATE TABLE editeur (id INTEGER PRIMARY KEY, nom TEXT);
             CREATE TABLE rayon (id INTEGER PRIMARY KEY, nom TEXT);
             CREATE TABLE utilisateur (id INTEGER PRIMARY KEY, nom TEXT);
             CREATE TABLE favori (id INTEGER PRIMARY KEY, id_livre INTEGER);
             CREATE TABLE avis (id INTEGER PRIMARY KEY, id_livre INTEGER);
             CREATE TABLE livre (
                 id INTEGER PRIMARY KEY,
                 titre TEXT,
                 annee_pub INTEGER,
                 resume TEXT,
                 couverture TEXT,
                 rayon TEXT,
                 id_auteur INTEGER,
                 id_genre INTEGER,
                 id_editeur INTEGER,
                 id_rayon INTEGER
             );
             CREATE TABLE emprunt_livre (id INTEGER PRIMARY KEY, id_livre INTEGER, statut TEXT);
             CREATE TABLE exemplaire (
                 id INTEGER PRIMARY KEY,
                 id_livre INTEGER,
                 code_inventaire TEXT,
                 etat TEXT,
                 disponible INTEGER
             );
             CREATE TABLE etat_livre (id INTEGER PRIMARY KEY AUTOINCREMENT, libelle TEXT NOT NULL UNIQUE);
             CREATE TABLE livre_etat (
                 id INTEGER PRIMARY KEY AUTOINCREMENT,
                 id_livre INTEGER NOT NULL,
                 daty TEXT NOT NULL,
                 id_etat INTEGER NOT NULL,
                 raison TEXT
             );
             CREATE TABLE journal_suppression_livre (
                 id INTEGER PRIMARY KEY AUTOINCREMENT,
                 id_livre_original INTEGER NOT NULL,
                 titre TEXT NOT NULL,
                 auteur TEXT,
                 id_administrateur INTEGER,
                 date_suppression TEXT NOT NULL,
                 raison TEXT
             );
             INSERT INTO auteur (id, nom, prenom) VALUES (1, 'Auteur', 'Test');
             INSERT INTO genre (id, nom) VALUES (1, 'Roman');
             INSERT INTO rayon (id, nom) VALUES (1, 'Rayon A');
             INSERT INTO utilisateur (id, nom) VALUES (1, 'Administrateur Test');
             INSERT INTO livre (id, titre, annee_pub, id_auteur, id_genre, id_rayon)
             VALUES (1, 'Livre test', 2020, 1, 1, 1);
             INSERT INTO etat_livre (libelle) VALUES ('Actif');
             INSERT INTO etat_livre (libelle) VALUES ('Supprime');"
        );

        $this->livreModel = new Livre($this->connexion);
    }

    public function testBookCanBeMovedToTrashAndRestored(): void
    {
        self::assertSame(1, count($this->livreModel->getLivres()));
        self::assertTrue($this->livreModel->deleteLivre(1));
        self::assertSame([], $this->livreModel->getLivres());
        self::assertSame(1, count($this->livreModel->getLivresSupprimes()));

        self::assertTrue($this->livreModel->restaurerLivre(1));
        self::assertSame(1, count($this->livreModel->getLivres()));
        self::assertSame([], $this->livreModel->getLivresSupprimes());
    }

    public function testLowStockUsesConfiguredThreshold(): void
    {
        self::assertCount(1, $this->livreModel->getLivresStockBas(2));
        self::assertSame(1, $this->livreModel->countLivresStockBas(2));

        $this->connexion->exec(
            "INSERT INTO exemplaire (id, id_livre, code_inventaire, etat, disponible)
             VALUES (1, 1, 'AUTO-1', 'neuf', 1)"
        );

        self::assertCount(0, $this->livreModel->getLivresStockBas(0));
        self::assertCount(0, $this->livreModel->getLivres('', null, null, '', '', 0));
        self::assertCount(1, $this->livreModel->getLivresStockBas(1));
        self::assertCount(1, $this->livreModel->getLivres('', null, null, '', '', 1));
        self::assertSame(1, $this->livreModel->countLivresStockBas(1));

        $this->connexion->exec(
            "INSERT INTO exemplaire (id, id_livre, code_inventaire, etat, disponible)
             VALUES (2, 1, 'AUTO-2', 'bon_etat', 1)"
        );

        self::assertCount(0, $this->livreModel->getLivresStockBas(1));
        self::assertCount(0, $this->livreModel->getLivres('', null, null, '', '', 1));
        self::assertCount(1, $this->livreModel->getLivresStockBas(2));
        self::assertCount(1, $this->livreModel->getLivres('', null, null, '', '', 2));
        self::assertSame(1, $this->livreModel->countLivresStockBas(2));
    }

    public function testDefinitiveDeletionRemovesBookAndWritesJournal(): void
    {
        self::assertTrue($this->livreModel->deleteLivre(1));
        self::assertTrue($this->livreModel->supprimerDefinitivementLivre(1, 1));

        self::assertSame(0, (int) $this->connexion->query(
            'SELECT COUNT(*) FROM livre WHERE id = 1'
        )->fetchColumn());

        $journal = $this->livreModel->getJournalSuppressionsLivres();
        self::assertCount(1, $journal);
        self::assertSame('Livre test', $journal[0]['titre']);
        self::assertSame('Administrateur Test', $journal[0]['administrateur_nom']);
    }
}

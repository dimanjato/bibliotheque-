<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Livre;
use InvalidArgumentException;
use PDO;
use PHPUnit\Framework\TestCase;

class LivreTest extends TestCase
{
    /** @var PDO */
    private $database;

    /** @var Livre */
    private $model;

    protected function setUp(): void
    {
        $this->database = new PDO('sqlite::memory:');
        $this->database->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->database->exec(
            'CREATE TABLE rayon (id INTEGER PRIMARY KEY AUTOINCREMENT, nom TEXT NOT NULL UNIQUE);
             CREATE TABLE auteur (id INTEGER PRIMARY KEY, nom TEXT, prenom TEXT);
             CREATE TABLE genre (id INTEGER PRIMARY KEY, nom TEXT);
             CREATE TABLE editeur (id INTEGER PRIMARY KEY, nom TEXT);
             CREATE TABLE livre (
                 id INTEGER PRIMARY KEY AUTOINCREMENT,
                 titre TEXT NOT NULL,
                 id_auteur INTEGER NOT NULL,
                 annee_pub INTEGER,
                 id_genre INTEGER NOT NULL,
                 id_editeur INTEGER,
                 resume TEXT,
                 couverture TEXT,
                 rayon TEXT,
                 id_rayon INTEGER
             );
             CREATE TABLE exemplaire (
                 id INTEGER PRIMARY KEY AUTOINCREMENT,
                 id_livre INTEGER NOT NULL,
                 code_inventaire TEXT NOT NULL UNIQUE,
                 etat TEXT NOT NULL,
                 disponible INTEGER NOT NULL,
                 cree_le TEXT NOT NULL
             );
             CREATE TABLE emprunt_livre (
                 id INTEGER PRIMARY KEY AUTOINCREMENT,
                 id_emprunt INTEGER,
                 id_livre INTEGER,
                 statut TEXT
             );
             INSERT INTO auteur (id, nom, prenom) VALUES (1, "Auteur", "Test");
             INSERT INTO genre (id, nom) VALUES (1, "Roman")'
        );
        $this->model = new Livre($this->database);
    }

    public function testCreatingBookCreatesOneAvailableInitialCopy(): void
    {
        $idLivre = $this->model->createLivre('Livre neuf', 1, null, 1, null, '', '', 'A1');
        $exemplaire = $this->database->query(
            'SELECT id_livre, code_inventaire, etat, disponible FROM exemplaire'
        )->fetch(PDO::FETCH_ASSOC);

        self::assertSame(1, (int) $this->database->query('SELECT COUNT(*) FROM exemplaire')->fetchColumn());
        self::assertSame($idLivre, (int) $exemplaire['id_livre']);
        self::assertSame('AUTO-' . $idLivre, $exemplaire['code_inventaire']);
        self::assertSame('neuf', $exemplaire['etat']);
        self::assertSame(1, (int) $exemplaire['disponible']);
    }

    public function testCreatingBookAvoidsAnExistingInventoryCode(): void
    {
        $this->database->exec(
            "INSERT INTO exemplaire (id_livre, code_inventaire, etat, disponible, cree_le)
             VALUES (999, 'AUTO-1', 'neuf', 1, '2026-01-01 00:00:00')"
        );

        $idLivre = $this->model->createLivre('Livre neuf', 1, null, 1, null, '', '', 'A1');
        $codeInventaire = $this->database->query(
            'SELECT code_inventaire FROM exemplaire WHERE id_livre = ' . $idLivre
        )->fetchColumn();

        self::assertSame('AUTO-1-1', $codeInventaire);
    }

    public function testBookIsReportedAsReservedWhileItsRequestIsPending(): void
    {
        $idLivre = $this->model->createLivre('Livre réservé', 1, null, 1, null, '', '', 'A1');
        $this->database->exec('UPDATE exemplaire SET disponible = 0 WHERE id_livre = ' . $idLivre);
        $this->database->prepare(
            "INSERT INTO emprunt_livre (id_emprunt, id_livre, statut) VALUES (1, ?, 'en_attente')"
        )->execute([$idLivre]);

        $livre = $this->model->getLivreById($idLivre);

        self::assertNotNull($livre);
        self::assertSame(1, $livre['est_reserve']);
        self::assertSame('reserve', $livre['statut_disponibilite']);
        self::assertSame(1, $livre['nombre_exemplaires_reserves']);
    }

    public function testCreatingBookRollsBackIfInitialCopyCannotBeCreated(): void
    {
        $this->database->exec(
            "CREATE TRIGGER refuser_exemplaire BEFORE INSERT ON exemplaire
             BEGIN SELECT RAISE(ABORT, 'insertion refusee'); END"
        );

        try {
            $this->model->createLivre('Livre sans exemplaire', 1, null, 1, null, '', '', 'A1');
            self::fail('La creation du livre doit echouer si son exemplaire ne peut pas etre cree.');
        } catch (\PDOException $exception) {
            self::assertSame(0, (int) $this->database->query('SELECT COUNT(*) FROM livre')->fetchColumn());
            self::assertSame(0, (int) $this->database->query('SELECT COUNT(*) FROM rayon')->fetchColumn());
            self::assertSame(0, (int) $this->database->query('SELECT COUNT(*) FROM exemplaire')->fetchColumn());
        }
    }

    public function testCurrentPublicationYearCanBeCreatedAndUpdated(): void
    {
        $anneeActuelle = (int) date('Y');
        $idLivre = $this->model->createLivre(
            'Livre test',
            1,
            $anneeActuelle,
            1,
            null,
            '',
            '',
            'A1'
        );

        self::assertSame(1, $idLivre);
        self::assertTrue($this->model->updateLivre(
            $idLivre,
            'Livre test modifie',
            1,
            $anneeActuelle,
            1,
            null,
            '',
            '',
            'A1'
        ));
        self::assertSame(
            $anneeActuelle,
            (int) $this->database->query('SELECT annee_pub FROM livre WHERE id = ' . $idLivre)->fetchColumn()
        );
    }

    public function testCreateRejectsPublicationYearAfterCurrentYear(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->model->createLivre('Livre futur', 1, (int) date('Y') + 1, 1, null, '', '', 'A1');
    }

    public function testUpdateRejectsPublicationYearAfterCurrentYearWithoutChangingBook(): void
    {
        $idLivre = $this->model->createLivre('Livre test', 1, null, 1, null, '', '', 'A1');

        try {
            $this->model->updateLivre(
                $idLivre,
                'Livre test modifie',
                1,
                (int) date('Y') + 1,
                1,
                null,
                '',
                '',
                'A1'
            );
            self::fail('Une annee de publication future doit etre rejetee.');
        } catch (InvalidArgumentException $exception) {
            self::assertSame('L’annee de publication ne peut pas etre dans le futur.', $exception->getMessage());
        }

        self::assertSame(
            'Livre test',
            $this->database->query('SELECT titre FROM livre WHERE id = ' . $idLivre)->fetchColumn()
        );
    }
}

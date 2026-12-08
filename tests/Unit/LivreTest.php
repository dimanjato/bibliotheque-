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
             )'
        );
        $this->model = new Livre($this->database);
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

<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Auteur;
use PDO;
use PHPUnit\Framework\TestCase;

class AuteurTest extends TestCase
{
    public function testCreateStoresTrimmedAuthorName(): void
    {
        $database = new PDO('sqlite::memory:');
        $database->exec('CREATE TABLE auteur (id INTEGER PRIMARY KEY AUTOINCREMENT, nom TEXT NOT NULL, prenom TEXT)');
        $model = new Auteur($database);

        $idAuteur = $model->create('  Camus ', ' Albert  ');

        self::assertSame(1, $idAuteur);
        self::assertSame(
            ['nom' => 'Camus', 'prenom' => 'Albert'],
            $database->query('SELECT nom, prenom FROM auteur WHERE id = ' . $idAuteur)->fetch(PDO::FETCH_ASSOC)
        );
    }

    public function testCreateRejectsMissingAuthorName(): void
    {
        $database = new PDO('sqlite::memory:');
        $database->exec('CREATE TABLE auteur (id INTEGER PRIMARY KEY AUTOINCREMENT, nom TEXT NOT NULL, prenom TEXT)');
        $model = new Auteur($database);

        self::assertNull($model->create('   ', 'Albert'));
        self::assertSame(0, (int) $database->query('SELECT COUNT(*) FROM auteur')->fetchColumn());
    }
}

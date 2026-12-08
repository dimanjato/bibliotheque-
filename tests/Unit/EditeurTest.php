<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Editeur;
use PDO;
use PHPUnit\Framework\TestCase;

class EditeurTest extends TestCase
{
    public function testCreateStoresTrimmedPublisherName(): void
    {
        $database = new PDO('sqlite::memory:');
        $database->exec('CREATE TABLE editeur (id INTEGER PRIMARY KEY AUTOINCREMENT, nom TEXT NOT NULL UNIQUE)');
        $model = new Editeur($database);

        $idEditeur = $model->create('  Gallimard  ');

        self::assertSame(1, $idEditeur);
        self::assertSame(
            'Gallimard',
            $database->query('SELECT nom FROM editeur WHERE id = ' . $idEditeur)->fetchColumn()
        );
    }

    public function testCreateRejectsMissingOrDuplicatePublisherName(): void
    {
        $database = new PDO('sqlite::memory:');
        $database->exec('CREATE TABLE editeur (id INTEGER PRIMARY KEY AUTOINCREMENT, nom TEXT NOT NULL UNIQUE)');
        $model = new Editeur($database);

        self::assertNull($model->create('   '));
        self::assertSame(1, $model->create('Gallimard'));
        self::assertNull($model->create(' gallimard '));
        self::assertSame(1, (int) $database->query('SELECT COUNT(*) FROM editeur')->fetchColumn());
    }
}

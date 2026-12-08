<?php

declare(strict_types=1);

namespace Tests\Unit;

use PDO;
use PHPUnit\Framework\TestCase;

class AdminTaxonomyMigrationTest extends TestCase
{
    public function testMigrationAddsCategoriesAndRayonsAndLinksExistingRecords(): void
    {
        $connexion = new PDO('sqlite::memory:');
        $connexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $connexion->exec(
            'CREATE TABLE genre (id INTEGER PRIMARY KEY, nom TEXT NOT NULL UNIQUE);
             CREATE TABLE livre (id INTEGER PRIMARY KEY, rayon TEXT);
             INSERT INTO genre (id, nom) VALUES (1, "Roman");
             INSERT INTO livre (id, rayon) VALUES (1, "Rayon A - Etageres 1")'
        );
        $migration = file_get_contents(__DIR__ . '/../../migrations/07-20261208-admin-taxonomies.sql');

        self::assertIsString($migration);
        $connexion->exec($migration);

        self::assertSame(
            1,
            (int) $connexion->query(
                "SELECT COUNT(*) FROM genre g
                 INNER JOIN categorie c ON c.id = g.id_categorie
                 WHERE g.nom = 'Roman' AND c.nom = 'Non classe'"
            )->fetchColumn()
        );
        self::assertSame(
            1,
            (int) $connexion->query(
                "SELECT COUNT(*) FROM livre l
                 INNER JOIN rayon r ON r.id = l.id_rayon
                 WHERE l.rayon = r.nom AND r.nom = 'Rayon A - Etageres 1'"
            )->fetchColumn()
        );
    }
}

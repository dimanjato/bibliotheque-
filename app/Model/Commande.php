<?php

declare(strict_types=1);

namespace App\Model;

use Flight;
use PDO;

class Commande
{
    public static function lister(): array
    {
        $pdo = Flight::db();
        return $pdo->query('SELECT * FROM commandes ORDER BY id')
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function trouver(int $id): ?array
    {
        $pdo = Flight::db();
        $stmt = $pdo->prepare('SELECT * FROM commandes WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($result === false) {
            return null;
        }

        return $result;
    }

    public static function creer(array $data): int
    {
        $pdo = Flight::db();
        $stmt = $pdo->prepare('INSERT INTO commandes (client, montant, statut, date_cmd) VALUES (:client, :montant, :statut, :date_cmd)');
        $stmt->execute([
            'client'   => $data['client'],
            'montant'  => $data['montant'],
            'statut'   => $data['statut'] ?? 'en_attente',
            'date_cmd' => $data['date_cmd']
        ]);

        return (int) $pdo->lastInsertId();
    }

    public static function modifier(int $id, array $data): bool
    {
        $pdo = Flight::db();
        $stmt = $pdo->prepare('UPDATE commandes SET client = :client, montant = :montant, statut = :statut, date_cmd = :date_cmd WHERE id = :id');
        $stmt->execute([
            'id'       => $id,
            'client'   => $data['client'],
            'montant'  => $data['montant'],
            'statut'   => $data['statut'],
            'date_cmd' => $data['date_cmd']
        ]);

        return $stmt->rowCount() > 0;
    }

    public static function supprimer(int $id): bool
    {
        $pdo = Flight::db();
        $stmt = $pdo->prepare('DELETE FROM commandes WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }
}

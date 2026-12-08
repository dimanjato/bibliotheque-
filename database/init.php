<?php
// database/init.php

$dbDir = __DIR__;
$dbFile = $dbDir . '/bibliotheque.sqlite';
$baseSql = $dbDir . '/base.sql';
$migrationsDir = $dbDir . '/migrations';

if (file_exists($dbFile)) {
    unlink($dbFile);
}

$pdo = new PDO('sqlite:' . $dbFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON;');

if (!file_exists($baseSql)) {
    fwrite(STDERR, "Erreur : base.sql introuvable dans {$dbDir}\n");
    exit(1);
}

echo "Application de base.sql...\n";
$pdo->exec(file_get_contents($baseSql));

$files = glob($migrationsDir . '/*.sql');
sort($files, SORT_NATURAL | SORT_FLAG_CASE);

$stmtLog = $pdo->prepare('INSERT OR IGNORE INTO _migrations (name, applied_at) VALUES (:name, :applied_at)');

foreach ($files as $file) {
    $filename = basename($file);
    if (str_ends_with($filename, '.mysql.sql')) {
        continue;
    }

    echo "Migration : {$filename}\n";
    $sql = file_get_contents($file);
    if (trim($sql) !== '') {
        $pdo->exec($sql);
    }

    $stmtLog->execute([
        ':name'       => $filename,
        ':applied_at' => gmdate('Y-m-d\TH:i:s.000\Z'),
    ]);
}

echo "Base de données initialisée avec succès : {$dbFile}\n";

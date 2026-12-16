<?php

/**
 * Imports a legacy Mawadi SQL dump into the staging database `mawadi_legacy`.
 *
 * Usage: php scripts/import-legacy-dump.php "..\mawadi_backup_2024-05-31 zone5-12 with transaction.sql"
 */
$dumpPath = $argv[1] ?? null;

if (! $dumpPath || ! is_file($dumpPath)) {
    fwrite(STDERR, 'Dump file not found: '.($dumpPath ?? '(none given)').PHP_EOL);
    exit(1);
}

$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '3306';
$user = getenv('DB_USERNAME') ?: 'root';
$pass = getenv('DB_PASSWORD') ?: '';
$db = getenv('LEGACY_DB_DATABASE') ?: 'mawadi_legacy';

try {
    $pdo = new PDO("mysql:host={$host};port={$port}", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$db}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `{$db}`");

    // Drop existing tables so the import is repeatable.
    foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
        $pdo->exec("DROP TABLE IF EXISTS `{$table}`");
    }

    $handle = fopen($dumpPath, 'r');
    $inCreate = false;
    $buffer = '';
    $statements = 0;

    while (($line = fgets($handle)) !== false) {
        $trimmed = trim($line);

        if ($trimmed === '' || str_starts_with($trimmed, '--')) {
            continue;
        }

        if (str_starts_with($trimmed, 'CREATE TABLE')) {
            $inCreate = true;
            $buffer = $line;

            continue;
        }

        if ($inCreate) {
            $buffer .= $line;
            if (str_starts_with($trimmed, ') ENGINE')) {
                $pdo->exec($buffer);
                $statements++;
                $inCreate = false;
                $buffer = '';
            }

            continue;
        }

        if (str_starts_with($trimmed, 'INSERT INTO')) {
            $pdo->exec($trimmed);
            $statements++;
        }
    }

    fclose($handle);

    echo "Imported {$statements} statements into `{$db}`.".PHP_EOL;

    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        $count = $pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
        printf('%-28s %6d rows%s', $table, $count, PHP_EOL);
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Import failed: '.$e->getMessage().PHP_EOL);
    exit(1);
}

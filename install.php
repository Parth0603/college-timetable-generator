<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/config/database.php';

// Run only the CREATE, INSERT, and UPDATE statements from the bundled scripts.
// Their reset commands are for manual local imports.
function installation_statements(string $file, string $pattern): array
{
    $sql = file_get_contents(__DIR__ . '/database/' . $file);
    if ($sql === false) {
        throw new RuntimeException('Could not read ' . $file);
    }
    $sql = preg_replace('/^\s*--[^\r\n]*/m', '', $sql);
    $statements = array_filter(array_map('trim', explode(';', $sql)), fn($sql) => preg_match($pattern, $sql));
    if (!$statements) {
        throw new RuntimeException('No installation statements found in ' . $file);
    }
    return $statements;
}

try {
    $db = db();
    $database = $db->query('SELECT DATABASE()')->fetchColumn();
    $lockName = 'timetable:install:' . sha1($database);
    $lock = $db->prepare('SELECT GET_LOCK(?, 30)');
    $lock->execute([$lockName]);
    if ((int)$lock->fetchColumn() !== 1) {
        throw new RuntimeException('Could not acquire the database setup lock.');
    }

    try {
        $schema = installation_statements('schema.sql', '/^CREATE TABLE /i');
        foreach ($schema as $statement) {
            $db->exec('CREATE TABLE IF NOT EXISTS ' . substr($statement, strlen('CREATE TABLE ')));
        }
        if (!$db->query("SHOW COLUMNS FROM subjects LIKE 'semester_hours'")->fetch()) {
            $db->exec('ALTER TABLE subjects ADD COLUMN semester_hours SMALLINT UNSIGNED NULL');
        }
        if (!$db->query("SHOW COLUMNS FROM teachers LIKE 'password_hash'")->fetch()) {
            $db->exec('ALTER TABLE teachers ADD COLUMN password_hash VARCHAR(255) NULL');
        }

        if ($db->query('SELECT 1 FROM admins LIMIT 1')->fetchColumn()) {
            echo "MySQL database is already initialized.\n";
        } else {
            $db->beginTransaction();
            foreach (installation_statements('sample_data.sql', '/^(INSERT INTO |UPDATE )/i') as $statement) {
                $db->exec($statement);
            }
            $db->commit();
            echo "MySQL schema and sample data are ready.\n";
        }
    } finally {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        $release = $db->prepare('SELECT RELEASE_LOCK(?)');
        $release->execute([$lockName]);
    }
} catch (Throwable $exception) {
    fwrite(STDERR, "MySQL setup failed. Check the configured URI, TLS certificate and schema permissions.\n");
    exit(1);
}

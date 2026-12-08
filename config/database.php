<?php
declare(strict_types=1);

function db(): PDO
{
    static $connection = null;
    if ($connection instanceof PDO) {
        return $connection;
    }

    $host = '127.0.0.1';
    $port = 3306;
    $database = 'timetable_generator';
    $username = 'root';
    $password = '';
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
    ];

    $url = getenv('MYSQL_URL');
    if ($url !== false && $url !== '') {
        $parts = parse_url($url);
        $host = $parts['host'] ?? '';
        $port = $parts['port'] ?? 3306;
        $database = rawurldecode(substr($parts['path'] ?? '', 1));
        $username = rawurldecode($parts['user'] ?? '');
        $password = rawurldecode($parts['pass'] ?? '');
        if (($parts['scheme'] ?? '') !== 'mysql'
            || !preg_match('/\A(?:[a-z0-9.-]+|\[[a-f0-9:]+\])\z/i', $host)
            || $port < 1 || $port > 65535
            || !preg_match('/\A[a-z0-9_-]+\z/i', $database)
            || $username === '') {
            throw new RuntimeException('MYSQL_URL must be a mysql:// URI with a host, username and database name.');
        }

        if (!in_array($host, ['localhost', '127.0.0.1', '[::1]'], true)) {
            $providerCa = '/etc/secrets/mysql-ca.pem';
            $options[PDO::MYSQL_ATTR_SSL_CA] = is_readable($providerCa)
                ? $providerCa
                : '/etc/ssl/certs/ca-certificates.crt';
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }
    } elseif (getenv('RENDER') === 'true' || getenv('DATABASE_URL')) {
        throw new RuntimeException('Set MYSQL_URL to the hosted MySQL database before deploying.');
    }

    $dsn = "mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4";
    $connection = new PDO($dsn, $username, $password, $options);
    return $connection;
}

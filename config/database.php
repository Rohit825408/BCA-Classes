<?php

/**
 * Secure PDO database connector.
 * Reads credentials from environment variables or an untracked
 * config/database.local.php file. Never hardcode production secrets here.
 */
function getPdoConnection(): ?PDO
{
    try {
        $localFile = __DIR__ . '/database.local.php';
        $fileConfig = is_file($localFile) ? require $localFile : [];
        if (!is_array($fileConfig)) {
            $fileConfig = [];
        }

        $host = getenv('BCA_DB_HOST') ?: (getenv('DB_HOST') ?: ($fileConfig['host'] ?? ''));
        $port = getenv('BCA_DB_PORT') ?: (getenv('DB_PORT') ?: ($fileConfig['port'] ?? '3306'));
        $name = getenv('BCA_DB_NAME') ?: (getenv('DB_NAME') ?: ($fileConfig['dbname'] ?? ''));
        $user = getenv('BCA_DB_USER') ?: (getenv('DB_USER') ?: ($fileConfig['user'] ?? ''));
        $pass = getenv('BCA_DB_PASS');
        if ($pass === false) {
            $pass = getenv('DB_PASS');
        }
        if ($pass === false) {
            $pass = $fileConfig['pass'] ?? '';
        }
        $charset = getenv('BCA_DB_CHARSET') ?: ($fileConfig['charset'] ?? 'utf8mb4');

        if ($host === '' || $name === '' || $user === '') {
            return null;
        }

        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $host, $port, $name, $charset);

        return new PDO($dsn, (string) $user, (string) $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (Throwable $e) {
        error_log('Database connection failed: ' . $e->getMessage());
        return null;
    }
}


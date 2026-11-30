<?php

declare(strict_types=1);

/**
 * Crea la base de datos MySQL configurada en .env si no existe e importa
 * database/sql/bodega_los_olivos_mysql.sql cuando la base está vacía (o con --reset).
 */
$root = dirname(__DIR__);
$envPath = $root.DIRECTORY_SEPARATOR.'.env';
if (! is_file($envPath)) {
    fwrite(STDERR, "Falta el archivo .env en {$root}. Copia .env.example a .env primero.\n");
    exit(1);
}

$cfg = [];
foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
    $t = trim($line);
    if ($t === '' || $t[0] === '#' || ! str_contains($t, '=')) {
        continue;
    }
    [$k, $v] = explode('=', $t, 2);
    $cfg[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
}

$driver = $cfg['DB_CONNECTION'] ?? 'mysql';
if ($driver !== 'mysql') {
    echo "SKIP_NON_MYSQL ({$driver})\n";
    exit(0);
}

$host = $cfg['DB_HOST'] ?? '127.0.0.1';
$port = $cfg['DB_PORT'] ?? '3306';
$db = getenv('NEXO_VERIFY_DB') ?: ($cfg['DB_DATABASE'] ?? 'bodega_los_olivos');
$user = $cfg['DB_USERNAME'] ?? 'root';
$pass = $cfg['DB_PASSWORD'] ?? '';
$reset = in_array('--reset', $argv, true) || getenv('NEXO_RESET_SQL') === '1';
$sqlFile = $root.DIRECTORY_SEPARATOR.'database'.DIRECTORY_SEPARATOR.'sql'.DIRECTORY_SEPARATOR.'bodega_los_olivos_mysql.sql';

try {
    $pdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
} catch (Throwable $e) {
    fwrite(
        STDERR,
        "No se pudo conectar a MySQL ({$host}:{$port} usuario '{$user}').\n"
        ."Inicia Laragon o XAMPP (servicio MySQL/MariaDB) e inténtalo nuevamente.\n"
        ."Detalle técnico: {$e->getMessage()}\n"
    );
    exit(2);
}

$safeDb = str_replace('`', '``', $db);
$pdo->exec("CREATE DATABASE IF NOT EXISTS `{$safeDb}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `{$safeDb}`");

$hasUsers = (bool) $pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();
$hasProducts = (bool) $pdo->query("SHOW TABLES LIKE 'products'")->fetchColumn();
$isEmpty = ! $hasUsers || ! $hasProducts || (
    (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0
    && (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn() === 0
);

if (($reset || $isEmpty) && is_file($sqlFile)) {
    $rawSql = (string) file_get_contents($sqlFile);
    $statements = [];
    $buf = '';
    $inStr = false;
    $escaped = false;
    $len = strlen($rawSql);

    for ($i = 0; $i < $len; $i++) {
        $ch = $rawSql[$i];
        if (! $inStr && $ch === '-' && $i + 1 < $len && $rawSql[$i + 1] === '-') {
            $nl = strpos($rawSql, "\n", $i);
            $i = $nl === false ? $len : $nl;
            continue;
        }
        if (! $inStr && $ch === '/' && $i + 1 < $len && $rawSql[$i + 1] === '*') {
            // Preserve conditional MySQL comments /*! ... */
            if ($i + 2 < $len && $rawSql[$i + 2] === '!') {
                // Keep reading until ; outside strings
            } else {
                $endC = strpos($rawSql, '*/', $i + 2);
                $i = $endC === false ? $len : $endC + 1;
                continue;
            }
        }
        if ($inStr) {
            if ($escaped) {
                $escaped = false;
            } elseif ($ch === '\\') {
                $escaped = true;
            } elseif ($ch === "'") {
                if ($i + 1 < $len && $rawSql[$i + 1] === "'") {
                    $buf .= "''";
                    $i++;
                    continue;
                }
                $inStr = false;
            }
            $buf .= $ch;
            continue;
        }
        if ($ch === "'") {
            $inStr = true;
            $buf .= $ch;
            continue;
        }
        if ($ch === ';') {
            $stmt = trim($buf);
            if ($stmt !== '') {
                if (preg_match('/^CREATE DATABASE/i', $stmt)) {
                    $stmt = "CREATE DATABASE IF NOT EXISTS `{$safeDb}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
                } elseif (preg_match('/^USE\s+`[^`]+`/i', $stmt)) {
                    $stmt = "USE `{$safeDb}`";
                }
                $statements[] = $stmt;
            }
            $buf = '';
            continue;
        }
        $buf .= $ch;
    }

    foreach ($statements as $stmt) {
        $pdo->exec($stmt);
    }

    echo "SQL_IMPORTED ({$db})\n";
    exit(0);
}

echo "DB_ALREADY_INITIALIZED ({$db})\n";

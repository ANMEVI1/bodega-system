<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDO;

class ExportDatabaseSqlCommand extends Command
{
    protected $signature = 'db:export-sql
        {--path=database/sql/bodega_los_olivos_mysql.sql : Ruta destino del archivo .sql relativo al proyecto}
        {--include-runtime : Incluir filas de tablas efímeras (sessions, cache, jobs)}';

    protected $description = 'Exporta el esquema y los datos reales actuales de MySQL a un archivo .sql compatible con Laragon y XAMPP.';

    /**
     * Tablas operativas cuya estructura se conserva vacía por defecto al exportar.
     *
     * @var list<string>
     */
    private const EPHEMERAL_TABLES = [
        'cache',
        'cache_locks',
        'failed_jobs',
        'job_batches',
        'jobs',
        'password_reset_tokens',
        'sessions',
    ];

    public function handle(): int
    {
        $connection = DB::connection();
        if ($connection->getDriverName() !== 'mysql') {
            $this->error('Este comando requiere una conexión MySQL/MariaDB activa en .env (actual: '.$connection->getDriverName().').');

            return self::FAILURE;
        }

        $pdo = $connection->getPdo();
        $dbName = $connection->getDatabaseName();
        $includeRuntime = (bool) $this->option('include-runtime');
        $relativePath = ltrim(str_replace('\\', '/', (string) $this->option('path')), '/');
        $outputPath = base_path($relativePath);

        $dir = dirname($outputPath);
        if (! is_dir($dir) && ! mkdir($dir, 0755, true) && ! is_dir($dir)) {
            $this->error("No se pudo crear el directorio destino: {$dir}");

            return self::FAILURE;
        }

        $tables = collect($connection->select('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"'))
            ->map(static fn (object $row): string => (string) array_values((array) $row)[0])
            ->sort()
            ->values()
            ->all();

        $summary = [];
        $chunks = [];

        foreach ($tables as $table) {
            $createResult = $connection->selectOne("SHOW CREATE TABLE `{$table}`");
            $createArray = (array) $createResult;
            $rawDdl = (string) ($createArray['Create Table'] ?? array_values($createArray)[1] ?? '');
            $ddl = $this->normalizeDdlForLaragonAndXampp($rawDdl);

            $chunks[] = "DROP TABLE IF EXISTS `{$table}`;";
            $chunks[] = "{$ddl};";
            $chunks[] = '';

            if (! $includeRuntime && in_array($table, self::EPHEMERAL_TABLES, true)) {
                $summary[$table] = 0;
                continue;
            }

            $rows = $connection->table($table)->get();
            $rowCount = $rows->count();
            $summary[$table] = $rowCount;

            if ($rowCount === 0) {
                continue;
            }

            $columns = array_keys((array) $rows->first());
            $columnList = implode(', ', array_map(static fn (string $col): string => "`{$col}`", $columns));

            $chunks[] = "/*!40000 ALTER TABLE `{$table}` DISABLE KEYS */;";
            foreach ($rows->chunk(50) as $batch) {
                $valuesSql = [];
                foreach ($batch as $row) {
                    $rowArr = (array) $row;
                    $encoded = [];
                    foreach ($columns as $col) {
                        $val = ($table === 'users' && $col === 'remember_token') ? null : ($rowArr[$col] ?? null);
                        $encoded[] = $this->formatSqlValue($pdo, $val);
                    }
                    $valuesSql[] = '('.implode(',', $encoded).')';
                }
                $chunks[] = "INSERT INTO `{$table}` ({$columnList}) VALUES\n  ".implode(",\n  ", $valuesSql).';';
            }
            $chunks[] = "/*!40000 ALTER TABLE `{$table}` ENABLE KEYS */;";
            $chunks[] = '';
        }

        $header = $this->buildHeader($dbName, $summary);
        $footer = implode("\n", [
            'SET FOREIGN_KEY_CHECKS = 1;',
            '/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;',
            '/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;',
            '/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;',
            '/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;',
            '/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;',
            '/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;',
            '/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;',
            '/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;',
            '',
        ]);

        $finalSql = $header."\n".implode("\n", $chunks)."\n".$footer;

        file_put_contents($outputPath, $finalSql);

        $sizeKb = round(filesize($outputPath) / 1024, 1);
        $this->info("Snapshot SQL exportado exitosamente en {$relativePath} ({$sizeKb} KB).");
        $this->line('Resumen de registros exportados:');
        foreach ($summary as $tbl => $cnt) {
            if ($cnt > 0 || ! in_array($tbl, self::EPHEMERAL_TABLES, true)) {
                $this->line(sprintf('  - %-22s %d', $tbl, $cnt));
            }
        }

        return self::SUCCESS;
    }

    private function normalizeDdlForLaragonAndXampp(string $ddl): string
    {
        $normalized = str_replace(
            [
                'utf8mb4_0900_ai_ci',
                'utf8mb4_0900_as_ci',
                'utf8mb4_uca1400_ai_ci',
                'utf8mb4_general_ci',
            ],
            'utf8mb4_unicode_ci',
            $ddl
        );

        return preg_replace(
            '/\s+COLLATE=utf8mb4_[a-z0-9_]+/i',
            ' COLLATE=utf8mb4_unicode_ci',
            $normalized
        ) ?? $normalized;
    }

    private function formatSqlValue(PDO $pdo, mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return $pdo->quote((string) $value);
    }

    /**
     * @param  array<string, int>  $summary
     */
    private function buildHeader(string $dbName, array $summary): string
    {
        $exportedAt = now()->format('Y-m-d H:i:s');
        $summaryLines = [];
        foreach ($summary as $table => $count) {
            if ($count > 0) {
                $summaryLines[] = sprintf('--   * %-22s %d registros', $table.':', $count);
            }
        }

        return implode("\n", array_merge([
            '-- =============================================================================',
            '-- NEXO Bodega / Bodega Los Olivos — Snapshot Real de Base de Datos MySQL',
            '-- Compatible con: Laragon (MySQL 8.x / 5.7) y XAMPP (MariaDB 10.4+ / phpMyAdmin)',
            '-- Codificación: UTF-8 (utf8mb4 / utf8mb4_unicode_ci) · Motor: InnoDB',
            "-- Exportado desde datos reales: {$exportedAt}",
            '-- =============================================================================',
            '-- INSTRUCCIONES RÁPIDAS DE IMPORTACIÓN:',
            '--   * XAMPP (phpMyAdmin): Pestaña "Importar" -> elegir este archivo .sql -> "Importar".',
            '--   * Laragon (HeidiSQL): Archivo -> Cargar archivo SQL -> Ejecutar (F9).',
            "--   * Consola MySQL:      mysql -u root --default-character-set=utf8mb4 < database/sql/bodega_los_olivos_mysql.sql",
            '--   * Desde Laravel:      php artisan db:export-sql (para regenerar este snapshot)',
            '--',
            '-- CREDENCIALES DE ACCESO PRECARGADAS (3 roles RBAC):',
            '--   1) Super Administrador: admin@bodega.pe      / AdminBodega2026!',
            '--   2) Cajero / POS:        cajero@bodega.pe     / CajeroBodega2026!',
            '--   3) Almacenero/Compras:  almacenero@bodega.pe / AlmacenBodega2026!',
            '--',
            '-- RESUMEN DE DATOS REALES INCLUIDOS:',
        ], $summaryLines, [
            '-- =============================================================================',
            '',
            'SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";',
            'SET time_zone = "+00:00";',
            'SET NAMES utf8mb4;',
            'SET FOREIGN_KEY_CHECKS = 0;',
            '',
            "CREATE DATABASE IF NOT EXISTS `{$dbName}`",
            '  DEFAULT CHARACTER SET utf8mb4',
            '  COLLATE utf8mb4_unicode_ci;',
            "USE `{$dbName}`;",
            '',
            '/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;',
            '/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;',
            '/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;',
            '/*!50503 SET NAMES utf8mb4 */;',
            '/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;',
            "/*!40103 SET TIME_ZONE='+00:00' */;",
            '/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;',
            '/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;',
            "/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;",
            '/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;',
            '',
        ]));
    }
}

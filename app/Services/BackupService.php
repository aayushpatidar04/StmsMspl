<?php

namespace App\Services;

use App\Support\Settings;
use Illuminate\Support\Facades\DB;
use ZipArchive;

/**
 * Database + attachment backup that works on shared/cPanel hosting (pure PHP, no exec / mysqldump required).
 * Files are written to storage/app/backups (outside the public web root).
 */
class BackupService
{
    public function dir(): string
    {
        $dir = storage_path('app/backups');
        if (! is_dir($dir)) {
            mkdir($dir, 0750, true);
        }

        return $dir;
    }

    public function list(): array
    {
        $files = [];
        foreach (glob($this->dir().'/*.{gz,zip}', GLOB_BRACE) ?: [] as $f) {
            $files[] = ['name' => basename($f), 'size' => filesize($f), 'time' => filemtime($f)];
        }
        usort($files, fn ($a, $b) => $b['time'] <=> $a['time']);

        return $files;
    }

    public function path(string $name): ?string
    {
        $name = basename($name);
        $p = $this->dir().'/'.$name;

        return preg_match('/^stms-(db|files)-[\d\-]+\.(sql\.gz|zip)$/', $name) && is_file($p) ? $p : null;
    }

    /** @return string[] created file names */
    public function run(): array
    {
        @set_time_limit(0);
        $stamp = now()->format('Y-m-d-His');
        $created = [$this->dumpDatabase("stms-db-{$stamp}.sql.gz")];
        if ($f = $this->zipAttachments("stms-files-{$stamp}.zip")) {
            $created[] = $f;
        }
        $this->prune();

        return $created;
    }

    protected function dumpDatabase(string $name): string
    {
        if (DB::getDriverName() === 'sqlite') {
            $gz = gzopen($this->dir().'/'.$name, 'wb6');
            gzwrite($gz, (string) file_get_contents(DB::connection()->getDatabaseName()));
            gzclose($gz);

            return $name;
        }
        $pdo = DB::connection()->getPdo();
        $gz = gzopen($this->dir().'/'.$name, 'wb6');
        gzwrite($gz, "-- STMS database backup ".now()->toDateTimeString()."\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
        $tables = array_map(fn ($r) => array_values((array) $r)[0], DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"));
        foreach ($tables as $table) {
            $create = (array) DB::selectOne("SHOW CREATE TABLE `{$table}`");
            gzwrite($gz, "DROP TABLE IF EXISTS `{$table}`;\n".array_values($create)[1].";\n\n");
            $offset = 0;
            do {
                $rows = DB::select("SELECT * FROM `{$table}` LIMIT 500 OFFSET {$offset}");
                foreach (array_chunk($rows, 100) as $chunk) {
                    $values = [];
                    foreach ($chunk as $row) {
                        $values[] = '('.implode(',', array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), (array) $row)).')';
                    }
                    $cols = '`'.implode('`,`', array_keys((array) $chunk[0])).'`';
                    gzwrite($gz, "INSERT INTO `{$table}` ({$cols}) VALUES\n".implode(",\n", $values).";\n");
                }
                $offset += 500;
            } while (count($rows) === 500);
            gzwrite($gz, "\n");
        }
        gzwrite($gz, "SET FOREIGN_KEY_CHECKS=1;\n");
        gzclose($gz);

        return $name;
    }

    protected function zipAttachments(string $name): ?string
    {
        if (! class_exists(ZipArchive::class)) {
            return null;
        }
        $root = storage_path('app/private');
        if (! is_dir($root)) {
            return null;
        }
        $zip = new ZipArchive;
        $zip->open($this->dir().'/'.$name, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            $rel = ltrim(str_replace($root, '', $file->getPathname()), '/\\');
            if (str_starts_with($rel, 'reports/tmp') || $file->getFilename() === '.gitignore') {
                continue;
            }
            $zip->addFile($file->getPathname(), $rel);
        }
        $zip->close();

        return $name;
    }

    protected function prune(): void
    {
        $keep = (int) Settings::get('backup_keep_days', 14);
        foreach (glob($this->dir().'/stms-*') ?: [] as $f) {
            if (filemtime($f) < now()->subDays($keep)->timestamp) {
                @unlink($f);
            }
        }
    }
}

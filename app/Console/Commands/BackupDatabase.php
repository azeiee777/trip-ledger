<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Compressed SQL dump in storage/app/private/backups, which is outside the web
 * root and skipped by deploys. Restore with: gunzip < file.sql.gz | mysql …
 */
class BackupDatabase extends Command
{
    protected $signature = 'ledger:backup {--keep=30 : How many backups to keep}';

    protected $description = 'Back up the MySQL / MariaDB database';

    public function handle(): int
    {
        $db = config('database.connections.'.config('database.default'));

        if (! in_array($db['driver'] ?? null, ['mysql', 'mariadb'], true)) {
            $this->components->warn('Only MySQL and MariaDB databases are backed up by this command.');

            return self::SUCCESS;
        }

        $finder = new ExecutableFinder;
        $binary = $finder->find('mariadb-dump') ?? $finder->find('mysqldump');

        if (! $binary) {
            $this->components->error('Neither mariadb-dump nor mysqldump is installed.');

            return self::FAILURE;
        }

        $directory = storage_path('app/private/backups');
        File::ensureDirectoryExists($directory, 0700);
        $file = $directory.'/tripledger-'.now()->format('Ymd-His').'.sql.gz';

        // The password goes through the environment, never the process list
        $process = new Process(
            [$binary, '--host='.$db['host'], '--port='.$db['port'], '--user='.$db['username'],
                '--single-transaction', '--skip-lock-tables', '--no-tablespaces', '--default-character-set=utf8mb4', $db['database']],
            env: ['MYSQL_PWD' => (string) $db['password']],
            timeout: 600,
        );

        $out = gzopen($file, 'wb9');
        $errors = '';

        $process->run(function (string $type, string $chunk) use ($out, &$errors) {
            if ($type === Process::OUT) {
                gzwrite($out, $chunk);
            } else {
                $errors .= $chunk;
            }
        });

        gzclose($out);

        if (! $process->isSuccessful()) {
            File::delete($file);
            logger()->error('Database backup failed', ['error' => $errors]);
            $this->components->error('The backup failed. Details are in the application log.');

            return self::FAILURE;
        }

        chmod($file, 0600);

        // Oldest first by name, because names start with the date
        $backups = collect(File::glob($directory.'/tripledger-*.sql.gz'))->sort()->values();
        File::delete($backups->slice(0, max(0, $backups->count() - max(1, (int) $this->option('keep'))))->all());

        $this->components->info('Backup saved: '.basename($file).' ('.round(filesize($file) / 1024).' KB)');

        return self::SUCCESS;
    }
}

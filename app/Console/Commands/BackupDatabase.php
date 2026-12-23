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
    protected $signature = 'ledger:backup {--days=30 : How long to keep backups} {--keep=10 : Always keep at least this many}';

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
        $tail = '';
        $written = true;

        $process->run(function (string $type, string $chunk) use ($out, &$errors, &$tail, &$written) {
            if ($type === Process::OUT) {
                $written = gzwrite($out, $chunk) === strlen($chunk) && $written;
                $tail = substr($tail.$chunk, -200);
            } else {
                $errors .= $chunk;
            }
        });

        gzclose($out);

        // A dump cut short by a full disk or a dropped connection is not a backup.
        // The dump tool signs off with this line only when it got to the end.
        if (! $process->isSuccessful() || ! $written || ! str_contains($tail, 'Dump completed')) {
            File::delete($file);
            logger()->error('Database backup failed', ['error' => $errors]);
            $this->components->error('The backup failed. Details are in the application log.');

            return self::FAILURE;
        }

        chmod($file, 0600);

        // Old enough to go, but never the last few, however old they are
        $cutoff = now()->subDays(max(1, (int) $this->option('days')))->getTimestamp();
        $old = collect(File::glob($directory.'/tripledger-*.sql.gz'))->sort()->reverse()->values()
            ->slice(max(1, (int) $this->option('keep')))
            ->filter(fn ($path) => filemtime($path) < $cutoff);
        File::delete($old->all());

        $this->components->info('Backup saved: '.basename($file).' ('.round(filesize($file) / 1024).' KB)');

        return self::SUCCESS;
    }
}

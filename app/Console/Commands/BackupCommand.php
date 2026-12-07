<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

class BackupCommand extends Command
{
    protected $signature = 'stms:backup';

    protected $description = 'Back up the database and all attachments to storage/app/backups.';

    public function handle(BackupService $backup): int
    {
        foreach ($backup->run() as $f) {
            $this->info('Created '.$f);
        }

        return self::SUCCESS;
    }
}

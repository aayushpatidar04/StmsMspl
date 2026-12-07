<?php

namespace App\Console\Commands;

use App\Models\AccessToken;
use App\Models\Alert;
use Illuminate\Console\Command;

class CleanupCommand extends Command
{
    protected $signature = 'stms:cleanup';

    protected $description = 'Remove temporary report files, expired access tokens and old read alerts.';

    public function handle(): int
    {
        foreach (glob(storage_path('app/private/reports/tmp/*')) ?: [] as $f) {
            if (filemtime($f) < now()->subDays(7)->timestamp) {
                @unlink($f);
            }
        }
        AccessToken::where('expires_at', '<', now()->subDays(90))->delete();
        Alert::whereNotNull('read_at')->where('read_at', '<', now()->subDays(90))->delete();
        $this->info('Cleanup complete.');

        return self::SUCCESS;
    }
}

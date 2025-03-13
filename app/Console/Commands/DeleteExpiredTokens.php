<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\PersonalAccessToken;

class DeleteExpiredTokens extends Command
{
    protected $signature = 'app:delete-expired-tokens';
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $deleted = PersonalAccessToken::where('expires_at', '<', Carbon::now())->delete();
        $this->info("Deleted $deleted expired tokens.");
    }
}

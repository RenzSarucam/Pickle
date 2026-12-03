<?php

namespace App\Console\Commands;

use App\Models\OpenPlaySession;
use App\Services\SessionTimerService;
use Illuminate\Console\Command;

class ReconcileSessions extends Command
{
    protected $signature = 'pickle:reconcile-sessions';

    protected $description = 'Close expired sessions and finalize resolved games';

    public function handle(): int
    {
        foreach (OpenPlaySession::whereIn('status', ['active', 'closing'])->pluck('id') as $id) {
            app(SessionTimerService::class)->reconcile($id);
        }

return self::SUCCESS;
    }
}

<?php

namespace App\Services;

use App\Models\OpenPlaySession;
use App\Models\SessionControl;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SessionTransaction
{
    public function run(int $sessionId, Closure $operation): mixed
    {
        // A savepoint rolls back rejected operations while preserving expiration in the outer transaction.
        $outcome = DB::transaction(function () use ($sessionId, $operation) {
            $control = SessionControl::whereKey(1)->lockForUpdate()->firstOrFail();
            if ($control->current_session_id && $control->current_session_id !== $sessionId) {
                $current = OpenPlaySession::whereKey($control->current_session_id)->lockForUpdate()->firstOrFail();
                app(SessionTimerService::class)->reconcileLocked($current);
            }
            $session = OpenPlaySession::whereKey($sessionId)->lockForUpdate()->firstOrFail();
            app(SessionTimerService::class)->reconcileLocked($session);
            try {
                return ['value' => DB::transaction(fn () => $operation($session))];
            } catch (ValidationException $error) {
                return ['error' => $error];
            }
        }, 3);
        if (isset($outcome['error'])) {
            throw $outcome['error'];
        }

        return $outcome['value'] ?? null;
    }

    public static function requireState(OpenPlaySession $session, array $states = ['active']): void
    {
        if (! in_array($session->status, $states, true)) {
            throw ValidationException::withMessages(['session' => 'This session does not allow this action in its current state.']);
        }
    }
}

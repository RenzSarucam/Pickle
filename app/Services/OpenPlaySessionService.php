<?php

namespace App\Services;

use App\Models\Court;
use App\Models\OpenPlaySession;
use App\Models\SessionControl;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OpenPlaySessionService
{
    public function create(array $input, User $actor): OpenPlaySession
    {
        StaffAccess::authorize($actor);
        $input = array_merge(['duration_minutes' => 180, 'court_count' => 3, 'target_score' => 11, 'win_by_two' => false, 'shuffle_mode' => 'balanced', 'cap_allows_one_point_win' => false], $input);
        $data = Validator::make($input, ['name' => 'required|string|max:150', 'venue_name' => 'nullable|string|max:150', 'session_date' => 'required|date_format:Y-m-d', 'start_time' => 'required|date_format:H:i', 'duration_minutes' => 'required|integer|between:1,1440', 'court_count' => 'required|integer|between:1,50', 'target_score' => ['required', 'integer', Rule::in([11, 15, 21])], 'win_by_two' => 'boolean', 'score_cap' => 'nullable|integer|gte:target_score|max:999', 'cap_allows_one_point_win' => 'boolean', 'shuffle_mode' => ['required', Rule::in(['random', 'balanced', 'similar'])], 'notes' => 'nullable|string|max:3000', 'court_names' => 'sometimes|array|max:50', 'court_names.*' => 'nullable|string|max:80'])->validate();
        $names = $data['court_names'] ?? [];
        unset($data['court_names']);
        $data['scheduled_start_at'] = Carbon::createFromFormat('Y-m-d H:i', $data['session_date'].' '.$data['start_time'], 'Asia/Manila')->utc();
        unset($data['start_time']);

        return DB::transaction(function () use ($data, $names, $actor) {
            $s = OpenPlaySession::create([...$data, 'created_by' => $actor->id, 'status' => 'draft']);
            for ($i = 1; $i <= $s->court_count; $i++) {
                $s->courts()->create(['court_number' => $i, 'name' => $names[$i - 1] ?? "Court $i", 'status' => 'available', 'is_enabled' => true]);
            }

            return $s;
        });
    }

    public function activate(int $sessionId, User $actor): void
    {
        StaffAccess::authorize($actor);
        app(SessionTransaction::class)->run($sessionId, function ($s) {
            SessionTransaction::requireState($s, ['draft']);
            $control = SessionControl::findOrFail(1);
            if (OpenPlaySession::whereIn('status', ['active', 'closing'])->where('id', '!=', $s->id)->exists()) {
                throw ValidationException::withMessages(['session' => 'Finish the current session before starting another.']);
            }
            $s->update(['status' => 'active', 'started_at' => now(), 'scheduled_end_at' => now()->addMinutes($s->duration_minutes)]);
            $control->update(['current_session_id' => $s->id]);
        });
    }

    public function cancel(int $sessionId, User $actor): void
    {
        StaffAccess::authorize($actor);
        app(SessionTransaction::class)->run($sessionId, function ($s) {
            SessionTransaction::requireState($s, ['draft']);
            $s->update(['status' => 'cancelled', 'ended_at' => now()]);
        });
    }

    public function close(int $sessionId, User $actor): void
    {
        StaffAccess::authorize($actor);
        app(SessionTransaction::class)->run($sessionId, function ($s) {
            SessionTransaction::requireState($s, ['active', 'closing']);
            $s->update(['status' => 'closing']);
            app(SessionTimerService::class)->reconcileLocked($s);
        });
    }

    public function extend(int $sessionId, int $minutes, User $actor): void
    {
        StaffAccess::authorize($actor);
        Validator::make(['minutes' => $minutes], ['minutes' => 'required|integer|between:1,1440'])->validate();
        app(SessionTransaction::class)->run($sessionId, function ($s) use ($minutes) {
            SessionTransaction::requireState($s, ['active', 'closing']);
            $end = $s->scheduled_end_at->greaterThan(now()) ? $s->scheduled_end_at : now();
            $end = $end->copy()->addMinutes($minutes);
            $s->update(['status' => 'active', 'scheduled_end_at' => $end, 'duration_minutes' => max(1, (int) round($s->started_at->diffInMinutes($end)))]);
            app(CourtAssignmentService::class)->fillLocked($s);
        });
    }

    public function addCourt(int $sessionId, ?string $name, User $actor): Court
    {
        StaffAccess::authorize($actor);
        Validator::make(['name' => $name], ['name' => 'nullable|string|max:80'])->validate();

        return app(SessionTransaction::class)->run($sessionId, function ($s) use ($name) {
            SessionTransaction::requireState($s, ['draft', 'active']);
            if ($s->court_count >= 50) {
                throw ValidationException::withMessages(['court' => 'Maximum 50 courts.']);
            } $n = $s->courts()->max('court_number') + 1;
            $court = $s->courts()->create(['court_number' => $n, 'name' => $name ?: "Court $n"]);
            $s->increment('court_count');
            app(CourtAssignmentService::class)->fillLocked($s);

            return $court;
        });
    }

    public function disableCourt(int $courtId, User $actor): void
    {
        StaffAccess::authorize($actor);
        $court = Court::findOrFail($courtId);
        app(SessionTransaction::class)->run($court->session_id, function ($s) use ($courtId) {
            SessionTransaction::requireState($s, ['draft', 'active']);
            $court = $s->courts()->findOrFail($courtId);
            if ($court->activeMatch()->exists()) {
                throw ValidationException::withMessages(['court' => 'Finish or cancel the court game first.']);
            } $court->update(['is_enabled' => false, 'status' => 'disabled']);
        });
    }
}

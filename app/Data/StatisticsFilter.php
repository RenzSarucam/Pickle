<?php

namespace App\Data;

use App\Models\OpenPlaySession;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final readonly class StatisticsFilter
{
    public function __construct(public string $period = 'all_time', public ?int $sessionId = null, public ?Carbon $from = null, public ?Carbon $until = null) {}

    public static function fromInput(array $input): self
    {
        $data = Validator::make($input, ['period' => ['sometimes', Rule::in(['all_time', 'current_session', 'today', 'weekly', 'monthly', 'custom'])], 'session_id' => 'nullable|integer|exists:open_play_sessions,id', 'from' => 'nullable|required_if:period,custom|date_format:Y-m-d', 'to' => 'nullable|required_if:period,custom|date_format:Y-m-d|after_or_equal:from'])->validate();
        $period = $data['period'] ?? 'all_time';
        $now = now('Asia/Manila');
        $from = null;
        $until = null;
        $sessionId = isset($data['session_id']) ? (int) $data['session_id'] : null;
        if ($period === 'current_session' && ! $sessionId) {
            $sessionId = OpenPlaySession::whereIn('status', ['active', 'closing'])->value('id') ?? -1;
        }
        if ($period === 'today') {
            $from = $now->copy()->startOfDay();
            $until = $from->copy()->addDay();
        }
        if ($period === 'weekly') {
            $from = $now->copy()->startOfWeek(Carbon::MONDAY);
            $until = $from->copy()->addWeek();
        }
        if ($period === 'monthly') {
            $from = $now->copy()->startOfMonth();
            $until = $from->copy()->addMonth();
        }
        if ($period === 'custom') {
            $from = Carbon::parse($data['from'], 'Asia/Manila')->startOfDay();
            $until = Carbon::parse($data['to'], 'Asia/Manila')->startOfDay()->addDay();
        }

        return new self($period, $sessionId, $from?->utc(), $until?->utc());
    }

    public function apply($query, string $timestamp = 'ended_at')
    {
        if ($this->sessionId !== null) {
            $query->where('session_id', $this->sessionId);
        }
        if ($this->from) {
            $query->where($timestamp, '>=', $this->from);
        }
        if ($this->until) {
            $query->where($timestamp, '<', $this->until);
        }

        return $query;
    }
}

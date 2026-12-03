<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role', 20)->default('facilitator');
            $t->boolean('is_active')->default(true);
        });
        Schema::create('players', function (Blueprint $t) {
            $t->id();
            $t->string('full_name');
            $t->string('nickname')->nullable();
            $t->string('profile_photo')->nullable();
            $t->unsignedTinyInteger('skill_rating')->default(3);
            $t->text('notes')->nullable();
            $t->boolean('is_active')->default(true)->index();
            $t->timestamps();
            $t->softDeletes();
            $t->index('full_name');
        });
        Schema::create('open_play_sessions', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('venue_name')->nullable();
            $t->date('session_date')->index();
            foreach (['scheduled_start_at', 'started_at', 'scheduled_end_at', 'ended_at'] as $field) {
                $t->timestamp($field)->nullable();
            }
            $t->unsignedInteger('duration_minutes')->default(180);
            $t->unsignedTinyInteger('court_count')->default(3);
            $t->unsignedTinyInteger('target_score')->default(11);
            $t->boolean('win_by_two')->default(true);
            $t->unsignedInteger('score_cap')->nullable();
            $t->boolean('cap_allows_one_point_win')->default(false);
            $t->string('shuffle_mode', 20)->default('balanced');
            $t->boolean('auto_assignment_enabled')->default(false);
            $t->string('status', 20)->default('draft')->index();
            $t->text('notes')->nullable();
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->timestamps();
        });
        Schema::create('session_players', function (Blueprint $t) {
            $t->id();
            $t->foreignId('session_id')->constrained('open_play_sessions')->restrictOnDelete();
            $t->foreignId('player_id')->constrained()->restrictOnDelete();
            $t->string('status', 20)->default('waiting');
            foreach (['first_checked_in_at', 'last_checked_in_at', 'checked_out_at'] as $field) {
                $t->timestamp($field)->nullable();
            }
            $t->boolean('checkout_after_game')->default(false);
            $t->boolean('rest_after_game')->default(false);
            $t->timestamps();
            $t->unique(['session_id', 'player_id']);
            $t->index(['session_id', 'status']);
        });
        Schema::create('attendance_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('session_player_id')->constrained()->restrictOnDelete();
            $t->string('action', 30);
            $t->timestamp('occurred_at');
            $t->foreignId('performed_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('courts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('session_id')->constrained('open_play_sessions')->restrictOnDelete();
            $t->unsignedTinyInteger('court_number');
            $t->string('name');
            $t->string('status', 20)->default('available');
            $t->boolean('is_enabled')->default(true);
            $t->timestamps();
            $t->unique(['session_id', 'court_number']);
        });
        Schema::create('matches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('session_id')->constrained('open_play_sessions')->restrictOnDelete();
            $t->foreignId('court_id')->constrained()->restrictOnDelete();
            $t->unsignedInteger('game_number');
            $t->unsignedInteger('team_a_score')->nullable();
            $t->unsignedInteger('team_b_score')->nullable();
            $t->string('winning_team', 1)->nullable();
            $t->unsignedTinyInteger('target_score');
            $t->boolean('win_by_two');
            $t->unsignedInteger('score_cap')->nullable();
            $t->boolean('cap_allows_one_point_win')->default(false);
            $t->string('shuffle_mode', 20);
            $t->string('status', 20)->default('assigned')->index();
            foreach (['assigned_at', 'started_at', 'ended_at'] as $field) {
                $t->timestamp($field)->nullable();
            }
            $t->unsignedInteger('duration_seconds')->nullable();
            $t->foreignId('result_submitted_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->text('cancellation_reason')->nullable();
            $t->timestamps();
            $t->unique(['session_id', 'game_number']);
            $t->index(['session_id', 'status']);
        });
        Schema::create('match_players', function (Blueprint $t) {
            $t->id();
            $t->foreignId('match_id')->constrained('matches')->restrictOnDelete();
            $t->foreignId('player_id')->constrained()->restrictOnDelete();
            $t->string('team', 1);
            $t->unsignedTinyInteger('position');
            $t->unsignedTinyInteger('skill_rating_snapshot');
            $t->timestamp('original_queue_joined_at', 6);
            $t->timestamps();
            $t->unique(['match_id', 'player_id']);
            $t->unique(['match_id', 'team', 'position']);
        });
        Schema::create('player_queue', function (Blueprint $t) {
            $t->id();
            $t->foreignId('session_id')->constrained('open_play_sessions')->restrictOnDelete();
            $t->foreignId('player_id')->constrained()->restrictOnDelete();
            $t->timestamp('joined_queue_at', 6);
            $t->unsignedInteger('bypass_count')->default(0);
            $t->timestamps();
            $t->unique(['session_id', 'player_id']);
            $t->index(['session_id', 'joined_queue_at']);
        });
        Schema::create('active_match_assignments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('session_id')->constrained('open_play_sessions')->restrictOnDelete();
            $t->foreignId('match_id')->constrained('matches')->restrictOnDelete();
            $t->foreignId('player_id')->constrained()->restrictOnDelete();
            $t->timestamp('created_at')->nullable();
            $t->unique(['session_id', 'player_id']);
        });
        Schema::create('active_court_matches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('court_id')->unique()->constrained()->restrictOnDelete();
            $t->foreignId('match_id')->unique()->constrained('matches')->restrictOnDelete();
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('match_result_audits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('match_id')->constrained('matches')->restrictOnDelete();
            foreach (['old_team_a_score', 'old_team_b_score', 'new_team_a_score', 'new_team_b_score'] as $field) {
                $t->unsignedInteger($field);
            }
            $t->string('old_winning_team', 1);
            $t->string('new_winning_team', 1);
            $t->text('correction_reason');
            $t->foreignId('corrected_by')->constrained('users')->restrictOnDelete();
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->text('value')->nullable();
            $t->timestamps();
        });
        Schema::create('user_preferences', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $t->string('theme', 10)->default('dark');
            $t->timestamps();
        });
        Schema::create('session_control', function (Blueprint $t) {
            $t->unsignedTinyInteger('id')->primary();
            $t->foreignId('current_session_id')->nullable()->constrained('open_play_sessions')->restrictOnDelete();
            $t->timestamp('updated_at')->nullable();
        });
        DB::table('session_control')->insert(['id' => 1, 'current_session_id' => null, 'updated_at' => now()]);
    }

    public function down(): void
    {
        foreach (['session_control', 'user_preferences', 'settings', 'match_result_audits', 'active_court_matches', 'active_match_assignments', 'player_queue', 'match_players', 'matches', 'courts', 'attendance_logs', 'session_players', 'open_play_sessions', 'players'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['role', 'is_active']));
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('matches', function (Blueprint $table) {
            $table->dateTime('first_half_ended_at')->nullable();
            $table->dateTime('second_half_started_at')->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->unsignedTinyInteger('home_score')->nullable();
            $table->unsignedTinyInteger('away_score')->nullable();
        });

        DB::table('matches')->where('status', 'Selesai')->select(['id', 'match_date'])->orderBy('id')->each(function ($match) {
            $kickoffAt = Carbon::parse($match->match_date);
            DB::table('matches')->where('id', $match->id)->update([
                'first_half_ended_at' => $kickoffAt->copy()->addMinutes(55)->toDateTimeString(),
                'second_half_started_at' => $kickoffAt->copy()->addMinutes(45)->toDateTimeString(),
                'finished_at' => $kickoffAt->copy()->addMinutes(100)->toDateTimeString(),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('matches', function (Blueprint $table) {
            $table->dropColumn([
                'first_half_ended_at',
                'second_half_started_at',
                'finished_at',
                'home_score',
                'away_score',
            ]);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $counterColumns = [
            'shooting_on_target',
            'goal',
            'shots',
            'shooting_off_target',
            'penalty_goal',
            'shot_on_target_alternate',
            'assist',
            'chance_created',
            'successful_passes',
            'successful_crosses',
            'dribble',
            'successful_dribble',
            'unsuccessful_dribble',
            'tackles',
            'fouls_committed',
            'interceptions',
            'dribbled_past',
            'shots_faced',
            'goals_conceded',
            'clean_sheets',
            'saves',
            'penalty_saves',
            'high_claims',
            'punches',
            'sweeper_actions',
            'catches',
            'crosses_stopped',
            'accurate_goal_kicks',
            'unsuccessful_passes',
            'accurate_throws',
        ];
        $vectorMappings = Schema::hasTable('vector_mappings')
            ? DB::table('vector_mappings')->orderBy('id')->get()->map(fn ($row) => (array) $row)->all()
            : [];
        $statisticIdMap = [];

        $duplicateGroups = DB::table('statistics')
            ->select('match_id', 'player_id')
            ->groupBy('match_id', 'player_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicateGroups as $group) {
            $rows = DB::table('statistics')
                ->where('match_id', $group->match_id)
                ->where('player_id', $group->player_id)
                ->orderBy('id')
                ->get();
            $keep = $rows->first();
            $duplicateIds = $rows->skip(1)->pluck('id');
            foreach ($duplicateIds as $duplicateId) {
                $statisticIdMap[$duplicateId] = $keep->id;
            }

            $updates = [];
            foreach ($counterColumns as $column) {
                $updates[$column] = (int) $rows->sum($column);
            }
            $updates['created_at'] = $rows->min('created_at');
            $updates['updated_at'] = $rows->max('updated_at');

            DB::table('statistics')->where('id', $keep->id)->update($updates);

            if (Schema::hasTable('vector_mappings')) {
                DB::table('vector_mappings')
                    ->whereIn('statistic_id', $duplicateIds)
                    ->update(['statistic_id' => $keep->id]);
            }

            DB::table('statistics')->whereIn('id', $duplicateIds)->delete();
        }

        Schema::table('statistics', function (Blueprint $table) {
            $table->dropForeign(['analyst_id']);
        });

        Schema::table('statistics', function (Blueprint $table) {
            $table->unsignedBigInteger('analyst_id')->nullable()->change();
        });

        Schema::table('statistics', function (Blueprint $table) {
            $table->foreign('analyst_id')->references('id')->on('users')->nullOnDelete();
            $table->unique(['match_id', 'player_id']);
        });

        foreach ($vectorMappings as $mapping) {
            if (isset($statisticIdMap[$mapping['statistic_id']])) {
                $mapping['statistic_id'] = $statisticIdMap[$mapping['statistic_id']];
            }

            if (!DB::table('vector_mappings')->where('id', $mapping['id'])->exists()) {
                DB::table('vector_mappings')->insert($mapping);
            }
        }
    }

    public function down(): void
    {
        Schema::table('statistics', function (Blueprint $table) {
            $table->dropUnique(['match_id', 'player_id']);
        });
    }
};

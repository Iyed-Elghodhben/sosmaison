<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('mission_interests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('mission_id');
            $table->unsignedBigInteger('artisan_id');
            $table->timestamps();

            $table->foreign('mission_id')->references('id')->on('missions')->onDelete('cascade');
            $table->foreign('artisan_id')->references('id')->on('users')->onDelete('cascade');
            $table->unique(['mission_id', 'artisan_id']);
        });

        DB::table('missions')->whereNotNull('interested_artisan_id')->orderBy('id')->each(function ($mission) {
            DB::table('mission_interests')->insert([
                'mission_id' => $mission->id,
                'artisan_id' => $mission->interested_artisan_id,
                'created_at' => $mission->interest_expressed_at,
                'updated_at' => $mission->interest_expressed_at,
            ]);
        });

        Schema::table('missions', function (Blueprint $table) {
            $table->dropForeign(['interested_artisan_id']);
            $table->dropColumn(['interested_artisan_id', 'interest_expressed_at']);
        });
    }

    public function down()
    {
        Schema::table('missions', function (Blueprint $table) {
            $table->unsignedBigInteger('interested_artisan_id')->nullable();
            $table->timestamp('interest_expressed_at')->nullable();

            $table->foreign('interested_artisan_id')->references('id')->on('users')->onDelete('set null');
        });

        // Back to a single slot per mission: keep the earliest interest.
        DB::table('mission_interests')->orderByDesc('id')->each(function ($interest) {
            DB::table('missions')->where('id', $interest->mission_id)->update([
                'interested_artisan_id' => $interest->artisan_id,
                'interest_expressed_at' => $interest->created_at,
            ]);
        });

        Schema::dropIfExists('mission_interests');
    }
};

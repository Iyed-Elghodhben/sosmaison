<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('missions', function (Blueprint $table) {
            $table->timestamp('invite_released_at')->nullable()->after('invited_artisan_id');
        });

        // Invites sent before this feature were visible to everyone already.
        DB::table('missions')->whereNotNull('invited_artisan_id')->update(['invite_released_at' => now()]);
    }

    public function down()
    {
        Schema::table('missions', function (Blueprint $table) {
            $table->dropColumn('invite_released_at');
        });
    }
};

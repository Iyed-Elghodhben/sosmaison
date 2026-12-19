<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('missions', function (Blueprint $table) {
            $table->unsignedBigInteger('invited_artisan_id')->nullable()->after('stall_nudged_at');

            $table->foreign('invited_artisan_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::table('missions', function (Blueprint $table) {
            $table->dropForeign(['invited_artisan_id']);
            $table->dropColumn('invited_artisan_id');
        });
    }
};

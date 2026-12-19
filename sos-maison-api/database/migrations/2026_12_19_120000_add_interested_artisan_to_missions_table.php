<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('missions', function (Blueprint $table) {
            $table->unsignedBigInteger('interested_artisan_id')->nullable()->after('assigned_at');
            $table->timestamp('interest_expressed_at')->nullable()->after('interested_artisan_id');

            $table->foreign('interested_artisan_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::table('missions', function (Blueprint $table) {
            $table->dropForeign(['interested_artisan_id']);
            $table->dropColumn(['interested_artisan_id', 'interest_expressed_at']);
        });
    }
};

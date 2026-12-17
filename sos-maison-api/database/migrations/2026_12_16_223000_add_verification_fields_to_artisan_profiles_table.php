<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('artisan_profiles', function (Blueprint $table) {
            $table->string('id_card_number')->nullable()->after('phone');
            $table->timestamp('phone_verified_at')->nullable()->after('id_card_number');
        });
    }

    public function down()
    {
        Schema::table('artisan_profiles', function (Blueprint $table) {
            $table->dropColumn(['id_card_number', 'phone_verified_at']);
        });
    }
};

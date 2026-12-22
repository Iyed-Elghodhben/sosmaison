<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('artisan_slots', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('artisan_id');
            $table->unsignedBigInteger('service_category_id');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->index();
            $table->unsignedTinyInteger('discount_percent')->default(0);
            // Where the artisan was based when posting it.
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->foreign('artisan_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('service_category_id')->references('id')->on('service_categories')->onDelete('cascade');
        });

        Schema::table('missions', function (Blueprint $table) {
            $table->unsignedBigInteger('artisan_slot_id')->nullable()->after('invite_released_at');

            $table->foreign('artisan_slot_id')->references('id')->on('artisan_slots')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::table('missions', function (Blueprint $table) {
            $table->dropForeign(['artisan_slot_id']);
            $table->dropColumn('artisan_slot_id');
        });

        Schema::dropIfExists('artisan_slots');
    }
};

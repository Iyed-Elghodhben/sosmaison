<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('home_artisans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('particulier_id');
            $table->unsignedBigInteger('service_category_id');
            $table->unsignedBigInteger('artisan_id');
            $table->timestamps();

            $table->foreign('particulier_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('service_category_id')->references('id')->on('service_categories')->onDelete('cascade');
            $table->foreign('artisan_id')->references('id')->on('users')->onDelete('cascade');
            // One "my plumber" per trade.
            $table->unique(['particulier_id', 'service_category_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('home_artisans');
    }
};

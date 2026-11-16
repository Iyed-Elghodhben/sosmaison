<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('portfolio_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('artisan_profile_id');
            $table->string('image_path');
            $table->string('caption')->nullable();
            $table->timestamps();

            $table->foreign('artisan_profile_id')->references('id')->on('artisan_profiles')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('portfolio_items');
    }
};

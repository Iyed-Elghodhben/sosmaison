<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('portfolio_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('artisan_profile_id');
            $table->string('caption')->nullable();
            $table->timestamps();

            $table->foreign('artisan_profile_id')->references('id')->on('artisan_profiles')->onDelete('cascade');
        });

        // Portfolio items now belong to a project (one project = one job,
        // many photos). No production data predates this — safe to recreate
        // rather than migrate the old one-photo-per-row shape in place.
        Schema::dropIfExists('portfolio_items');

        Schema::create('portfolio_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('portfolio_project_id');
            $table->string('image_path');
            $table->timestamps();

            $table->foreign('portfolio_project_id')->references('id')->on('portfolio_projects')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('portfolio_items');
        Schema::dropIfExists('portfolio_projects');
    }
};

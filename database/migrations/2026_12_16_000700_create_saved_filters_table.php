<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSavedFiltersTable extends Migration
{
    public function up()
    {
        Schema::create('saved_filters', function (Blueprint $table) {
            $table->id();
            $table->string('owner', 20);
            $table->foreign('owner')->references('ma_nguoi_dung')->on('nguoi_dung')->onDelete('cascade');
            $table->string('name', 80);
            $table->text('criteria');
            $table->unique(['owner','name']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('saved_filters');
    }
}

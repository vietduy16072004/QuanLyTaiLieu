<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMaterialRequestsTable extends Migration
{
    public function up()
    {
        Schema::create('material_requests', function (Blueprint $table) {
            $table->id();
            $table->string('owner', 20);
            $table->foreign('owner')->references('ma_nguoi_dung')->on('nguoi_dung')->onDelete('cascade');
            $table->string('subject', 10);
            $table->foreign('subject')->references('ma_mon')->on('mon_hoc')->onDelete('cascade');
            $table->string('description', 500);
            $table->string('answer', 20)->nullable();
            $table->foreign('answer')->references('ma_tai_lieu')->on('tai_lieu')->onDelete('set null');
            $table->boolean('closed')->default(false);
        });
    }

    public function down()
    {
        Schema::dropIfExists('material_requests');
    }
}

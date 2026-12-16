<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateReadingTable extends Migration
{
    public function up()
    {
        Schema::create('reading', function (Blueprint $table) {
            $table->string('owner', 20);
            $table->foreign('owner')->references('ma_nguoi_dung')->on('nguoi_dung')->onDelete('cascade');
            $table->string('document', 20);
            $table->foreign('document')->references('ma_tai_lieu')->on('tai_lieu')->onDelete('cascade');
            $table->string('status');
            $table->primary(['owner','document']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('reading');
    }
}

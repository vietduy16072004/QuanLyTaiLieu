<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateReadingHistoryTable extends Migration
{
    public function up()
    {
        Schema::table('nguoi_dung', function (Blueprint $table) {
            $table->boolean('remember_reading')->default(false);
        });
        Schema::create('reading_history', function (Blueprint $table) {
            $table->id();
            $table->string('owner', 20);
            $table->foreign('owner')->references('ma_nguoi_dung')->on('nguoi_dung')->onDelete('cascade');
            $table->string('document', 20);
            $table->foreign('document')->references('ma_tai_lieu')->on('tai_lieu')->onDelete('cascade');
            $table->unique(['owner','document']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('reading_history');
        Schema::table('nguoi_dung', function (Blueprint $table) {
            $table->dropColumn('remember_reading');
        });
    }
}

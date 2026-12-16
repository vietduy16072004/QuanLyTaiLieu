<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDailyDownloadsTable extends Migration
{
    public function up()
    {
        Schema::create('daily_downloads', function (Blueprint $table) {
            $table->date('day')->primary();
            $table->unsignedBigInteger('requests')->default(0);
        });
    }

    public function down()
    {
        Schema::dropIfExists('daily_downloads');
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSubjectFollowsTable extends Migration
{
    public function up()
    {
        Schema::create('subject_follows', function (Blueprint $table) {
            $table->string('owner', 20);
            $table->foreign('owner')->references('ma_nguoi_dung')->on('nguoi_dung')->onDelete('cascade');
            $table->string('subject', 10);
            $table->foreign('subject')->references('ma_mon')->on('mon_hoc')->onDelete('cascade');
            $table->primary(['owner','subject']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('subject_follows');
    }
}

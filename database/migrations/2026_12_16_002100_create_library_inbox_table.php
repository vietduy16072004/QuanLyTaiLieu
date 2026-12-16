<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLibraryInboxTable extends Migration
{
    public function up()
    {
        Schema::create('library_inbox', function (Blueprint $table) {
            $table->id();
            $table->string('owner', 20);
            $table->foreign('owner')->references('ma_nguoi_dung')->on('nguoi_dung')->onDelete('cascade');
            $table->string('message');
            $table->string('destination', 32);
            $table->boolean('seen')->default(false);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down()
    {
        Schema::dropIfExists('library_inbox');
    }
}

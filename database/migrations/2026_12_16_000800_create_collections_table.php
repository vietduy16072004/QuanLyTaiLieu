<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCollectionsTable extends Migration
{
    public function up()
    {
        Schema::create('collections', function (Blueprint $table) {
            $table->id();
            $table->string('owner', 20);
            $table->foreign('owner')->references('ma_nguoi_dung')->on('nguoi_dung')->onDelete('cascade');
            $table->string('name', 80);
        });
        Schema::create('collection_items', function (Blueprint $table) {
            $table->foreignId('collection_id')->constrained('collections')->onDelete('cascade');
            $table->string('document', 20);
            $table->foreign('document')->references('ma_tai_lieu')->on('tai_lieu')->onDelete('cascade');
            $table->primary(['collection_id','document']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('collection_items');
        Schema::dropIfExists('collections');
    }
}

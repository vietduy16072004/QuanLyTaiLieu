<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDocumentTagsTable extends Migration
{
    public function up()
    {
        Schema::create('document_tags', function (Blueprint $table) {
            $table->string('document', 20);
            $table->foreign('document')->references('ma_tai_lieu')->on('tai_lieu')->onDelete('cascade');
            $table->string('tag', 60);
            $table->primary(['tag','document']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('document_tags');
    }
}

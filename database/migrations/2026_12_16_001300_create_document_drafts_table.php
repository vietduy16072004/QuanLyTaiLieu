<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDocumentDraftsTable extends Migration
{
    public function up()
    {
        Schema::create('document_drafts', function (Blueprint $table) {
            $table->id();
            $table->string('owner', 20);
            $table->foreign('owner')->references('ma_nguoi_dung')->on('nguoi_dung')->onDelete('cascade');
            $table->string('path');
            $table->text('metadata');
        });
    }

    public function down()
    {
        Schema::dropIfExists('document_drafts');
    }
}

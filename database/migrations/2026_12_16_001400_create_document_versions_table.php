<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDocumentVersionsTable extends Migration
{
    public function up()
    {
        Schema::create('document_versions', function (Blueprint $table) {
            $table->id();
            $table->string('document', 20);
            $table->foreign('document')->references('ma_tai_lieu')->on('tai_lieu')->onDelete('cascade');
            $table->string('path');
            $table->timestamp('saved_at')->useCurrent();
        });
    }

    public function down()
    {
        Schema::dropIfExists('document_versions');
    }
}

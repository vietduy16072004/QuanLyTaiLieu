<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDocumentReportsTable extends Migration
{
    public function up()
    {
        Schema::create('document_reports', function (Blueprint $table) {
            $table->id();
            $table->string('owner', 20);
            $table->foreign('owner')->references('ma_nguoi_dung')->on('nguoi_dung')->onDelete('cascade');
            $table->string('document', 20);
            $table->foreign('document')->references('ma_tai_lieu')->on('tai_lieu')->onDelete('cascade');
            $table->string('reason', 500);
            $table->string('resolution', 500)->nullable();
            $table->unique(['owner','document']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('document_reports');
    }
}

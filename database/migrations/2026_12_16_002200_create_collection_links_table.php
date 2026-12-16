<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCollectionLinksTable extends Migration
{
    public function up()
    {
        Schema::create('collection_links', function (Blueprint $table) {
            $table->foreignId('collection_id')->primary()->constrained('collections')->onDelete('cascade');
            $table->string('token', 64)->unique();
        });
    }

    public function down()
    {
        Schema::dropIfExists('collection_links');
    }
}

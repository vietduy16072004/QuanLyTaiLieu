<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDocumentEventsTable extends Migration
{
    public function up()
    {
        Schema::create('document_events', function (Blueprint $table) {
            $table->id();
            $table->string('document', 20)->index();
            $table->string('owner', 20)->index();
            $table->string('actor', 20)->nullable();
            $table->string('action', 30);
            $table->timestamp('occurred_at')->useCurrent();
        });
    }

    public function down()
    {
        Schema::dropIfExists('document_events');
    }
}

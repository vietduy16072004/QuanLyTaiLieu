<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFileFingerprintsTable extends Migration
{
    public function up()
    {
        Schema::table('tai_lieu', function (Blueprint $table) {
            $table->char('sha256', 64)->nullable()->index();
        });
    }

    public function down()
    {
        Schema::table('tai_lieu', function (Blueprint $table) {
            $table->dropIndex(['sha256']);
            $table->dropColumn('sha256');
        });
    }
}

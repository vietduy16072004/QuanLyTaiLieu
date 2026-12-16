<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDocumentTrashTable extends Migration
{
    public function up()
    {
        Schema::table('tai_lieu', function (Blueprint $table) {
            $table->softDeletes();
            $table->string('trash_path')->nullable();
        });
    }

    public function down()
    {
        if (\DB::table('tai_lieu')->whereNotNull('deleted_at')->exists()) {
            throw new \RuntimeException('Restore documents before reverting this migration.');
        }
        Schema::table('tai_lieu', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn('trash_path');
        });
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class EnsureDocumentSessionsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->string('user_id', 20)->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
                $table->boolean('is_kicked')->default(false);
            });
        } elseif (!Schema::hasColumn('sessions', 'is_kicked')) {
            Schema::table('sessions', function (Blueprint $table) {
                $table->boolean('is_kicked')->default(false);
            });
        }
    }

    public function down()
    {
        // Existing installations may own this table and its flag. Preserve active sessions.
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sessions of the database driver. File sessions keep working; the account
     * page lists devices only once this table is in use.
     */
    public function up(): void
    {
        // Installations that already use the database driver have the table.
        if (Schema::hasTable('sessions')) {
            return;
        }

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Leaves the table: up() may have found it there, with people signed in,
     * and the database session driver stops working without it.
     */
    public function down(): void {}
};

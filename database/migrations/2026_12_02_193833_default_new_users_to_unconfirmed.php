<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A new account is unconfirmed unless the code that creates it says otherwise.
 * The original default read a configuration key that never existed, so it was
 * always true. Existing accounts keep their value.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('confirmed')->default(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('confirmed')->default(true)->change();
        });
    }
};

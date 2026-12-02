<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Permissions that administrators add on the Permissions screen, next to the
 * built-in ones of config/permissions.php.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('custom_permissions', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->string('label', 255);
            $table->string('group', 50)->nullable();
            $table->string('level', 10)->default('manage');
            $table->boolean('area')->default(false);
            $table->boolean('sensitive')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_permissions');
    }
};

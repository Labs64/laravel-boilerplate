<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Marks the addresses made up for social providers that send none. No mail
     * reaches them, so these accounts have no password they could know.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('email_is_placeholder')->default(false);
        });

        // Social sign-up made the address from the provider's id for the user.
        DB::table('social_accounts')->orderBy('id')->each(function (object $account) {
            DB::table('users')
                ->where('id', $account->user_id)
                ->where('email', "{$account->provider_id}@{$account->provider}.com")
                ->update(['email_is_placeholder' => true]);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('email_is_placeholder');
        });
    }
};

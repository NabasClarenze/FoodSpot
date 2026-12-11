<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table): void {
                $table->id();
                $table->string('email', 190);
                $table->string('account_type', 20);
                $table->unsignedBigInteger('account_id');
                $table->string('token_hash', 64)->unique();
                $table->timestamp('expires_at');
                $table->timestamp('created_at')->useCurrent();
                $table->index(['email', 'expires_at']);
            });

            return;
        }

        Schema::table('password_reset_tokens', function (Blueprint $table): void {
            if (! Schema::hasColumn('password_reset_tokens', 'account_type')) {
                $table->string('account_type', 20)->nullable();
            }
            if (! Schema::hasColumn('password_reset_tokens', 'account_id')) {
                $table->unsignedBigInteger('account_id')->nullable();
            }
            if (! Schema::hasColumn('password_reset_tokens', 'token_hash')) {
                $table->string('token_hash', 64)->nullable()->unique();
            }
            if (! Schema::hasColumn('password_reset_tokens', 'expires_at')) {
                $table->timestamp('expires_at')->nullable();
            }
            if (! Schema::hasColumn('password_reset_tokens', 'created_at')) {
                $table->timestamp('created_at')->useCurrent();
            }
        });

        if (! Schema::hasIndex('password_reset_tokens', 'password_reset_tokens_email_expires_at_index')) {
            Schema::table('password_reset_tokens', function (Blueprint $table): void {
                $table->index(['email', 'expires_at']);
            });
        }
    }

    public function down(): void
    {
        // Keep reset records when rolling back application code.
    }
};

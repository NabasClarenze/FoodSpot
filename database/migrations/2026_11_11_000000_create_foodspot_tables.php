<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('admins')) {
            Schema::create('admins', function (Blueprint $table): void {
                $table->id();
                $table->string('email', 190)->unique();
                $table->string('password_hash');
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('user_accounts')) {
            Schema::create('user_accounts', function (Blueprint $table): void {
                $table->id();
                $table->string('email', 190)->unique();
                $table->string('password_hash');
                $table->string('display_name', 120);
                $table->string('role', 20)->index();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('vendors')) {
            Schema::create('vendors', function (Blueprint $table): void {
                $table->id();
                $table->string('email', 190)->nullable()->unique();
                $table->string('password_hash')->nullable();
                $table->string('business_name', 150);
                $table->string('category', 80)->index();
                $table->string('location', 120)->index();
                $table->string('address', 255)->nullable();
                $table->text('description')->nullable();
                $table->string('phone', 40)->nullable();
                $table->string('opening_hours', 120)->nullable();
                $table->string('image_url', 500)->nullable();
                $table->string('status', 20)->default('pending')->index();
                $table->unsignedBigInteger('verified_by')->nullable();
                $table->dateTime('verified_at')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
                $table->foreign('verified_by')->references('id')->on('admins')->nullOnDelete();
            });
        }

        if (! Schema::hasTable('products')) {
            Schema::create('products', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('vendor_id')->index();
                $table->string('name', 150);
                $table->string('description', 1000)->nullable();
                $table->decimal('price', 10, 2);
                $table->string('status', 20)->default('pending')->index();
                $table->unsignedBigInteger('verified_by')->nullable();
                $table->dateTime('verified_at')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
                $table->foreign('vendor_id')->references('id')->on('vendors')->cascadeOnDelete();
                $table->foreign('verified_by')->references('id')->on('admins')->nullOnDelete();
            });
        }

        if (! Schema::hasTable('customer_favorites')) {
            Schema::create('customer_favorites', function (Blueprint $table): void {
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('vendor_id');
                $table->timestamp('created_at')->useCurrent();
                $table->primary(['user_id', 'vendor_id']);
                $table->index('vendor_id');
                $table->foreign('user_id')->references('id')->on('user_accounts')->cascadeOnDelete();
                $table->foreign('vendor_id')->references('id')->on('vendors')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('adviser_feedback')) {
            Schema::create('adviser_feedback', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('message', 2000);
                $table->timestamp('created_at')->useCurrent()->index();
                $table->foreign('user_id')->references('id')->on('user_accounts')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('community_reports')) {
            Schema::create('community_reports', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('vendor_id')->index();
                $table->string('reporter_name', 100)->nullable();
                $table->string('reporter_email', 190)->nullable();
                $table->string('message', 1000);
                $table->string('status', 20)->default('open')->index();
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->foreign('vendor_id')->references('id')->on('vendors')->cascadeOnDelete();
                $table->foreign('reviewed_by')->references('id')->on('admins')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Existing FoodSpot databases are adopted without deleting their data.
    }
};

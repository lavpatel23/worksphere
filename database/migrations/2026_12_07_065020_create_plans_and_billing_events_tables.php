<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80);
            $table->string('slug', 80)->unique();
            $table->text('description')->nullable();
            $table->string('stripe_product_id')->nullable();
            $table->string('stripe_monthly_price_id')->nullable()->index();
            $table->string('stripe_annual_price_id')->nullable()->index();
            $table->unsignedInteger('monthly_price_cents')->default(0);
            $table->unsignedInteger('annual_price_cents')->default(0);
            $table->string('currency', 3)->default('usd');
            $table->json('limits');
            $table->json('features');
            $table->boolean('is_recommended')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('workspaces', function (Blueprint $table): void {
            $table->foreignId('plan_id')
                ->nullable()
                ->after('status')
                ->constrained('plans')
                ->nullOnDelete();
            $table->timestamp('grace_period_ends_at')->nullable()->after('trial_ends_at');
        });

        Schema::create('billing_events', function (Blueprint $table): void {
            $table->id();
            $table->string('stripe_event_id')->unique();
            $table->foreignId('workspace_id')->nullable()->constrained('workspaces')->nullOnDelete();
            $table->string('type', 120)->index();
            $table->string('status', 32)->default('processed')->index();
            $table->json('payload')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('billing_events');

        Schema::table('workspaces', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('plan_id');
            $table->dropColumn('grace_period_ends_at');
        });

        Schema::dropIfExists('plans');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Push notifications: the phones they go to, the kinds each user's turned on or off, and what's been sent. See
// docs/14-push-notifications.md.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnUpdate()->cascadeOnDelete();
            // The phone's address with the push provider - one user's at a time, whoever signed in on it last
            $table->string('token')->unique();
            // ios or android
            $table->string('platform', 16)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });
        // Only the switches a user's touched - the rest follow the type's default
        Schema::create('push_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnUpdate()->cascadeOnDelete();
            // A key of config('cuztomisable.push.types')
            $table->string('type', 64);
            $table->boolean('enabled');
            $table->timestamps();
            $table->unique(['user_id', 'type']);
        });
        Schema::create('push_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('push_device_id')->nullable()->constrained('push_devices')->cascadeOnUpdate()->nullOnDelete();
            $table->string('type', 64)->nullable();
            $table->string('title');
            $table->text('body');
            $table->json('data')->nullable();
            // sent (the provider has it), delivered (to Apple or Google, for the phone) or failed
            $table->string('status', 16);
            $table->string('error')->nullable();
            // The provider's id for it, to ask about later
            $table->string('ticket')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_logs');
        Schema::dropIfExists('push_preferences');
        Schema::dropIfExists('push_devices');
    }
};

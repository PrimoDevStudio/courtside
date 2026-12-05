<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('unit_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->string('role')->default('member')->after('email');
        });

        Schema::create('facilities', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->unsignedSmallInteger('slot_minutes')->default(45);
            $table->unsignedSmallInteger('buffer_minutes')->default(0);
            $table->time('peak_starts')->nullable();
            $table->time('peak_ends')->nullable();
            $table->unsignedSmallInteger('booking_window_days')->default(7);
            $table->unsignedSmallInteger('max_active_per_member')->default(3);
            $table->unsignedSmallInteger('max_peak_per_week')->default(2);
            $table->unsignedSmallInteger('cancel_cutoff_minutes')->default(120);
            $table->unsignedSmallInteger('no_show_limit')->default(3);
            $table->unsignedSmallInteger('no_show_window_days')->default(30);
            $table->unsignedSmallInteger('no_show_pause_days')->default(7);
            $table->unsignedSmallInteger('waitlist_hold_minutes')->default(30);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('resources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('opening_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday'); // 0 = Sunday, matches Carbon::dayOfWeek
            $table->time('opens_at');
            $table->time('closes_at');
            $table->unique(['facility_id', 'weekday']);
        });

        Schema::create('blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resource_id')->constrained()->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('reason');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['resource_id', 'starts_at']);
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resource_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->boolean('is_peak')->default(false);
            $table->string('status')->default('confirmed');
            $table->string('label')->nullable(); // for admin bookings such as "Swim squad"
            // Set only while confirmed. The unique index on it is what makes
            // double booking impossible, even under concurrent requests.
            $table->string('slot_key')->nullable()->unique();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'starts_at']);
            $table->index(['resource_id', 'starts_at']);
        });

        Schema::create('waitlist_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->string('status')->default('waiting'); // waiting, offered, accepted, passed, expired, cancelled
            $table->foreignId('offered_resource_id')->nullable()->constrained('resources')->nullOnDelete();
            $table->timestamp('offer_expires_at')->nullable();
            $table->timestamps();
            $table->unique(['facility_id', 'user_id', 'starts_at']);
            $table->index(['facility_id', 'starts_at', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('waitlist_entries');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('blocks');
        Schema::dropIfExists('opening_hours');
        Schema::dropIfExists('resources');
        Schema::dropIfExists('facilities');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('unit_id');
            $table->dropColumn('role');
        });
        Schema::dropIfExists('units');
    }
};

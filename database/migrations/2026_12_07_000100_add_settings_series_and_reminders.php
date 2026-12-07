<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::table('facilities', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable()->after('sort');
        });

        Schema::table('blocks', function (Blueprint $table) {
            // Shared by every block created from one "repeat weekly" request.
            $table->uuid('series')->nullable()->after('reason')->index();
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->timestamp('reminded_at')->nullable()->after('cancelled_at');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn('reminded_at'));
        Schema::table('blocks', function (Blueprint $table) {
            $table->dropIndex(['series']);
            $table->dropColumn('series');
        });
        Schema::table('facilities', fn (Blueprint $table) => $table->dropColumn('archived_at'));
        Schema::dropIfExists('settings');
    }
};

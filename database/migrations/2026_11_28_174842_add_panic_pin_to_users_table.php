<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'panic_pin')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('panic_pin')->nullable()->after('password');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'panic_pin')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('panic_pin');
            });
        }
    }
};
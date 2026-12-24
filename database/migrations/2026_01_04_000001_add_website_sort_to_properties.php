<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Display order of properties on the website (Properties -> Website Order, drag & drop).
 * NULL = not arranged yet: such properties are shown first, newest first.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->unsignedInteger('website_sort')->nullable()->after('is_featured');
            $table->index('website_sort');
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropIndex(['website_sort']);
            $table->dropColumn('website_sort');
        });
    }
};

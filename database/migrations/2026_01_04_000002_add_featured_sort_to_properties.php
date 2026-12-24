<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Order of the featured properties on the website home page (Properties -> Website Order -> Featured). NULL = not arranged. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->unsignedInteger('featured_sort')->nullable()->after('website_sort');
            $table->index('featured_sort');
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropIndex(['featured_sort']);
            $table->dropColumn('featured_sort');
        });
    }
};

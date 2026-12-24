<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->nullable()->unique();
            $table->string('title');
            $table->string('type', 20)->index();                 // land / flat / house / commercial
            $table->string('purpose', 10)->default('sale');      // sale / rent
            $table->string('location')->index();                 // area name
            $table->string('city')->nullable();
            $table->text('address')->nullable();
            $table->decimal('size', 12, 2)->nullable();
            $table->string('size_unit', 10)->default('katha');
            $table->decimal('price', 15, 2)->nullable();
            $table->boolean('price_negotiable')->default(true);
            $table->string('owner_name')->nullable();
            $table->string('owner_mobile', 20)->nullable();
            $table->string('road_width', 50)->nullable();
            $table->string('facing', 20)->nullable();
            $table->string('floor_no', 20)->nullable();
            $table->string('flat_no', 20)->nullable();
            $table->unsignedTinyInteger('bedrooms')->nullable();
            $table->unsignedTinyInteger('bathrooms')->nullable();
            $table->text('description')->nullable();
            $table->string('commission_type', 10)->nullable();   // percent / fixed
            $table->decimal('commission_value', 15, 2)->nullable();
            $table->string('commission_note')->nullable();
            $table->string('status', 20)->default('available')->index(); // available / on_hold / sold / rented
            $table->boolean('is_active')->default(true)->index();        // shown on website / in active lists
            $table->boolean('is_featured')->default(false);
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('property_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10);           // photo / video / document
            $table->string('disk', 20)->default('uploads');
            $table->string('path')->nullable();
            $table->string('url')->nullable();    // e.g. YouTube link for videos
            $table->string('original_name')->nullable();
            $table->string('mime', 100)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->string('caption')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('property_media');
        Schema::dropIfExists('properties');
    }
};

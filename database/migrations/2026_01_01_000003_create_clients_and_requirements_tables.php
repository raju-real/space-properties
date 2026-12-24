<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->nullable()->unique();
            $table->string('name');
            $table->string('mobile', 20)->index();
            $table->string('whatsapp', 20)->nullable()->index();
            $table->string('email')->nullable();
            $table->string('type', 20)->default('buyer')->index();
            $table->decimal('budget_min', 15, 2)->nullable();
            $table->decimal('budget_max', 15, 2)->nullable();
            $table->string('preferred_location')->nullable();
            $table->string('preferred_property_type', 20)->nullable();
            $table->text('address')->nullable();
            $table->string('source', 20)->nullable();
            $table->date('registered_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        // Manual requirements - e.g. a client messages on WhatsApp "I need a 3-bed flat in Mirpur under 80 lakh"
        Schema::create('requirements', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->nullable()->unique();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('purpose', 10)->default('buy');      // buy / rent
            $table->string('property_type', 20)->nullable();
            $table->string('preferred_location')->nullable();
            $table->decimal('budget_min', 15, 2)->nullable();
            $table->decimal('budget_max', 15, 2)->nullable();
            $table->decimal('size_min', 12, 2)->nullable();
            $table->decimal('size_max', 12, 2)->nullable();
            $table->string('size_unit', 10)->nullable();
            $table->unsignedTinyInteger('bedrooms')->nullable();
            $table->text('details')->nullable();                // the message / requirement in client's words
            $table->string('source', 20)->default('whatsapp');
            $table->string('priority', 10)->default('normal');
            $table->string('status', 20)->default('open')->index();
            $table->dateTime('next_follow_up_at')->nullable()->index();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('requirements');
        Schema::dropIfExists('clients');
    }
};

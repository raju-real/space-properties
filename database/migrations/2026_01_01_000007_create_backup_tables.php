<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('backups', function (Blueprint $table) {
            $table->id();
            $table->string('filename')->nullable();
            $table->string('type', 20);                 // database / full / csv / safety
            $table->string('schedule', 20)->default('manual'); // manual / daily / weekly / monthly / safety
            $table->unsignedBigInteger('size')->default(0);
            $table->string('status', 10)->default('success')->index();
            $table->boolean('encrypted')->default(true);
            $table->string('checksum', 64)->nullable();
            $table->string('offsite_path')->nullable();
            $table->text('message')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('backup_tests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('backup_id')->nullable()->constrained()->nullOnDelete();
            $table->date('tested_at');
            $table->string('computer')->nullable();
            $table->string('result', 10);               // pass / fail
            $table->json('checks')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('tested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('backup_tests');
        Schema::dropIfExists('backups');
    }
};

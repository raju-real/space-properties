<?php

use App\Support\UniqueId;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * 1. Every property gets a thumbnail (an image or a video): it is what the website shows first.
 *    Existing properties with photos get a copy of their cover photo as the thumbnail.
 * 2. Property documents move to the titled `documents` table (owner type "property"),
 *    so they get a title and the same "add more" manager as tenants and buildings.
 *    The files stay where they are; only the database rows move.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->string('thumbnail')->nullable()->after('description');      // path on the public "uploads" disk
            $table->string('thumbnail_type', 10)->nullable()->after('thumbnail'); // image | video
        });

        $uploads = base_path('uploads');
        foreach (DB::table('properties')->whereNull('thumbnail')->pluck('id') as $id) {
            $cover = DB::table('property_media')->where('property_id', $id)->where('type', 'photo')->where('disk', 'uploads')
                ->whereNotNull('path')->orderBy('sort')->orderBy('id')->first();
            if (! $cover || ! is_file("$uploads/{$cover->path}")) continue;
            $target = "properties/$id/thumb-" . Str::random(16) . '.' . strtolower(pathinfo($cover->path, PATHINFO_EXTENSION));
            @mkdir(dirname("$uploads/$target"), 0775, true);
            if (@copy("$uploads/{$cover->path}", "$uploads/$target")) {
                DB::table('properties')->where('id', $id)->update(['thumbnail' => $target, 'thumbnail_type' => 'image']);
            }
        }

        foreach (DB::table('property_media')->where('type', 'document')->orderBy('id')->get() as $m) {
            DB::table('documents')->insert([
                'unique_id' => UniqueId::make('documents'), 'documentable_type' => 'property', 'documentable_id' => $m->property_id,
                'title' => Str::limit(pathinfo((string) ($m->original_name ?: $m->path), PATHINFO_FILENAME) ?: 'Document', 150, ''),
                'disk' => $m->disk, 'path' => $m->path, 'original_name' => $m->original_name, 'mime' => $m->mime, 'size' => $m->size,
                'uploaded_by' => $m->uploaded_by, 'created_at' => $m->created_at, 'updated_at' => $m->updated_at,
            ]);
            DB::table('property_media')->where('id', $m->id)->delete();
        }

        $this->refreshCaches();
    }

    public function down(): void
    {
        foreach (DB::table('documents')->where('documentable_type', 'property')->orderBy('id')->get() as $d) {
            DB::table('property_media')->insert([
                'unique_id' => UniqueId::make('property_media'), 'property_id' => $d->documentable_id, 'type' => 'document',
                'disk' => $d->disk, 'path' => $d->path, 'original_name' => $d->original_name, 'mime' => $d->mime, 'size' => $d->size,
                'sort' => 0, 'uploaded_by' => $d->uploaded_by, 'created_at' => $d->created_at, 'updated_at' => $d->updated_at,
            ]);
            DB::table('documents')->where('id', $d->id)->delete();
        }
        Schema::table('properties', fn (Blueprint $table) => $table->dropColumn(['thumbnail', 'thumbnail_type']));
        $this->refreshCaches();
    }

    private function refreshCaches(): void
    {
        if (method_exists(\App\Support\QueryCache::class, 'refreshAll')) \App\Support\QueryCache::refreshAll();
        Cache::flush();
    }
};

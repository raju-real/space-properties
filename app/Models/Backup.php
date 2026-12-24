<?php

namespace App\Models;

use App\Services\BackupService;
use Illuminate\Database\Eloquent\Model;

class Backup extends Model
{
    use \App\Models\Concerns\CachesQueries, \App\Models\Concerns\HasUniqueId;
    protected $fillable = ['filename', 'type', 'schedule', 'size', 'status', 'encrypted', 'checksum', 'offsite_path', 'message', 'created_by'];

    protected $casts = ['encrypted' => 'boolean'];

    public function creator() { return $this->belongsTo(User::class, 'created_by')->withTrashed(); }
    public function tests() { return $this->hasMany(BackupTest::class); }

    public function logLabel(): string { return (string) $this->filename; }

    public function fullPath(): string
    {
        return app(BackupService::class)->dir() . DIRECTORY_SEPARATOR . $this->filename;
    }

    public function fileExists(): bool
    {
        return $this->filename && is_file($this->fullPath());
    }
}

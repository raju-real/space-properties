<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BackupTest extends Model
{
    use \App\Models\Concerns\CachesQueries, \App\Models\Concerns\HasUniqueId;
    protected $fillable = ['backup_id', 'tested_at', 'computer', 'result', 'checks', 'notes', 'tested_by'];

    protected $casts = ['tested_at' => 'date', 'checks' => 'array'];

    public function backup() { return $this->belongsTo(Backup::class); }
    public function tester() { return $this->belongsTo(User::class, 'tested_by')->withTrashed(); }
}

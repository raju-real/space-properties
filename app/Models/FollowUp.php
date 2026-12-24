<?php

namespace App\Models;

use App\Models\Concerns\Labels;
use App\Models\Concerns\LogsActivity;
use App\Models\Concerns\VisibleToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FollowUp extends Model
{
    use \App\Models\Concerns\CachesQueries, \App\Models\Concerns\HasUniqueId;
    use SoftDeletes, LogsActivity, Labels, VisibleToUser;

    protected $fillable = [
        'client_id', 'lead_id', 'requirement_id', 'property_id', 'follow_up_at', 'method', 'note', 'status', 'outcome',
        'completed_at', 'completed_by', 'assigned_to', 'created_by',
    ];

    protected $casts = ['follow_up_at' => 'datetime', 'completed_at' => 'datetime'];

    public function client() { return $this->belongsTo(Client::class)->withTrashed(); }
    public function lead() { return $this->belongsTo(Lead::class)->withTrashed(); }
    public function requirement() { return $this->belongsTo(Requirement::class)->withTrashed(); }
    public function property() { return $this->belongsTo(Property::class)->withTrashed(); }
    public function assignee() { return $this->belongsTo(User::class, 'assigned_to')->withTrashed(); }
    public function completer() { return $this->belongsTo(User::class, 'completed_by')->withTrashed(); }

    public function logLabel(): string { return $this->unique_id . ' ' . optional($this->client)->name; }

    public function scopePending($q) { return $q->where('status', 'pending'); }
    public function scopeToday($q) { return $q->pending()->whereDate('follow_up_at', today()); }
    public function scopeOverdue($q) { return $q->pending()->where('follow_up_at', '<', today()); }
    public function scopeUpcoming($q) { return $q->pending()->whereDate('follow_up_at', '>', today()); }

    public function isOverdue(): bool { return $this->status === 'pending' && $this->follow_up_at->lt(today()); }
    public function isToday(): bool { return $this->status === 'pending' && $this->follow_up_at->isToday(); }

    public function methodLabel(): string { return self::optionLabel('followup_methods', $this->method); }
    public function statusLabel(): string { return self::optionLabel('followup_statuses', $this->status); }
}

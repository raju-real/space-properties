<?php

namespace App\Models;

use App\Models\Concerns\HasCode;
use App\Models\Concerns\Labels;
use App\Models\Concerns\LogsActivity;
use App\Models\Concerns\VisibleToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lead extends Model
{
    use \App\Models\Concerns\CachesQueries, \App\Models\Concerns\HasUniqueId;
    use SoftDeletes, HasCode, LogsActivity, Labels, VisibleToUser;

    protected static string $codePrefix = 'LD';

    protected $fillable = [
        'client_id', 'property_id', 'requirement_id', 'stage', 'priority', 'source', 'expected_value', 'notes', 'lost_reason',
        'stage_changed_at', 'assigned_to', 'created_by',
    ];

    protected $casts = ['stage_changed_at' => 'datetime', 'expected_value' => 'float'];

    protected static function booted(): void
    {
        static::saving(function (Lead $lead) {
            if ($lead->isDirty('stage')) $lead->stage_changed_at = now();
        });
    }

    public function client() { return $this->belongsTo(Client::class)->withTrashed(); }
    public function property() { return $this->belongsTo(Property::class)->withTrashed(); }
    public function requirement() { return $this->belongsTo(Requirement::class)->withTrashed(); }
    public function followUps() { return $this->hasMany(FollowUp::class)->latest('follow_up_at'); }
    public function siteVisits() { return $this->hasMany(SiteVisit::class)->latest('visit_at'); }
    public function assignee() { return $this->belongsTo(User::class, 'assigned_to')->withTrashed(); }

    public function logLabel(): string { return $this->code . ' ' . optional($this->client)->name; }

    public function stageLabel(): string { return self::optionLabel('lead_stages', $this->stage); }
    public function sourceLabel(): string { return self::optionLabel('sources', $this->source); }
    public function priorityLabel(): string { return self::optionLabel('lead_priorities', $this->priority); }
}

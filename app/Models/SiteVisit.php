<?php

namespace App\Models;

use App\Models\Concerns\Labels;
use App\Models\Concerns\LogsActivity;
use App\Models\Concerns\VisibleToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SiteVisit extends Model
{
    use \App\Models\Concerns\CachesQueries, \App\Models\Concerns\HasUniqueId;
    use SoftDeletes, LogsActivity, Labels, VisibleToUser;

    protected $fillable = ['client_id', 'property_id', 'lead_id', 'visit_at', 'status', 'feedback', 'next_action', 'assigned_to', 'created_by'];

    protected $casts = ['visit_at' => 'datetime'];

    public function client() { return $this->belongsTo(Client::class)->withTrashed(); }
    public function property() { return $this->belongsTo(Property::class)->withTrashed(); }
    public function lead() { return $this->belongsTo(Lead::class)->withTrashed(); }
    public function assignee() { return $this->belongsTo(User::class, 'assigned_to')->withTrashed(); }

    public function logLabel(): string { return $this->unique_id . ' ' . optional($this->client)->name; }

    public function statusLabel(): string { return self::optionLabel('visit_statuses', $this->status); }
}

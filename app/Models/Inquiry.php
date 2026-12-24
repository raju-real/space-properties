<?php

namespace App\Models;

use App\Models\Concerns\HasCode;
use App\Models\Concerns\Labels;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Which client contacted the company about which property, when, how and who took the call. */
class Inquiry extends Model
{
    use \App\Models\Concerns\CachesQueries, \App\Models\Concerns\HasUniqueId;
    use SoftDeletes, HasCode, LogsActivity, Labels;

    protected static string $codePrefix = 'INQ';

    protected $fillable = ['client_id', 'property_id', 'inquiry_at', 'received_by', 'source', 'interest_status', 'notes', 'created_by'];

    protected $casts = ['inquiry_at' => 'datetime'];

    public function client() { return $this->belongsTo(Client::class)->withTrashed(); }
    public function property() { return $this->belongsTo(Property::class)->withTrashed(); }
    public function receiver() { return $this->belongsTo(User::class, 'received_by')->withTrashed(); }

    public function logLabel(): string { return (string) $this->code; }

    public function scopeVisibleTo($q, ?User $user)
    {
        if (! $user || $user->seesAllRecords()) return $q;

        return $q->where(fn ($q) => $q->where('received_by', $user->id)->orWhere('created_by', $user->id));
    }

    public function sourceLabel(): string { return self::optionLabel('sources', $this->source); }
    public function interestLabel(): string { return self::optionLabel('interest_statuses', $this->interest_status); }
}

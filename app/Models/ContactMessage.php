<?php

namespace App\Models;

use App\Models\Concerns\HasCode;
use App\Models\Concerns\Labels;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A message from the website's Contact Us page. "Convert to lead" links it to a client and a lead. */
class ContactMessage extends Model
{
    use \App\Models\Concerns\CachesQueries, \App\Models\Concerns\HasUniqueId;
    use SoftDeletes, HasCode, LogsActivity, Labels;

    protected static string $codePrefix = 'MSG';

    protected $fillable = ['name', 'mobile', 'email', 'interest', 'subject', 'message', 'status', 'client_id', 'lead_id',
        'handled_by', 'read_at', 'converted_at', 'admin_note', 'ip', 'created_at'];

    protected $casts = ['read_at' => 'datetime', 'converted_at' => 'datetime'];

    public function client() { return $this->belongsTo(Client::class)->withTrashed(); }
    public function lead() { return $this->belongsTo(Lead::class)->withTrashed(); }
    public function handler() { return $this->belongsTo(User::class, 'handled_by')->withTrashed(); }

    public function logLabel(): string { return $this->code . ' ' . $this->name; }

    public function statusLabel(): string { return self::optionLabel('message_statuses', $this->status); }
    public function interestLabel(): string { return $this->interest ? self::optionLabel('contact_interests', $this->interest) : ''; }

    /** The client type a message's interest suggests (buy -> buyer, rent -> tenant ...) */
    public function clientType(): string
    {
        return ['buy' => 'buyer', 'rent' => 'tenant', 'sell' => 'seller', 'rent_out' => 'landlord'][$this->interest] ?? 'buyer';
    }

    public function markRead(?User $user = null): void
    {
        if ($this->status !== 'new') return;
        $this->forceFill(['status' => 'read', 'read_at' => now(), 'handled_by' => $this->handled_by ?? $user?->id])->saveQuietly();
    }
}

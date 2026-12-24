<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Models\Concerns\Labels;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use \App\Models\Concerns\CachesQueries, \App\Models\Concerns\HasUniqueId;
    use HasFactory, Notifiable, SoftDeletes, LogsActivity, Labels;

    protected $fillable = [
        'staff_id', 'name', 'username', 'email', 'phone', 'role', 'designation',
        'joining_date', 'address', 'photo', 'is_active', 'password',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'joining_date' => 'date',
        'is_active' => 'boolean',
        'sidebar_collapsed' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::created(function (User $user) {
            if (empty($user->staff_id)) {
                $user->staff_id = 'STF-' . str_pad((string) $user->id, 3, '0', STR_PAD_LEFT);
                $user->saveQuietly();
            }
        });
    }

    public function logLabel(): string
    {
        return $this->staff_id . ' ' . $this->name;
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function roleLabel(): string
    {
        return self::optionLabel('roles', $this->role);
    }

    public function seesAllRecords(): bool
    {
        return in_array($this->role, config('crm.see_all_roles'), true);
    }

    public function canDelete(): bool
    {
        return in_array($this->role, config('crm.delete_roles'), true);
    }

    /** Module-level permission check, using the (editable) role permission matrix */
    public function canAccess(string $module): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return in_array($module, Setting::rolePermissions()[$this->role] ?? [], true);
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }

    public function photoUrl(): ?string
    {
        return $this->photo ? asset('uploads/' . $this->photo) : null;
    }

    public function initials(): string
    {
        return collect(explode(' ', $this->name))->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode('');
    }

    public function loginHistories() { return $this->hasMany(LoginHistory::class); }
    public function assignedClients() { return $this->hasMany(Client::class, 'assigned_to'); }
    public function assignedProperties() { return $this->hasMany(Property::class, 'assigned_to'); }
    public function assignedLeads() { return $this->hasMany(Lead::class, 'assigned_to'); }
    public function bookings() { return $this->hasMany(Booking::class, 'assigned_to'); }
    public function commissions() { return $this->hasMany(Commission::class, 'user_id'); }
    public function followUps() { return $this->hasMany(FollowUp::class, 'assigned_to'); }
}

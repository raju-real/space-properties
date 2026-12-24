<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    use \App\Models\Concerns\CachesQueries, \App\Models\Concerns\HasUniqueId;
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'action', 'subject_type', 'subject_id', 'description', 'changes', 'ip_address'];

    protected $casts = ['changes' => 'array', 'created_at' => 'datetime'];

    public static function record(string $action, $subject = null, ?string $description = null, ?array $changes = null): void
    {
        try {
            $label = $subject && method_exists($subject, 'logLabel') ? $subject->logLabel() : null;
            static::create([
                'user_id' => auth()->id(),
                'action' => $action,
                'subject_type' => $subject ? class_basename($subject) : null,
                'subject_id' => $subject->id ?? null,
                'description' => $description ?? trim(ucfirst(str_replace('_', ' ', $action)) . ' ' . ($subject ? class_basename($subject) : '') . ' ' . $label),
                'changes' => $changes,
                'ip_address' => app()->runningInConsole() ? 'console' : request()->ip(),
            ]);
        } catch (\Throwable $e) {
            report($e);   // logging must never break the main action
        }
    }

    public function user() { return $this->belongsTo(User::class)->withTrashed(); }
}

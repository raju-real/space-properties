<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoginHistory extends Model
{
    use \App\Models\Concerns\CachesQueries, \App\Models\Concerns\HasUniqueId;
    public $timestamps = false;

    protected $fillable = ['user_id', 'username', 'success', 'ip_address', 'user_agent', 'logged_in_at', 'logged_out_at'];

    protected $casts = ['logged_in_at' => 'datetime', 'logged_out_at' => 'datetime', 'success' => 'boolean'];

    public function user() { return $this->belongsTo(User::class)->withTrashed(); }
}

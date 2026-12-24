<?php

namespace App\Models;

use App\Models\Concerns\Labels;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Expense extends Model
{
    use \App\Models\Concerns\CachesQueries, \App\Models\Concerns\HasUniqueId;
    use SoftDeletes, LogsActivity, Labels;

    protected $fillable = ['date', 'category', 'amount', 'description', 'method', 'reference', 'created_by'];

    protected $casts = ['date' => 'date', 'amount' => 'float'];

    public function creator() { return $this->belongsTo(User::class, 'created_by')->withTrashed(); }

    public function logLabel(): string { return $this->unique_id . ' ' . $this->category . ' ' . money($this->amount); }

    public function categoryLabel(): string { return self::optionLabel('expense_categories', $this->category); }
    public function methodLabel(): string { return self::optionLabel('payment_methods', $this->method); }
}

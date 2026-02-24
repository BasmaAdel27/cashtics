<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WithdrawRequest extends Model
{
    protected $guarded=[];
    
    protected $casts = [
        'amount' => 'decimal:2',
        'commission' => 'decimal:2',
        'total_deduct' => 'decimal:2',
    ];
    
    public function source()
    {
        return $this->morphTo();
    }

    public function task()
    {
        return $this->belongsTo(Task::class);
    }
    
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    
    public function country()
    {
        return $this->belongsTo(Country::class);
    }
}

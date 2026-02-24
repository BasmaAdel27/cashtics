<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $guarded=[];
    public function withdrawRequests()
    {
        return $this->morphMany(WithdrawRequest::class, 'source');
    }
    public function specialOrders()
    {
        return $this->hasMany(SpecialOrder::class);
    }

    public function celebrity()
    {
        return $this->belongsTo(User::class, 'celebrity_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

}

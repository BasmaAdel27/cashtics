<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Ticket extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $guarded=[];
    
    public function messages()
    {
        return $this->hasMany(TicketMessage::class);
    }
    
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function ticketDepartment()
    {
        return $this->belongsTo(TicketDepartment::class, 'department_id');
    }

    public function lastMessage()
    {
        return $this->hasOne(TicketMessage::class)->latestOfMany();
    }
}

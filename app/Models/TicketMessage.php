<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class TicketMessage extends Model implements HasMedia
{
    use InteractsWithMedia;
    protected $guarded=[];

    

    public function ticket() {
        return $this->belongsTo(Ticket::class);
    }
    public function sender() {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /**
     * Get the receiver of this message.
     * If sender is the ticket owner, receiver is admin.
     * If sender is admin, receiver is the ticket owner.
     */
    public function getReceiverAttribute()
    {
        $ticket = $this->ticket;
        if (!$ticket) {
            return null;
        }

        // If sender is the ticket owner, receiver is an admin (first admin)
        if ($this->sender_id === $ticket->user_id) {
            return User::whereHas('roles', function ($query) {
                $query->whereIn('name', ['admin', 'superadmin']);
            })->first();
        }

        // If sender is admin, receiver is the ticket owner
        return $ticket->user;
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('ticket')
            ->useDisk('s3')
            ->singleFile(); // <-- if you want ONLY ONE
    }

}

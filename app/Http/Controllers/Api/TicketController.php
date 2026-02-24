<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\TicketRequest;
use App\Http\Resources\MessageResource;
use App\Http\Resources\SupportTicketResource;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use App\Notifications\TicketCreatedNotification;
use App\Notifications\TicketRepliedNotification;

class TicketController extends Controller
{
    public function tickets()
    {
        $user=auth()->user();
        $tickets = $user->tickets()
            ->with(['lastMessage'])
            ->get();
        return $this->successResponse(SupportTicketResource::collection($tickets));

    }

    public function createTicket(Request $request )
    {
        $user=auth()->user();
       $data= $request->validate([
            'title'=>'required|string|max:60',
            'department_id'=>'required|integer|exists:ticket_departments,id',
            'message'=>'required|string',
                  ]);
        $ticket = Ticket::create([
            'user_id' => $user->id,
            'title' => $request->title,
            'department_id' => $request->department_id,
            'status' => 'processing',
            'ticketNumber'=>rand(00000,99999),
        ]);

        $message = $ticket->messages()->create([
            'sender_id' => $user->id,
            'message' => $request->message,
        ]);

        // Notify admins about new ticket
        try {
            $admins = User::whereHas('roles', function ($query) {
                $query->whereIn('name', ['admin', 'superadmin']);
            })->get();
            if ($admins->isNotEmpty()) {
                Notification::send($admins, new TicketCreatedNotification($ticket));
            }
        } catch (\Throwable $e) {
            // swallow - don't break API if notification fails
        }

        return $this->successResponse(TicketResource::make($ticket),trans('api.ticket_created'));
    }

    public function show($ticket_id)
    {
        $ticket=Ticket::findorfail($ticket_id);
        return $this->successResponse(TicketResource::make($ticket->load('ticketDepartment')));
    }


    public function closeTicket($ticket_id)
    {
        $ticket=Ticket::findorFail($ticket_id);
        $ticket->status='closed';
        $ticket->save();
        return $this->successResponse(TicketResource::make($ticket->load('ticketDepartment')),trans('api.ticket_closed'));

    }

    public function reply(Request $request, $ticket_id)
    {
        $ticket = Ticket::findOrFail($ticket_id);

        if ($ticket->status === 'closed') {
            return $this->errorResponse(message: trans('api.ticket_closed_or_invalid'));
        }

        $data = $request->validate([
            'message' => 'required|string',
            'attachments' => 'nullable|array',
            'attachments.*' => 'nullable|file|mimes:jpg,jpeg,png,pdf,doc,docx|max:2048',
        ]);

        $message = $ticket->messages()->create([
            'sender_id' => auth()->id(),
            'message' => $data['message'],
        ]);

        if (!empty($data['attachments'])) {
            foreach($data['attachments'] as $attachment)
            {
                $message->addMedia($attachment)->toMediaCollection('ticket');
            }
        }

        // Notifications
        try {
            $senderId = auth()->id();
            $ticketOwnerId = $ticket->user_id;

            if ($senderId === $ticketOwnerId) {
                $admins = User::whereHas('roles', function ($query) {
                    $query->whereIn('name', ['admin', 'superadmin']);
                })->get();
                Notification::send($admins, new TicketRepliedNotification($ticket, $message));
            } else {
                $ticket->user?->notify(new TicketRepliedNotification($ticket, $message));
            }
        } catch (\Throwable $e) {
            // ignore notification errors
        }

        return $this->successResponse(
            MessageResource::collection($ticket->messages),
            trans('api.message_sent_successfully')
        );
    }




}

<?php

namespace App\Filament\Resources\TicketResource\Pages;

use App\Filament\Resources\TicketResource;
use App\Models\Ticket;
use Filament\Resources\Pages\Page;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Filament\Notifications\Notification;
use Filament\Forms\Form;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\FileUpload;

class TicketDetails extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $resource = TicketResource::class;
    protected static string $view = 'filament.resources.ticket-resource.pages.ticket-details';
    protected static ?string $title = null;
    protected $listeners = ['refreshComponent' => '$refresh'];

    public Ticket $record;
    public ?array $data = [];

    public function mount(Ticket $record): void
    {
        $this->record = $record->load(['user', 'messages.sender', 'ticketDepartment']);
        $this->dispatch('scroll-to-bottom');
        $this->form->fill();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Textarea::make('messageText')
                    ->label(__('filament.Type_your_reply_here'))
                    ->rows(4),
                FileUpload::make('attachments')
                    ->label(__('filament.Attachment'))
                    ->maxSize(2048)
                    ->acceptedFileTypes(['image/*', 'application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'])
                    ->disk('s3')
                    ->directory('temp-ticket-attachments')
                    ->visibility('private')
            ])
            ->statePath('data');
    }

    public function getTitle(): string
    {
        return __('filament.Ticket_Details');
    }

    public function closeTicket()
    {
        try {
            // Method 1: Use direct DB query to avoid model events
            DB::table('tickets')
                ->where('id', $this->record->id)
                ->update([
                    'status' => 'closed',
                    'updated_at' => now(),
                ]);

            // Method 2: Also update the model instance
            $this->record->status = 'closed';

            $this->record->save();

            // Force reload the entire page
            $this->js('window.location.reload()');

        } catch (\Exception $e) {
            Notification::make()
                ->title('Error: ' . $e->getMessage())
                ->danger()
                ->send();
        }
    }
    public function sendMessage()
    {
        $data = $this->form->getState();

        try {
            // Validate that either message or attachment exists
            if (empty(trim($data['messageText'] ?? '')) && empty($data['attachments'])) {
                Notification::make()
                    ->title(__('api.message_or_attachment_required'))
                    ->danger()
                    ->send();
                return;
            }

            DB::beginTransaction();

            // Update ticket status and create message
            $this->record->update(['status' => 'answered']);

            $message = $this->record->messages()->create([
                'sender_id' => Auth::id(),
                'message' => !empty(trim($data['messageText'] ?? '')) ? $data['messageText'] : '',
            ]);

            // Process attachments if any
            if (!empty($data['attachments'])) {
                try {
                    $message->addMediaFromDisk($data['attachments'], 's3')
                        ->toMediaCollection('ticket');

                    Log::info('Ticket attachment uploaded successfully', [
                        'ticket_id' => $this->record->id,
                        'message_id' => $message->id,
                        'file_path' => $data['attachments'],
                    ]);
                } catch (\Exception $e) {
                    Log::error('Failed to upload ticket attachment', [
                        'ticket_id' => $this->record->id,
                        'message_id' => $message->id ?? null,
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString(),
                    ]);

                    DB::rollBack();

                    Notification::make()
                        ->title(__('api.attachment_upload_failed'))
                        ->description($e->getMessage())
                        ->danger()
                        ->send();
                    return;
                }
            }

            DB::commit();

            // Notify ticket owner about admin reply
            try {
                $this->record->user?->notify(new \App\Notifications\TicketRepliedNotification($this->record, $message));
            } catch (\Throwable $e) {
                // ignore notification errors
                Log::warning('Failed to send ticket reply notification', [
                    'ticket_id' => $this->record->id,
                    'message_id' => $message->id,
                    'error' => $e->getMessage(),
                ]);
            }

            // Reset form and notify
            $this->form->fill();

            $this->dispatch('message-sent');
            $this->dispatch('scroll-to-bottom');

            Notification::make()
                ->title(__('api.message_sent_successfully'))
                ->success()
                ->send();

            Log::info('Ticket message sent successfully', [
                'ticket_id' => $this->record->id,
                'message_id' => $message->id,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Failed to send ticket message', [
                'ticket_id' => $this->record->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            Notification::make()
                ->title(__('api.message_send_failed'))
                ->danger()
                ->send();
        }
    }

    public function scrollToBottom()
    {
        $this->dispatch('scroll-to-bottom');
    }

    protected function getListeners()
    {
        return [
            'ticket-closed' => '$refresh',
            'messageSent' => '$refresh',
            'scroll-to-bottom' => 'scrollToBottom'
        ];
    }
}

<x-filament::page>
    <title>{{ $this->getTitle() }}</title>
    <div class="space-y-6" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        {{-- Header --}}
        <div class="flex justify-between items-center gap-4 flex-wrap pb-4 border-b border-gray-200 dark:border-gray-700">
            <div class="flex items-center gap-3">
                <div class="p-2 bg-primary-50 dark:bg-primary-900/20 rounded-lg">
                    <x-filament::icon icon="heroicon-o-ticket" class="w-6 h-6 text-primary-600 dark:text-primary-400" />
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white">
                        {{ $record->user->username }}
                    </h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        {{ __('filament.Ticket') }} #{{ $record->ticketNumber }}
                    </p>
                </div>
            </div>

            @if ($record->status !== 'closed')
                <x-filament::button
                    color="danger"
                    wire:click="closeTicket"
                    wire:loading.attr="disabled"
                    wire:target="closeTicket"
                    icon="heroicon-o-lock-closed"
                    class="{{ app()->getLocale() === 'ar' ? 'mr-auto' : 'ml-auto' }} shadow-sm">
                    <span wire:loading.remove wire:target="closeTicket">
                        {{ __('filament.End_Conversation_and_Close_Ticket') }}
                    </span>
                    <span wire:loading wire:target="closeTicket">
                        <x-filament::loading-indicator class="w-4 h-4" />
                    </span>
                </x-filament::button>
            @endif
        </div>

        {{-- Ticket Info --}}
        <div class="p-5 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="flex items-start gap-3">
                    <div class="p-2 bg-gray-100 dark:bg-gray-700 rounded-lg">
                        <x-filament::icon icon="heroicon-o-clock" class="w-5 h-5 text-gray-600 dark:text-gray-400" />
                    </div>
                    <div>
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1">
                            {{ __('filament.Opened_at') }}
                        </p>
                        <p class="text-sm font-semibold text-gray-900 dark:text-white">
                            {{ $record->created_at->translatedFormat('d/m/Y - h:i A') }}
                        </p>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <div class="p-2 bg-gray-100 dark:bg-gray-700 rounded-lg">
                        <x-filament::icon icon="heroicon-o-building-office" class="w-5 h-5 text-gray-600 dark:text-gray-400" />
                    </div>
                    <div>
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1">
                            {{ __('filament.ticket_department') }}
                        </p>
                        <p class="text-sm font-semibold text-gray-900 dark:text-white">
                            {{ $record->ticketDepartment->name }}
                        </p>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <div class="p-2 bg-gray-100 dark:bg-gray-700 rounded-lg">
                        <x-filament::icon icon="heroicon-o-check-circle" class="w-5 h-5 text-gray-600 dark:text-gray-400" />
                    </div>
                    <div>
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1">
                            {{ __('filament.status') }}
                        </p>
                        <span
                            class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold
                            {{ $record->status === 'answered' ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400' : '' }}
                            {{ $record->status === 'closed' ? 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400' : '' }}
                            {{ $record->status === 'processing' ? 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400' : '' }}">
                            {{ __('filament.' . $record->status) }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Messages Container --}}
        <div class="relative">
            <div id="chat-container" class="border border-gray-200 dark:border-gray-700 rounded-xl bg-gray-50 dark:bg-gray-900 overflow-hidden"
                 style="height: 500px; overflow-y: auto;">
                <div id="chat-box" class="p-4">
                    @forelse ($record->messages as $index => $message)
                        @php
                            $isMine = $message->sender_id == auth()->id();
                            $currentDate = $message->created_at->format('Y-m-d');
                            $previousDate = $index > 0 ? $record->messages[$index - 1]->created_at->format('Y-m-d') : null;
                            $showDateSeparator = $index === 0 || $currentDate !== $previousDate;

                            // Check if previous message is from same sender (for spacing)
                            $previousSenderId = $index > 0 ? $record->messages[$index - 1]->sender_id : null;
                            $isSameSender = $previousSenderId === $message->sender_id && !$showDateSeparator;

                            // Format date label
                            $dateLabel = '';
                            if ($showDateSeparator) {
                                $messageDate = $message->created_at->startOfDay();
                                $today = now()->startOfDay();
                                $yesterday = now()->subDay()->startOfDay();

                                if ($messageDate->equalTo($today)) {
                                    $dateLabel = app()->getLocale() === 'ar' ? 'اليوم' : 'Today';
                                } elseif ($messageDate->equalTo($yesterday)) {
                                    $dateLabel = app()->getLocale() === 'ar' ? 'أمس' : 'Yesterday';
                                } else {
                                    $dateLabel = $message->created_at->translatedFormat('d M Y');
                                }
                            }
                        @endphp

                        {{-- Date Separator --}}
                        @if ($showDateSeparator)
                            <div class="flex items-center justify-center py-4 {{ $index > 0 ? 'mt-4' : '' }}">
                                <div class="flex items-center gap-2 px-4 py-1.5 bg-white dark:bg-gray-800 rounded-full border border-gray-200 dark:border-gray-700 shadow-sm">
                                    <span class="text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wide">
                                        {{ $dateLabel }}
                                    </span>
                                </div>
                            </div>
                        @endif

                        <div class="flex gap-3 {{ $isMine ? 'flex-row-reverse' : '' }} group {{ $isSameSender ? 'mt-1' : 'mt-4' }}">
                            {{-- Avatar --}}
                            <div class="flex-shrink-0 {{ $isSameSender ? 'invisible' : '' }}">
                                <div class="w-10 h-10 rounded-full bg-gradient-to-br {{ $isMine ? 'from-primary-500 to-primary-600' : 'from-gray-400 to-gray-500' }} flex items-center justify-center text-white font-semibold text-sm shadow-sm">
                                    {{ strtoupper(substr($message->sender->username, 0, 1)) }}
                                </div>
                            </div>

                            {{-- Message Bubble --}}
                            <div class="flex flex-col {{ $isMine ? 'items-end' : 'items-start' }} max-w-[75%] flex-1">
                                {{-- Sender Name & Time --}}
                                @if (!$isSameSender)
                                    <div class="flex items-center gap-2 mb-1 px-1 {{ $isMine ? 'flex-row-reverse' : '' }}">
                                        <span class="text-xs font-medium text-gray-600 dark:text-gray-400">
                                            {{ $isMine ? __('You') : $message->sender->username }}
                                        </span>
                                        <span class="text-xs text-gray-400 dark:text-gray-500">
                                            {{ $message->created_at->translatedFormat('h:i A') }}
                                        </span>
                                    </div>
                                @else
                                    <div class="flex items-center gap-2 mb-1 px-1 {{ $isMine ? 'flex-row-reverse' : '' }}">
                                        <span class="text-xs text-gray-400 dark:text-gray-500">
                                            {{ $message->created_at->translatedFormat('h:i A') }}
                                        </span>
                                    </div>
                                @endif

                                {{-- Message Content --}}
                                <div class="relative px-4 py-2.5 rounded-2xl shadow-sm
                                    {{ $isMine
                                        ? 'bg-primary-500 text-white rounded-br-sm'
                                        : 'bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 rounded-bl-sm border border-gray-200 dark:border-gray-700' }}">
                                    <p class="text-sm whitespace-pre-wrap break-words leading-relaxed">
                                        {{ $message->message }}
                                    </p>

                                    {{-- Attachments --}}
                                    @if ($message->hasMedia('ticket'))
                                        <div class="mt-3 space-y-2 -mx-1">
                                            @foreach ($message->getMedia('ticket') as $media)
                                                @if (str_starts_with($media->mime_type, 'image/'))
                                                    <a href="{{ $media->getUrl() }}" target="_blank"
                                                       class="block rounded-lg overflow-hidden border-2 {{ $isMine ? 'border-white/20' : 'border-gray-200 dark:border-gray-700' }} hover:opacity-90 transition-opacity">
                                                        <img src="{{ $media->getUrl() }}" alt="Attachment"
                                                             class="max-w-full h-auto max-h-64 object-cover">
                                                    </a>
                                                @else
                                                    <a href="{{ $media->getUrl() }}" target="_blank"
                                                       class="flex items-center gap-2 px-3 py-2 rounded-lg {{ $isMine ? 'bg-white/10 text-white hover:bg-white/20' : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600' }} transition-colors">
                                                        <x-filament::icon icon="heroicon-o-document"
                                                                          class="w-5 h-5 flex-shrink-0" />
                                                        <span class="text-sm truncate max-w-[200px]">
                                                            {{ $media->name }}
                                                        </span>
                                                        <x-filament::icon icon="heroicon-o-arrow-down-tray"
                                                                          class="w-4 h-4 flex-shrink-0 ml-auto" />
                                                    </a>
                                                @endif
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="flex items-center justify-center h-full py-12">
                            <div class="text-center">
                                <x-filament::icon icon="heroicon-o-chat-bubble-left-right"
                                                  class="w-12 h-12 text-gray-400 dark:text-gray-600 mx-auto mb-3" />
                                <p class="text-gray-500 dark:text-gray-400">
                                    {{ __('filament.No_messages_yet') }}
                                </p>
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        @if ($record->status != 'closed')
            <form wire:submit.prevent="sendMessage" class="mt-4">
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm p-4">
                    <div class="space-y-4">
                        {{ $this->form }}
                    </div>

                    <div class="flex justify-end gap-2 mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <x-filament::button type="submit" color="primary" icon="heroicon-o-paper-airplane"
                                            wire:loading.attr="disabled" wire:target="sendMessage" size="md"
                                            class="shadow-sm">
                            <span wire:loading.remove wire:target="sendMessage">
                                {{ __('filament.Send_Reply') }}
                            </span>
                            <span wire:loading wire:target="sendMessage">
                                <x-filament::loading-indicator class="w-4 h-4" />
                            </span>
                        </x-filament::button>
                    </div>
                </div>
            </form>
        @else
            <div class="mt-4 p-4 bg-red-50 dark:bg-red-900/20 rounded-xl border border-red-200 dark:border-red-900 text-center">
                <div class="flex items-center justify-center gap-2">
                    <x-filament::icon icon="heroicon-o-lock-closed" class="w-5 h-5 text-red-600 dark:text-red-400" />
                    <p class="text-red-700 dark:text-red-300 font-medium">
                        {{ __('filament.Ticket_closed_message') }}
                    </p>
                </div>
            </div>
        @endif
    </div>

    @push('styles')
        <style>
            #chat-container {
                scroll-behavior: smooth;
            }

            #chat-container::-webkit-scrollbar {
                width: 8px;
            }

            #chat-container::-webkit-scrollbar-track {
                background: transparent;
            }

            #chat-container::-webkit-scrollbar-thumb {
                background: rgb(203 213 225);
                border-radius: 4px;
            }

            #chat-container::-webkit-scrollbar-thumb:hover {
                background: rgb(148 163 184);
            }

            .dark #chat-container::-webkit-scrollbar-thumb {
                background: rgb(55 65 81);
            }

            .dark #chat-container::-webkit-scrollbar-thumb:hover {
                background: rgb(75 85 99);
            }
        </style>
    @endpush

    @push('scripts')
        <script>
            document.addEventListener('livewire:init', () => {
                // Scroll functionality with smooth behavior
                const scrollToBottom = () => {
                    const container = document.getElementById('chat-container');
                    if (container) {
                        container.scrollTo({
                            top: container.scrollHeight,
                            behavior: 'smooth'
                        });
                    }
                };

                // Initial scroll with retry
                const scrollWithRetry = (attempts = 0) => {
                    scrollToBottom();
                    const container = document.getElementById('chat-container');
                    if (container && container.scrollHeight - container.scrollTop <= container.clientHeight + 50) {
                        return;
                    }
                    if (attempts < 5) {
                        setTimeout(() => scrollWithRetry(attempts + 1), 200);
                    }
                };
                scrollWithRetry();

                // Event listeners
                Livewire.on('message-sent', () => setTimeout(scrollToBottom, 100));
                Livewire.on('ticket-closed', () => setTimeout(scrollToBottom, 100));
                Livewire.on('attachmentsUpdated', scrollToBottom);
            });
        </script>
    @endpush
</x-filament::page>

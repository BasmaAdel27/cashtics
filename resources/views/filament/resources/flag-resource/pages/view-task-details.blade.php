<x-filament-panels::page>
    <div class="space-y-6">
        @if($record && $record->submissionTask)
            @php
                $task = $record->submissionTask->task;
                $submissionTask = $record->submissionTask;
            @endphp

            {{-- Task Information Section --}}
            <x-filament::section>
                <x-slot name="heading">
                    {{ __('filament.task_details') }}
                </x-slot>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    {{-- Username --}}
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            {{ __('filament.username') }}
                        </label>
                        <div class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                            {{ $task->user->username ?? '-' }}
                        </div>
                    </div>

                    {{-- Platform --}}
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            {{ __('filament.platform') }}
                        </label>
                        <div class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                            {{ $task->social->name ?? '-' }}
                        </div>
                    </div>

                    {{-- Service Name --}}
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            {{ __('filament.service_name') }}
                        </label>
                        <div class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                            {{ $task->ServiceName->name ?? '-' }}
                        </div>
                    </div>

                    {{-- Country --}}
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            {{ __('filament.country') }}
                        </label>
                        <div class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                            {{ $task->country->name ?? '-' }}
                        </div>
                    </div>

                    {{-- Age Range --}}
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            {{ __('filament.ageRange') }}
                        </label>
                        <div class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                            @if($task->ageRange)
                                {{ __('filament.from') }} {{ $task->ageRange->min_age }} {{ __('filament.to') }} {{ $task->ageRange->max_age }}
                            @else
                                -
                            @endif
                        </div>
                    </div>

                    {{-- Total Amount --}}
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            {{ __('filament.total_amount') }}
                        </label>
                        <div class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                            {{ $task->total_amount ?? '-' }}
                        </div>
                    </div>

                    {{-- Total Number --}}
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            {{ __('filament.total_number') }}
                        </label>
                        <div class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                            {{ $task->total_number ?? '-' }}
                        </div>
                    </div>

                    {{-- Amount Per Person --}}
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            {{ __('filament.amount_per_person') }}
                        </label>
                        <div class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                            {{ $task->amount_per_person ?? '-' }}
                        </div>
                    </div>
                </div>

                {{-- Task Details (Full Width) --}}
                <div class="mt-6">
                    <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                        {{ __('filament.details') }}
                    </label>
                    <div class="mt-1 text-sm text-gray-900 dark:text-gray-100 whitespace-pre-wrap">
                        {{ $task->task_details ?? '-' }}
                    </div>
                </div>

                {{-- Task Link (Full Width) --}}
                <div class="mt-6">
                    <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                        {{ __('filament.link') }}
                    </label>
                    <div class="mt-1 text-sm">
                        @if($task->task_link)
                            <a href="{{ $task->task_link }}" target="_blank" class="text-primary-600 dark:text-primary-400 underline hover:no-underline">
                                🔗 {{ $task->task_link }}
                            </a>
                        @else
                            <span class="text-gray-900 dark:text-gray-100">-</span>
                        @endif
                    </div>
                </div>

                {{-- Image for 'other' type --}}
                @if(optional($task->serviceName)->type === 'other' && $submissionTask->hasMedia('submittedTask_img'))
                    <div class="mt-6">
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            {{ __('filament.image') }}
                        </label>
                        <div class="mt-2">
                            @foreach($submissionTask->getMedia('submittedTask_img') as $media)
                                <img src="{{ $media->getUrl() }}" alt="Task Image" class="max-w-md rounded-lg shadow-md">
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Video Type Questions --}}
                @if(optional($task->ServiceName)->type === 'video')
                    <div class="mt-6 grid grid-cols-1 md:grid-cols-3 gap-6">
                        {{-- Question --}}
                        <div>
                            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                {{ __('filament.question') }}
                            </label>
                            <div class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                                {{ $task->question ?? '-' }}
                            </div>
                        </div>

                        {{-- Answer --}}
                        <div>
                            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                {{ __('filament.answer') }}
                            </label>
                            <div class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                                {{ $submissionTask->taskAnswer?->answer ?? '-' }}
                            </div>
                        </div>

                        {{-- Correct Answer --}}
                        <div>
                            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                {{ __('filament.the_correct_answer') }}
                            </label>
                            <div class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                                {{ $submissionTask->correctAnswer?->answer ?? '-' }}
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Flag Information --}}
                @if(isset($submissionTask->flag))
                    <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                {{ __('filament.flag') }}
                            </label>
                            <div class="mt-1 text-lg">
                                {{ $submissionTask->flag ? '🚩' : '❌' }}
                            </div>
                        </div>

                        @if($submissionTask->flag === 1)
                            <div>
                                <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                    {{ __('filament.reason_flag') }}
                                </label>
                                <div class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                                    {{ $submissionTask->reason_flag ?? '-' }}
                                </div>
                            </div>
                        @endif
                    </div>
                @endif

                {{-- Timestamps --}}
                <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            {{ __('filament.created_at') }}
                        </label>
                        <div class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                            {{ $submissionTask->created_at ? $submissionTask->created_at->format('Y-m-d H:i') : '-' }}
                        </div>
                    </div>

                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            {{ __('filament.updated_at') }}
                        </label>
                        <div class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                            {{ $submissionTask->updated_at ? $submissionTask->updated_at->format('Y-m-d H:i') : '-' }}
                        </div>
                    </div>
                </div>
            </x-filament::section>
        @else
            <x-filament::section>
                <div class="text-center text-gray-500">
                    {{ __('No task details available') }}
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>

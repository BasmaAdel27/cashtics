<?php

namespace App\Filament\Resources\FlagResource\Pages;

use App\Filament\Resources\FlagResource;
use App\Models\Flag;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\Page;
use Illuminate\Support\HtmlString;

class ViewTaskDetails extends Page
{
    protected static string $resource = FlagResource::class;

    protected static string $view = 'filament.resources.flag-resource.pages.view-task-details';

    public Flag $record;

    public function mount(int | string $record): void
    {
        $this->record = Flag::with(['submissionTask.task.user', 'submissionTask.task.social', 'submissionTask.task.ServiceName', 'submissionTask.task.country', 'submissionTask.task.ageRange', 'submissionTask.taskAnswer', 'submissionTask.correctAnswer'])->findOrFail($record);
    }

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('back')
                ->label(__('filament.view'))
                ->icon('heroicon-o-arrow-left')
                ->url(FlagResource::getUrl('index')),
        ];
    }

    public function getTitle(): string
    {
        return __('filament.task_details');
    }
}

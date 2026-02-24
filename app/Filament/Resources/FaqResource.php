<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FaqResource\Pages;
use App\Filament\Resources\FaqResource\RelationManagers;
use App\Models\Faq;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Validation\Rule;

class FaqResource extends Resource
{
    protected static ?string $model = Faq::class;

    protected static ?string $navigationIcon = 'heroicon-o-question-mark-circle';

    public static function getNavigationSort(): int
    {
        return 9;
    }
    public static function getModelLabel(): string
    {
        return __('filament.faq');
    }
    public static function getNavigationLabel(): string
    {
        return __('filament.FAQS');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.FAQS');
    }
//    public static function canViewAny(): bool
//    {
//        return auth()->user()?->can('faqs-read');
//    }
//
//    public static function canView(Model $record): bool
//    {
//        return auth()->user()?->can('faqs-read');
//    }
//
//    public static function canCreate(): bool
//    {
//        return auth()->user()?->can('faqs-create');
//    }
//
//    public static function canDelete(Model $record): bool
//    {
//        return auth()->user()?->can('faqs-delete');
//    }
//
//    public static function canUpdate(Model $record): bool
//    {
//        return auth()->user()?->can('faqs-update');
//    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('question.en')
                    ->label(__('filament.question_en'))
                    ->rule(function ($livewire) {
                        return Rule::unique('faqs', 'question->en')
                            ->ignore($livewire->record?->id);
                    })
                    ->required(),

                Forms\Components\TextInput::make('question.ar')
                    ->label(__('filament.question_ar'))
                    ->rule(function ($livewire) {
                        return Rule::unique('faqs', 'question->ar')
                            ->ignore($livewire->record?->id);
                    })
                    ->required(),

                Forms\Components\TextInput::make('answer.en')
                    ->label(__('filament.answer_en'))
                    ->rule(function ($livewire) {
                        return Rule::unique('faqs', 'answer->en')
                            ->ignore($livewire->record?->id);
                    })
                    ->required(),

                Forms\Components\TextInput::make('answer.ar')
                    ->label(__('filament.answer_ar'))
                    ->rule(function ($livewire) {
                        return Rule::unique('faqs', 'answer->ar')
                            ->ignore($livewire->record?->id);
                    })
                    ->required(),

                Forms\Components\Select::make('status')
                    ->label(__('filament.status'))
                    ->options([
                        true => __('filament.active'),
                        false => __('filament.inactive'),
                    ])
                    ->default(false)
                    ->required()
            ]);

    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('question')
                    ->label(__('filament.question'))
                    ->sortable()
                    ->searchable(),

                Tables\Columns\ToggleColumn::make('status')
                    ->label(__('filament.status'))
                    ->onColor('success')
                    ->offColor('danger')
                    ->updateStateUsing(function ($record, $state) {
                        $record->status = $state;
                        $record->save();
                    }),

                Tables\Columns\TextColumn::make('created_at')->label(__('filament.created_at')),
                Tables\Columns\TextColumn::make('updated_at')->label(__('filament.updated_at')),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->url(fn ($record) => FaqResource::getUrl('view', ['record' => $record])),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()

            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFaqs::route('/'),
            'create' => Pages\CreateFaq::route('/create'),
            'edit' => Pages\EditFaq::route('/{record}/edit'),
            'view' => Pages\ViewFaq::route('/{record}'),
        ];
    }
}

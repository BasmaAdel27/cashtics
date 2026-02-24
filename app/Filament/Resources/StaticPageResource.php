<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StaticPageResource\Pages;
use App\Filament\Resources\StaticPageResource\RelationManagers;
use App\Models\StaticPage;
use Filament\Forms;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use FilamentTiptapEditor\TiptapEditor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StaticPageResource extends Resource
{
    protected static ?string $model = StaticPage::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    public static function getNavigationSort(): int
    {
        return 11;
    }
    public static function getModelLabel(): string
    {
        return __('filament.static_page');
    }
    public static function getNavigationLabel(): string
    {
        return __('filament.Static_Pages');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.Static_Pages');
    }
    public static function canViewAny(): bool
    {
        return auth()->user()?->can('static_pages-read');
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('static_pages-read');
    }




    public static function canUpdate(Model $record): bool
    {
        return auth()->user()?->can('static_pages-update');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name.en')
                    ->label(__('filament.name_en'))
                    ->rule(function ($livewire) {
                        return Rule::unique('static_pages', 'name->en')
                            ->ignore($livewire->record?->id);
                    })
                    ->afterStateUpdated(function (\Closure $set, $state) {
                        $set('slug', Str::slug($state));
                    })
                    ->required(),
                Forms\Components\TextInput::make('name.ar')
                    ->label(__('filament.name_ar'))
                    ->rule(function ($livewire) {
                        return Rule::unique('static_pages', 'name->ar')
                            ->ignore($livewire->record?->id);
                    })
                    ->afterStateUpdated(function (\Closure $set, $state) {
                        $set('slug', Str::slug($state));
                    })
                    ->required(),

                Forms\Components\TextInput::make('title.en')
                    ->label(__('filament.title_en'))
                    ->rule(function ($livewire) {
                        return Rule::unique('static_pages', 'title->en')
                            ->ignore($livewire->record?->id);
                    })
                    ->afterStateUpdated(function (\Closure $set, $state) {
                        $set('slug', Str::slug($state));
                    })
                    ->required(),

                Forms\Components\TextInput::make('title.ar')
                    ->label(__('filament.title_ar'))
                    ->rule(function ($livewire) {
                        return Rule::unique('static_pages', 'title->ar')
                            ->ignore($livewire->record?->id);
                    })
                    ->required(),

                RichEditor::make('content.en')
                    ->label(__('filament.content_en'))
                    ->rule(function ($livewire) {
                        return Rule::unique('static_pages', 'content->en')
                            ->ignore($livewire->record?->id);
                    })
                    ->required(),

                RichEditor::make('content.ar')
                    ->label(__('filament.content_ar'))
                    ->rule(function ($livewire) {
                        return Rule::unique('static_pages', 'content->ar')
                            ->ignore($livewire->record?->id);
                    })
                    ->required(),
                Forms\Components\SpatieMediaLibraryFileUpload::make('static_page')
                    ->label(__('filament.image'))
                    ->collection('static_page')
                    ->image()
                    ->imagePreviewHeight('100')
                    ->required(),
                Forms\Components\Select::make('status')
                    ->label(__('filament.status'))
                    ->options([
                        true => __('filament.active'),
                        false => __('filament.inactive'),
                    ])
                    ->default(false)
                    ->required(),
                  Forms\Components\Repeater::make('steps')
                      ->relationship()
                      ->label('Steps')
                      ->columnSpan('full')
                      ->columns(2)
                      ->schema([
                          TextInput::make('step_name.en')
                              ->label('step_name_en')
                              ->required(),
                          TextInput::make('step_name.ar')
                              ->label('step_name_ar'),
                          Textarea::make('step_description.en')
                              ->label('step_description_en')
                              ->required(),
                          Textarea::make('step_description.ar')
                              ->label('step_description_ar'),
                          TextInput::make('step_order')
                              ->label('step_order')
                              ->numeric()
                              ->required(),
                          Forms\Components\SpatieMediaLibraryFileUpload::make('step_icon')
                              ->label(__('filament.icon'))
                              ->collection('step_icon')
                              ->image()
                              ->imagePreviewHeight('50')
                              ->required(),
                          Forms\Components\Select::make('status')
                              ->label(__('filament.status'))
                              ->options([
                                  true => __('filament.active'),
                                  false => __('filament.inactive'),
                              ])
                              ->default(false)
                              ->required(),
                      ])
                      ->createItemButtonLabel('Add Step')
                      ->visible(fn ($get) => $get('slug') === 'how-works'), // <-- show only if slug = how-works

            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('filament.name'))->searchable()->sortable(),
                TextColumn::make('title')->label(__('filament.title'))->searchable()->sortable(),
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
                Tables\Actions\EditAction::make(),
                Tables\Actions\ViewAction::make()
                    ->url(fn ($record) => StaticPageResource::getUrl('view', ['record' => $record])),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
//                    Tables\Actions\DeleteBulkAction::make(),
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
            'index' => Pages\ListStaticPages::route('/'),
//            'create' => Pages\CreateStaticPage::route('/create'),
            'edit' => Pages\EditStaticPage::route('/{record}/edit'),
            'view' => Pages\ViewStaticPage::route('/{record}'),
        ];
    }
}

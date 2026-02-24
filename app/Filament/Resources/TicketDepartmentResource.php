<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TicketDepartmentResource\Pages;
use App\Filament\Resources\TicketDepartmentResource\RelationManagers;
use App\Models\TicketDepartment;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Validation\Rule;

class TicketDepartmentResource extends Resource
{
    protected static ?string $model = TicketDepartment::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    public static function getNavigationGroup(): ?string
    {
        return __('filament.settings');
    }
    public static function getNavigationSort(): int
    {
        return 4;
    }
    public static function getModelLabel(): string
    {
        return __('filament.ticket_department');
    }
    public static function getNavigationLabel(): string
    {
        return __('filament.ticket_departments');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.ticket_departments');
    }
    //    public static function canViewAny(): bool
    //    {
    //        return auth()->user()?->can('ticket_departments-read');
    //    }
    //
    //    public static function canView(Model $record): bool
    //    {
    //        return auth()->user()?->can('ticket_departments-read');
    //    }
    //
    //    public static function canCreate(): bool
    //    {
    //        return auth()->user()?->can('ticket_departments-create');
    //    }
    //    public static function canDelete(Model $record): bool
    //    {
    //        return auth()->user()?->can('ticket_departments-delete');
    //    }
    //
    //    public static function canUpdate(Model $record): bool
    //    {
    //        return auth()->user()?->can('ticket_departments-update');
    //    }
    //

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name.en')
                    ->label(__('filament.name_en'))
                    ->rule(function ($livewire) {
                        return Rule::unique('ticket_departments', 'name->en')
                            ->ignore($livewire->record?->id);
                    })
                    ->required(),

                Forms\Components\TextInput::make('name.ar')
                    ->label(__('filament.name_ar'))
                    ->rule(function ($livewire) {
                        return Rule::unique('ticket_departments', 'name->ar')
                            ->ignore($livewire->record?->id);
                    })
                    ->required(),
                Forms\Components\TextInput::make('order')
                    ->label(__('filament.order'))
                    ->required()
                    ->numeric()
                    ->minValue(1),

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
                Tables\Columns\TextColumn::make('name')
                    ->label(__('filament.name'))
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
                Tables\Columns\TextColumn::make('order')
                    ->label(__('filament.order'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')->label(__('filament.created_at')),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->url(fn ($record) => TicketDepartmentResource::getUrl('view', ['record' => $record])),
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
            'index' => Pages\ListTicketDepartments::route('/'),
            'create' => Pages\CreateTicketDepartment::route('/create'),
            'edit' => Pages\EditTicketDepartment::route('/{record}/edit'),
            'view' => Pages\ViewTicketDepartment::route('/{record}'),
        ];
    }
}

<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TicketResource\Pages;
use App\Filament\Resources\TicketResource\RelationManagers;
use App\Models\Ticket;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\App;

class TicketResource extends Resource
{
    protected static ?string $model = Ticket::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left';

    public static function getNavigationSort(): int
    {
        return 10;
    }
    public static function getModelLabel(): string
    {
        return __('filament.Tickets');
    }
    public static function getNavigationLabel(): string
    {
        return __('filament.Tickets');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.Tickets');
    }
//    public static function canViewAny(): bool
//    {
//        return auth()->user()?->can('tickets-read');
//    }
//
//    public static function canView(Model $record): bool
//    {
//        return auth()->user()?->can('tickets-read');
//    }
//

//
//    public static function canDelete(Model $record): bool
//    {
//        return auth()->user()?->can('tickets-delete');
//    }
//


    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                //
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('ticketNumber')->label(__('filament.ticketNumber'))->searchable()->sortable(),
                TextColumn::make('user.username')->label(__('filament.username'))->searchable()->sortable(),
                TextColumn::make('title')->label(__('filament.title'))->searchable()->sortable(),
                TextColumn::make('ticketDepartment.name')->label(__('filament.ticket_department'))->searchable(),

                Tables\Columns\BadgeColumn::make('status')
                    ->label(__('filament.status'))
                    ->colors([
                        'primary' => 'processing',
                        'success' => 'answered',
                        'danger' => 'closed',
                    ])
                    ->formatStateUsing(fn ($state) => ucfirst(__('filament.'.$state))),

                TextColumn::make('created_at')->dateTime()->label(__('filament.Opened_at')),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('filament.status'))
                    ->options([
                        'processing' => __('filament.processing'),
                        'answered' => __('filament.answered'),
                        'closed' => __('filament.closed'),
                    ])
                    ->attribute('status')
            ])
            ->actions([
                Tables\Actions\Action::make('reply')
                    ->label(__('filament.Ticket_Details'))
                    ->url(fn (Ticket $record) => Pages\TicketDetails::getUrl(['record' => $record->id]))
                    ->icon('heroicon-o-chat-bubble-left')
                    ->color('primary'),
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
            'index' => Pages\ListTickets::route('/'),
//            'create' => Pages\CreateTicket::route('/create'),
//            'edit' => Pages\EditTicket::route('/{record}/edit'),
            'ticket-details' => Pages\TicketDetails::route('/{record}'),
            ];
    }
}

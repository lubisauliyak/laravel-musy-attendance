<?php

namespace App\Filament\Resources\Meetings\RelationManagers;

use App\Enums\AuditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class AuditLogsRelationManager extends RelationManager
{
    protected static string $relationship = 'auditLogs';

    protected static ?string $title = 'Log Pertemuan';

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return (string) $ownerRecord->auditLogs()->count();
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y H:i:s', 'Asia/Jakarta')
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Pelaku')
                    ->placeholder('Sistem'),
                TextColumn::make('action')
                    ->label('Aksi')
                    ->badge(),
                TextColumn::make('reason')
                    ->label('Alasan')
                    ->placeholder('-'),
                TextColumn::make('meta')
                    ->label('Detail')
                    ->formatStateUsing(static fn (?array $state): string => $state !== null ? json_encode($state, JSON_UNESCAPED_UNICODE) : '-')
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('user_id')
                    ->label('Pelaku')
                    ->relationship('user', 'name'),
                SelectFilter::make('action')
                    ->label('Jenis Aksi')
                    ->options(AuditAction::class),
            ]);
    }
}

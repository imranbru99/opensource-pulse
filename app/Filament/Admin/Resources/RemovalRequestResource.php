<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Domain\Repositories\Actions\RevokePrivateAccessAction;
use App\Filament\Admin\Resources\RemovalRequestResource\Pages;
use App\Models\AuditLog;
use App\Models\Contributor;
use App\Models\RemovalRequest;
use App\Models\Repository;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RemovalRequestResource extends Resource
{
    protected static ?string $model = RemovalRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldExclamation;

    protected static ?int $navigationSort = 8;

    public static function executeRemoval(RemovalRequest $request): void
    {
        if ($request->request_type === 'contributor_anonymize') {
            Contributor::query()
                ->whereRaw('LOWER(login) = ?', [strtolower($request->target_identifier)])
                ->update([
                    'login' => null,
                    'display_name' => 'Anonymous Contributor',
                    'avatar_url' => null,
                    'company' => null,
                    'is_anonymized' => true,
                ]);
        } elseif ($request->request_type === 'repository_remove') {
            $repo = Repository::withPrivateAndOptedOut()
                ->whereRaw('LOWER(full_name) = ?', [strtolower($request->target_identifier)])
                ->first();
            if ($repo !== null) {
                app(RevokePrivateAccessAction::class)->execute($repo, 'owner_removal_request');
                $repo->forceFill(['is_opted_out' => true])->save();
            }
        }

        $request->forceFill([
            'status' => 'completed',
            'reviewed_by_user_id' => auth()->id(),
            'reviewed_at' => now(),
        ])->save();

        AuditLog::record('removal_request.completed', $request, new: ['target' => $request->target_identifier, 'type' => $request->request_type]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('request_type')->badge(),
                TextColumn::make('target_identifier')->fontFamily('mono')->searchable(),
                TextColumn::make('requester_email'),
                TextColumn::make('status')->badge(),
                TextColumn::make('created_at')->since(),
            ])
            ->recordActions([
                Action::make('approveAndExecute')
                    ->label('Approve & Execute')
                    ->color('danger')
                    ->visible(fn (RemovalRequest $record): bool => $record->status === 'pending')
                    ->action(function (RemovalRequest $record): void {
                        self::executeRemoval($record);
                        Notification::make()->title('Removal executed & logged.')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListRemovalRequests::route('/')];
    }
}

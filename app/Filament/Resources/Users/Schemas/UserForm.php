<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use BezhanSalleh\FilamentShield\Support\Utils;
use Closure;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        $superAdmin = Utils::getSuperAdminName();
        $actorIsSuperAdmin = fn (): bool => Filament::auth()->user()->hasRole($superAdmin);

        return $schema
            ->components([
                Section::make('Akun')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama')
                            ->maxLength(255)
                            ->required(),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->maxLength(255)
                            ->unique()
                            ->required(),
                        TextInput::make('password')
                            ->label('Kata sandi')
                            ->password()
                            ->revealable()
                            ->autocomplete('new-password')
                            ->rule(Password::defaults())
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->saved(fn (?string $state): bool => filled($state))
                            ->helperText(fn (string $operation): ?string => $operation === 'edit' ? 'Kosongkan kalau kata sandi tidak diganti.' : null),
                    ]),
                Section::make('Akses')
                    ->schema([
                        Select::make('roles')
                            ->label('Role')
                            ->relationship(
                                'roles',
                                'name',
                                // Only a super admin may hand out the super admin role.
                                modifyQueryUsing: fn (Builder $query): Builder => $actorIsSuperAdmin() ? $query : $query->where('name', '!=', $superAdmin),
                            )
                            // The option query only hides the role; submitted IDs are checked here.
                            ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail) use ($superAdmin, $actorIsSuperAdmin): void {
                                if (! $actorIsSuperAdmin() && Role::where('name', $superAdmin)->whereIn('id', (array) $value)->exists()) {
                                    $fail('Hanya super admin yang bisa memberi role super_admin.');
                                }
                            })
                            ->multiple()
                            ->preload()
                            // Changing your own roles could raise your own access or lock you out.
                            ->disabled(fn (?User $record): bool => $record?->is(Filament::auth()->user()) ?? false)
                            ->helperText('Akun hanya bisa masuk panel dengan role super_admin atau panel_user. Role akun sendiri tidak bisa diubah.'),
                    ]),
            ])
            ->columns(1);
    }
}

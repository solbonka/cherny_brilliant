<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $pluralModelLabel = 'Пользователи';

    protected static ?string $modelLabel = 'Пользователь';

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'Управление';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Личные данные')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Имя')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('email')
                            ->label('Электронная почта')
                            ->required()
                            ->email()
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Forms\Components\DateTimePicker::make('email_verified_at')
                            ->label('Email подтверждён')
                            ->nullable(),
                    ]),

                Forms\Components\Section::make('Безопасность')
                    ->schema([
                        Forms\Components\TextInput::make('password')
                            ->label('Пароль')
                            ->password()
                            ->dehydrateStateUsing(fn ($state) => $state ? bcrypt($state) : null)
                            ->dehydrated(fn ($state) => filled($state))
                            ->maxLength(255)
                            ->helperText('Оставьте пустым, чтобы не менять пароль')
                            ->revealable(),

                        Forms\Components\Toggle::make('two_factor_confirmed_at')
                            ->label('2FA включена')
                            ->nullable()
                            ->helperText('Включает двухфакторную аутентификацию'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Имя')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('email')
                    ->label('Электронная почта')
                    ->searchable()
                    ->sortable()
                    ->hiddenFrom('md'),

                Tables\Columns\TextColumn::make('email_verified_at')
                    ->label('Email подтверждён')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->hiddenFrom('md'),

                Tables\Columns\IconColumn::make('two_factor_confirmed_at')
                    ->label('2FA')
                    ->boolean()
                    ->trueIcon('heroicon-o-shield-check')
                    ->falseIcon('heroicon-o-shield-exclamation')
                    ->trueColor('success')
                    ->falseColor('gray')
                    ->hiddenFrom('md'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Зарегистрирован')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->hiddenFrom('md'),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('two_factor_confirmed_at')
                    ->label('2FA')
                    ->placeholder('Все')
                    ->trueLabel('С 2FA')
                    ->falseLabel('Без 2FA'),

                Tables\Filters\Filter::make('email_verified')
                    ->label('Email подтверждён')
                    ->query(fn (Builder $query) => $query->whereNotNull('email_verified_at'))
                    ->indicateUsing(function (array $data): array {
                        return $data['email_verified'] ?? false ? ['Email подтверждён' => 'Да'] : [];
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
            'view' => Pages\ViewUser::route('/{record}'),
        ];
    }
}

<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Laravel\Fortify\Features;

class StoreSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static ?string $navigationGroup = 'Управление';

    protected static ?string $navigationLabel = 'Настройки магазина';

    protected static ?string $title = 'Настройки магазина';

    protected static ?int $navigationSort = 20;

    protected static string $view = 'filament.pages.store-settings';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'addresses_enabled' => SiteSetting::bool('customer_addresses_enabled', false),
            'registration_enabled' => SiteSetting::bool('customer_registration_enabled', Features::enabled(Features::registration())),
            'homepage_posts_enabled' => SiteSetting::bool('homepage_posts_enabled', true),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Личный кабинет')
                    ->description('Управляет адресной книгой покупателей и выбором сохранённого адреса при оформлении заказа.')
                    ->schema([
                        Toggle::make('addresses_enabled')
                            ->label('Разрешить сохранение адресов доставки')
                            ->helperText('Выключено по умолчанию. При выключении адреса скрываются в кабинете и при оформлении заказа; уже сохранённые данные не удаляются.'),
                        Toggle::make('registration_enabled')
                            ->label('Разрешить регистрацию покупателей')
                            ->helperText('При выключении новые аккаунты создать нельзя, но существующие покупатели смогут войти.'),
                        Toggle::make('homepage_posts_enabled')
                            ->label('Показывать новости и акции на главной')
                            ->helperText('Сами публикации останутся доступны в разделе новостей и акций.'),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();
        SiteSetting::set('customer_addresses_enabled', (bool) ($data['addresses_enabled'] ?? false));
        SiteSetting::set('customer_registration_enabled', (bool) ($data['registration_enabled'] ?? false));
        SiteSetting::set('homepage_posts_enabled', (bool) ($data['homepage_posts_enabled'] ?? false));

        Notification::make()
            ->title('Настройки сохранены')
            ->success()
            ->send();
    }
}

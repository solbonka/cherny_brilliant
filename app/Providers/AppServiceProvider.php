<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        config()->set('livewire.temporary_file_upload.rules', ['required', 'file', 'max:204800']);
        config()->set('livewire.temporary_file_upload.max_upload_time', 30);
        config()->set('livewire.temporary_file_upload.preview_mimes', array_unique([
            ...config('livewire.temporary_file_upload.preview_mimes', []),
            'webm',
            'ogg',
        ]));
    }
}

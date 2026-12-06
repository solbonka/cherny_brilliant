<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SitePostResource\Pages;
use App\Models\SitePost;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class SitePostResource extends Resource
{
    protected static ?string $model = SitePost::class;

    protected static ?string $navigationIcon = 'heroicon-o-megaphone';

    protected static ?string $navigationGroup = 'Управление';

    protected static ?string $modelLabel = 'Публикация';

    protected static ?string $pluralModelLabel = 'Новости и акции';

    protected static ?int $navigationSort = 10;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Публикация')
                ->schema([
                    Forms\Components\Select::make('type')
                        ->label('Тип')
                        ->options([
                            SitePost::TYPE_NEWS => 'Новость',
                            SitePost::TYPE_PROMOTION => 'Акция',
                        ])
                        ->default(SitePost::TYPE_NEWS)
                        ->required()
                        ->live(),
                    Forms\Components\TextInput::make('title')
                        ->label('Заголовок')
                        ->required()
                        ->live(onBlur: true)
                        ->maxLength(255)
                        ->columnSpanFull(),
                    Forms\Components\Textarea::make('excerpt')
                        ->label('Краткий текст')
                        ->helperText('Показывается в списке и на главной странице.')
                        ->required()
                        ->live(onBlur: true)
                        ->maxLength(500)
                        ->rows(3)
                        ->columnSpanFull(),
                    Forms\Components\RichEditor::make('body')
                        ->label('Полный текст')
                        ->live(debounce: 750)
                        ->toolbarButtons(['bold', 'italic', 'underline', 'bulletList', 'orderedList', 'link', 'undo', 'redo'])
                        ->columnSpanFull(),
                    Forms\Components\FileUpload::make('image')
                        ->label('Изображение')
                        ->disk('public')
                        ->directory('site-posts')
                        ->image()
                        ->imageResizeMode('contain')
                        ->imageResizeTargetWidth(1600)
                        ->imageResizeTargetHeight(1200)
                        ->maxSize(10240)
                        ->helperText('Необязательно. Изображение будет уменьшено перед загрузкой.'),
                    Forms\Components\TextInput::make('video_url')
                        ->label('Ссылка на видео')
                        ->url()
                        ->live(onBlur: true)
                        ->maxLength(2048)
                        ->helperText('YouTube или Vimeo. Для файла используйте загрузку ниже.'),
                    Forms\Components\FileUpload::make('video')
                        ->label('Загрузить видео')
                        ->disk('public')
                        ->directory('site-posts/videos')
                        ->acceptedFileTypes(['video/mp4', 'video/webm', 'video/ogg'])
                        ->maxSize(204800)
                        ->helperText('MP4, WebM или OGG, до 200 МБ. Большие файлы могут потребовать увеличения лимита загрузки на сервере.'),
                    Forms\Components\Toggle::make('is_published')
                        ->label('Опубликовано')
                        ->default(false),
                    Forms\Components\DateTimePicker::make('published_at')
                        ->label('Дата публикации')
                        ->live()
                        ->seconds(false)
                        ->helperText('Оставьте пустым для публикации сразу после включения.'),
                    Forms\Components\DateTimePicker::make('starts_at')
                        ->label('Акция действует с')
                        ->live()
                        ->seconds(false)
                        ->visible(fn (Forms\Get $get): bool => $get('type') === SitePost::TYPE_PROMOTION),
                    Forms\Components\DateTimePicker::make('ends_at')
                        ->label('Акция действует до')
                        ->live()
                        ->seconds(false)
                        ->visible(fn (Forms\Get $get): bool => $get('type') === SitePost::TYPE_PROMOTION),
                    Forms\Components\ViewField::make('public_preview')
                        ->label('Предпросмотр на сайте')
                        ->view('filament.forms.components.site-post-preview')
                        ->viewData(fn (Forms\Get $get): array => [
                            'preview' => self::makePreviewData($get),
                        ])
                        ->dehydrated(false)
                        ->columnSpanFull(),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->orderByDesc('created_at'))
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Заголовок')
                    ->searchable()
                    ->wrap(),
                Tables\Columns\TextColumn::make('type')
                    ->label('Тип')
                    ->formatStateUsing(fn (string $state): string => $state === SitePost::TYPE_PROMOTION ? 'Акция' : 'Новость')
                    ->badge()
                    ->color(fn (string $state): string => $state === SitePost::TYPE_PROMOTION ? 'warning' : 'info'),
                Tables\Columns\ToggleColumn::make('is_published')
                    ->label('Опубликовано'),
                Tables\Columns\TextColumn::make('published_at')
                    ->label('Дата публикации')
                    ->dateTime('d.m.Y H:i')
                    ->placeholder('Сразу'),
                Tables\Columns\TextColumn::make('ends_at')
                    ->label('Акция до')
                    ->dateTime('d.m.Y H:i')
                    ->placeholder('Без срока')
                    ->toggleable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSitePosts::route('/'),
            'create' => Pages\CreateSitePost::route('/create'),
            'edit' => Pages\EditSitePost::route('/{record}/edit'),
        ];
    }

    private static function makePreviewData(Forms\Get $get): array
    {
        $post = new SitePost(['video_url' => $get('video_url')]);
        $videoFileUrl = self::uploadedFileUrl($get('video')) ?: $post->video_file_url;

        return [
            'type' => $get('type') ?: SitePost::TYPE_NEWS,
            'title' => $get('title') ?: 'Заголовок публикации',
            'excerpt' => $get('excerpt') ?: 'Краткий текст публикации появится здесь.',
            'body' => $get('body'),
            'published_at' => $get('published_at'),
            'ends_at' => $get('ends_at'),
            'image_url' => self::uploadedFileUrl($get('image')),
            'video_embed_url' => $videoFileUrl ? null : $post->video_embed_url,
            'video_file_url' => $videoFileUrl,
        ];
    }

    private static function uploadedFileUrl(mixed $file): ?string
    {
        if ($file instanceof TemporaryUploadedFile) {
            return $file->temporaryUrl();
        }

        return is_string($file) && $file !== '' ? Storage::disk('public')->url($file) : null;
    }
}

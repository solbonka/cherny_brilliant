<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SitePostResource\Pages;
use App\Models\SitePost;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class SitePostResource extends Resource
{
    protected static ?string $model = SitePost::class;

    protected static ?string $navigationIcon = 'heroicon-o-megaphone';

    protected static ?string $navigationGroup = 'Управление';

    protected static ?string $modelLabel = 'Публикация';

    protected static ?string $pluralModelLabel = 'Новости и акции';

    protected static ?string $navigationLabel = 'Новости и акции';

    protected static ?string $breadcrumb = 'Новости и акции';

    protected static ?int $navigationSort = 10;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Содержание')
                ->description('Текст и материалы, которые увидят посетители сайта.')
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
                ])
                ->columns(2),
            Forms\Components\Section::make('Фото и видео')
                ->description('Изображение используется в карточке и на странице публикации. Видео можно добавить ссылкой или файлом.')
                ->schema([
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
                ])
                ->columns(2),
            Forms\Components\Section::make('Публикация')
                ->description('Задайте дату выхода и период действия акции. Черновики не видны на сайте.')
                ->schema([
                    Forms\Components\Toggle::make('is_published')
                        ->label('Опубликовано')
                        ->helperText('Включите, чтобы публикация могла появиться на сайте.')
                        ->default(false)
                        ->inline(false),
                    Forms\Components\DateTimePicker::make('published_at')
                        ->label('Дата публикации')
                        ->live()
                        ->seconds(false)
                        ->native(false)
                        ->helperText('Будущая дата запланирует публикацию. Оставьте пустым, чтобы показать её сразу.'),
                    Forms\Components\DateTimePicker::make('starts_at')
                        ->label('Акция действует с')
                        ->live()
                        ->seconds(false)
                        ->native(false)
                        ->visible(fn (Forms\Get $get): bool => $get('type') === SitePost::TYPE_PROMOTION),
                    Forms\Components\DateTimePicker::make('ends_at')
                        ->label('Акция действует до')
                        ->live()
                        ->seconds(false)
                        ->native(false)
                        ->visible(fn (Forms\Get $get): bool => $get('type') === SitePost::TYPE_PROMOTION),
                ])
                ->columns(2),
            Forms\Components\Section::make('Предпросмотр')
                ->description('Так публикация будет выглядеть в карточке и на отдельной странице сайта.')
                ->schema([
                    Forms\Components\ViewField::make('public_preview')
                        ->hiddenLabel()
                        ->view('filament.forms.components.site-post-preview')
                        ->viewData(fn (Forms\Get $get): array => [
                            'preview' => self::makePreviewData($get),
                        ])
                        ->dehydrated(false)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\ImageColumn::make('image')
                    ->label('Фото')
                    ->disk('public')
                    ->visibility('public')
                    ->height(48)
                    ->width(64)
                    ->checkFileExistence(false),
                Tables\Columns\TextColumn::make('title')
                    ->label('Заголовок')
                    ->searchable()
                    ->description(fn (SitePost $record): ?string => $record->excerpt)
                    ->wrap(),
                Tables\Columns\TextColumn::make('type')
                    ->label('Тип')
                    ->formatStateUsing(fn (string $state): string => $state === SitePost::TYPE_PROMOTION ? 'Акция' : 'Новость')
                    ->badge()
                    ->color(fn (string $state): string => $state === SitePost::TYPE_PROMOTION ? 'warning' : 'info'),
                Tables\Columns\ToggleColumn::make('is_published')
                    ->label('Включена'),
                Tables\Columns\TextColumn::make('publication_status')
                    ->label('На сайте')
                    ->state(fn (SitePost $record): string => self::publicationStatus($record))
                    ->badge()
                    ->color(fn (SitePost $record): string => self::publicationStatusColor($record)),
                Tables\Columns\TextColumn::make('published_at')
                    ->label('Дата публикации')
                    ->dateTime('d.m.Y H:i')
                    ->placeholder('Сразу')
                    ->sortable(),
                Tables\Columns\TextColumn::make('starts_at')
                    ->label('Акция с')
                    ->dateTime('d.m.Y H:i')
                    ->placeholder('Сразу')
                    ->visible(fn (?SitePost $record): bool => $record?->type === SitePost::TYPE_PROMOTION)
                    ->toggleable(),
                Tables\Columns\TextColumn::make('ends_at')
                    ->label('Акция до')
                    ->dateTime('d.m.Y H:i')
                    ->placeholder('Без срока')
                    ->visible(fn (?SitePost $record): bool => $record?->type === SitePost::TYPE_PROMOTION)
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label('Тип публикации')
                    ->options([
                        SitePost::TYPE_NEWS => 'Новости',
                        SitePost::TYPE_PROMOTION => 'Акции',
                    ]),
                Tables\Filters\TernaryFilter::make('is_published')
                    ->label('Публикация')
                    ->placeholder('Все')
                    ->trueLabel('Включена')
                    ->falseLabel('Черновик'),
            ])
            ->actions([
                Tables\Actions\Action::make('preview')
                    ->label('Открыть на сайте')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (SitePost $record): string => route('news.show', $record))
                    ->openUrlInNewTab()
                    ->visible(fn (SitePost $record): bool => self::publicationStatus($record) === 'Опубликована'),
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

    private static function publicationStatus(SitePost $post): string
    {
        if (! $post->is_published) {
            return 'Черновик';
        }

        if (($post->published_at && $post->published_at->isFuture())
            || ($post->type === SitePost::TYPE_PROMOTION && $post->starts_at && $post->starts_at->isFuture())) {
            return 'Запланирована';
        }

        if ($post->type === SitePost::TYPE_PROMOTION && $post->ends_at && $post->ends_at->isPast()) {
            return 'Завершена';
        }

        return 'Опубликована';
    }

    private static function publicationStatusColor(SitePost $post): string
    {
        return match (self::publicationStatus($post)) {
            'Опубликована' => 'success',
            'Запланирована' => 'info',
            'Завершена' => 'gray',
            default => 'warning',
        };
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SitePost extends Model
{
    public const TYPE_NEWS = 'news';

    public const TYPE_PROMOTION = 'promotion';

    protected $fillable = [
        'type',
        'title',
        'excerpt',
        'body',
        'image',
        'video_url',
        'video',
        'is_published',
        'published_at',
        'starts_at',
        'ends_at',
    ];

    protected $appends = ['image_url', 'video_embed_url', 'video_file_url'];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function scopeVisibleOnSite(Builder $query): Builder
    {
        return $query
            ->where('is_published', true)
            ->where(fn (Builder $query) => $query->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->where(function (Builder $query): void {
                $query->where('type', '!=', self::TYPE_PROMOTION)
                    ->orWhere(function (Builder $query): void {
                        $query->where(fn (Builder $query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
                            ->where(fn (Builder $query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', now()));
                    });
            });
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? asset('storage/'.$this->image) : null;
    }

    public function getVideoEmbedUrlAttribute(): ?string
    {
        if ($this->video || ! $this->video_url) {
            return null;
        }

        $host = strtolower(parse_url($this->video_url, PHP_URL_HOST) ?: '');
        $path = trim(parse_url($this->video_url, PHP_URL_PATH) ?: '', '/');

        if (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be'], true)) {
            parse_str(parse_url($this->video_url, PHP_URL_QUERY) ?: '', $query);
            $videoId = $host === 'youtu.be'
                ? explode('/', $path)[0]
                : ($query['v'] ?? (preg_match('~^(?:embed|shorts|live)/([^/]+)~', $path, $matches) ? $matches[1] : null));

            return is_string($videoId) && preg_match('/^[a-zA-Z0-9_-]{11}$/', $videoId)
                ? 'https://www.youtube-nocookie.com/embed/'.$videoId
                : null;
        }

        if (in_array($host, ['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'], true)
            && preg_match('~(?:video/)?([0-9]+)$~', $path, $matches)) {
            return 'https://player.vimeo.com/video/'.$matches[1];
        }

        return null;
    }

    public function getVideoFileUrlAttribute(): ?string
    {
        if ($this->video) {
            return asset('storage/'.$this->video);
        }

        if (! $this->video_url || ! filter_var($this->video_url, FILTER_VALIDATE_URL)) {
            return null;
        }

        $path = strtolower(parse_url($this->video_url, PHP_URL_PATH) ?: '');

        return preg_match('/\.(mp4|webm|ogg)$/', $path) ? $this->video_url : null;
    }
}

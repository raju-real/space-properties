<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class PropertyMedia extends Model
{
    use \App\Models\Concerns\CachesQueries, \App\Models\Concerns\HasUniqueId;
    protected $table = 'property_media';

    protected $fillable = ['property_id', 'type', 'disk', 'path', 'url', 'original_name', 'mime', 'size', 'caption', 'sort', 'uploaded_by'];

    protected static function booted(): void
    {
        static::deleted(function (PropertyMedia $m) {
            if ($m->path) {
                Storage::disk($m->disk)->delete($m->path);
            }
        });
    }

    public function property() { return $this->belongsTo(Property::class)->withTrashed(); }

    public function url(): string
    {
        if ($this->url) return $this->url;
        if ($this->disk === 'uploads') return asset('uploads/' . $this->path);

        return route('admin.media.download', $this->id);
    }

    public function isImageFile(): bool
    {
        return str_starts_with((string) $this->mime, 'image/');
    }

    public function youtubeId(): ?string
    {
        return $this->url && preg_match('~(?:youtu\.be/|youtube\.com/(?:.*[?&]v=|embed/|shorts/|live/))([\w-]{11})~', $this->url, $m) ? $m[1] : null;
    }

    /** file (uploaded), youtube, facebook or link (any other web address) */
    public function videoKind(): string
    {
        if (! $this->url) return 'file';
        if ($this->youtubeId()) return 'youtube';
        if (preg_match('~^https?://(www\.|m\.|web\.)?(facebook\.com|fb\.watch)/~i', $this->url)) return 'facebook';

        return 'link';
    }

    /** Embeddable player URL for YouTube and Facebook links (null for uploaded files and other links) */
    public function embedUrl(): ?string
    {
        return match ($this->videoKind()) {
            'youtube' => 'https://www.youtube-nocookie.com/embed/' . $this->youtubeId() . '?rel=0',
            'facebook' => 'https://www.facebook.com/plugins/video.php?show_text=false&href=' . rawurlencode($this->url),
            default => null,
        };
    }

    /** Still image for a video (YouTube only; others show an icon) */
    public function posterUrl(): ?string
    {
        return $this->youtubeId() ? 'https://i.ytimg.com/vi/' . $this->youtubeId() . '/hqdefault.jpg' : null;
    }
}

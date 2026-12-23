<?php

namespace App\Models;

use App\Enums\EventStatus;
use App\Services\VideoEmbedService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'venue',
        'event_date',
        'poster',
        'edition',
        'slug',
        'tagline',
        'logo',
        'banner',
        'hero_video',
        'hero_video_url',
        'memory_video_urls',
        'memory_videos',
        'status',
        'sales_open_at',
        'sales_close_at',
        'bank_name',
        'bank_account_number',
        'bank_account_holder',
        'qris_image',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'datetime',
            'sales_open_at' => 'datetime',
            'sales_close_at' => 'datetime',
            'edition' => 'integer',
            'memory_video_urls' => 'array',
            'memory_videos' => 'array',
            'status' => EventStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Event $event) {
            if (empty($event->edition)) {
                $event->edition = (static::max('edition') ?? 0) + 1;
            }
            if (empty($event->slug)) {
                $event->slug = 'vol-'.$event->edition;
            }
            if (empty($event->status)) {
                $event->status = EventStatus::Draft;
            }
        });
    }

    public function bands(): HasMany
    {
        return $this->hasMany(Band::class)->orderBy('sort_order');
    }

    public function headliners(): HasMany
    {
        return $this->hasMany(Band::class)->where('is_headliner', true)->orderBy('sort_order');
    }

    public function regularBands(): HasMany
    {
        return $this->hasMany(Band::class)->where('is_headliner', false)->orderBy('sort_order');
    }

    public function ticketTypes(): HasMany
    {
        return $this->hasMany(TicketType::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Check if ticket sales are currently open for this event.
     */
    public function isSalesOpen(): bool
    {
        if ($this->status !== EventStatus::OnSale) {
            return false;
        }

        $now = now();

        if ($this->sales_open_at && $now->lt($this->sales_open_at)) {
            return false;
        }

        if ($this->sales_close_at && $now->gt($this->sales_close_at)) {
            return false;
        }

        if ($this->event_date && $now->gt($this->event_date)) {
            return false;
        }

        return true;
    }

    /**
     * Scope query to find active event with priority: on_sale > upcoming > finished.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->orderByRaw("
            CASE 
                WHEN status = 'on_sale' THEN 1
                WHEN status = 'upcoming' THEN 2
                WHEN status = 'finished' THEN 3
                ELSE 4
            END ASC
        ")->orderByRaw("
            CASE 
                WHEN status = 'finished' THEN UNIX_TIMESTAMP(event_date) * -1
                ELSE UNIX_TIMESTAMP(event_date)
            END ASC
        ");
    }

    /**
     * Return custom event logo or fall back to official transparent logo.
     */
    public function logoUrl(): string
    {
        if ($this->logo && Storage::disk('public')->exists($this->logo)) {
            return asset('storage/'.$this->logo);
        }

        return asset('images/brand/harfest-logo.png');
    }

    /**
     * Return custom banner image if uploaded.
     */
    public function bannerUrl(): ?string
    {
        if ($this->banner && Storage::disk('public')->exists($this->banner)) {
            return asset('storage/'.$this->banner);
        }

        return null;
    }

    /**
     * Return the hero background video: an uploaded file wins over a YouTube or MP4 link.
     * Instagram links cannot autoplay as a background, so they are ignored here.
     *
     * @return array{type: 'youtube'|'file', id: ?string, url: string, embed_url: string, thumbnail_url: ?string}|null
     */
    public function heroVideo(): ?array
    {
        if ($this->hero_video && Storage::disk('public')->exists($this->hero_video)) {
            $fileUrl = asset('storage/'.$this->hero_video);

            return [
                'type' => 'file',
                'id' => null,
                'url' => $fileUrl,
                'embed_url' => $fileUrl,
                'thumbnail_url' => null,
            ];
        }

        $video = app(VideoEmbedService::class)->resolve($this->hero_video_url);

        return $video && $video['type'] !== 'instagram' ? $video : null;
    }

    /**
     * Return the embeddable concert memory videos of this event: uploaded files first, then links.
     *
     * @return list<array{type: 'youtube'|'instagram'|'file', id: ?string, url: string, embed_url: string, thumbnail_url: ?string}>
     */
    public function memoryVideos(): array
    {
        $videoEmbedService = app(VideoEmbedService::class);

        $uploadedVideos = collect($this->memory_videos ?? [])
            ->filter(fn (?string $path) => $path && Storage::disk('public')->exists($path))
            ->map(fn (string $path) => [
                'type' => 'file',
                'id' => null,
                'url' => asset('storage/'.$path),
                'embed_url' => asset('storage/'.$path),
                'thumbnail_url' => null,
            ]);

        $linkedVideos = collect($this->memory_video_urls ?? [])
            ->map(fn (?string $url) => $videoEmbedService->resolve($url))
            ->filter();

        return $uploadedVideos->concat($linkedVideos)->values()->all();
    }

    /**
     * Return configured bank name or fall back to global config.
     */
    public function paymentBankName(): string
    {
        return filled($this->bank_name)
            ? $this->bank_name
            : (string) config('harfest.bank.name', 'BCA');
    }

    /**
     * Return configured bank account number or fall back to global config.
     */
    public function paymentAccountNumber(): string
    {
        return filled($this->bank_account_number)
            ? $this->bank_account_number
            : (string) config('harfest.bank.account_number', '1234567890');
    }

    /**
     * Return configured bank account holder or fall back to global config.
     */
    public function paymentAccountHolder(): string
    {
        return filled($this->bank_account_holder)
            ? $this->bank_account_holder
            : (string) config('harfest.bank.account_holder', 'Panitia Harfest');
    }

    /**
     * Return uploaded QRIS image URL or fall back to configured static image if it exists.
     */
    public function qrisImageUrl(): ?string
    {
        if ($this->qris_image && Storage::disk('public')->exists($this->qris_image)) {
            return asset('storage/'.$this->qris_image);
        }

        $fallbackPath = config('harfest.qris_image');
        if ($fallbackPath && file_exists(public_path($fallbackPath))) {
            return asset($fallbackPath);
        }

        return null;
    }
}

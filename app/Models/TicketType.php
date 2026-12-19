<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TicketType extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'name',
        'description',
        'price',
        'quota',
        'people_per_ticket',
        'requires_student_id',
        'is_active',
        'sales_start_at',
        'sales_end_at',
        'opens_after_ticket_type_id',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'quota' => 'integer',
            'people_per_ticket' => 'integer',
            'requires_student_id' => 'boolean',
            'is_active' => 'boolean',
            'sales_start_at' => 'datetime',
            'sales_end_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * The ticket type (e.g. Early Bird) that must close before this one opens.
     */
    public function opensAfter(): BelongsTo
    {
        return $this->belongsTo(TicketType::class, 'opens_after_ticket_type_id');
    }

    /**
     * Whether this ticket type's own sales window has passed its end date.
     */
    public function hasSalesEnded(): bool
    {
        return $this->sales_end_at !== null && now()->gt($this->sales_end_at);
    }

    /**
     * Whether this ticket type can no longer be bought: inactive, past its end date, or sold out.
     */
    public function isClosed(): bool
    {
        return ! $this->is_active || $this->hasSalesEnded() || $this->remaining_quota <= 0;
    }

    /**
     * Why this ticket type cannot be bought right now, or null when it is on sale.
     *
     * Does not check the event's own sales window; use Event::isSalesOpen() for that.
     *
     * @return 'inactive'|'not_started'|'waiting_previous'|'ended'|'sold_out'|null
     */
    public function saleBlockReason(): ?string
    {
        if (! $this->is_active) {
            return 'inactive';
        }

        if ($this->hasSalesEnded()) {
            return 'ended';
        }

        if ($this->sales_start_at !== null && now()->lt($this->sales_start_at)) {
            return 'not_started';
        }

        if ($this->opensAfter !== null && ! $this->opensAfter->isClosed()) {
            return 'waiting_previous';
        }

        if ($this->remaining_quota <= 0) {
            return 'sold_out';
        }

        return null;
    }

    /**
     * Short button label for a ticket type that is not (or no longer) on sale.
     */
    public function saleBlockLabel(): ?string
    {
        return match ($this->saleBlockReason()) {
            'inactive', 'ended' => 'Penjualan Berakhir',
            'not_started' => 'Dibuka '.format_wib($this->sales_start_at, 'd M Y, H:i'),
            'waiting_previous' => 'Dibuka Setelah '.$this->opensAfter->name.' Habis',
            'sold_out' => 'Tiket Sold Out',
            default => null,
        };
    }

    /**
     * Human readable (Indonesian) message for saleBlockReason().
     */
    public function saleBlockMessage(): ?string
    {
        return match ($this->saleBlockReason()) {
            'inactive' => 'Kategori tiket ini sedang tidak aktif.',
            'ended' => 'Masa penjualan kategori tiket ini sudah berakhir.',
            'not_started' => 'Kategori tiket ini baru dijual mulai '.format_wib($this->sales_start_at).'.',
            'waiting_previous' => 'Kategori tiket ini baru dijual setelah tiket '.$this->opensAfter->name.' habis atau ditutup.',
            'sold_out' => 'Maaf, kuota tiket kategori ini sudah habis (Sold Out).',
            default => null,
        };
    }

    /**
     * Scope to preload quota stats in a single query per collection.
     *
     * Adds two aggregated columns to each TicketType instance:
     *  - committed_qty : sum of quantity for pending + waiting + paid orders
     *  - sold_qty      : sum of quantity for paid orders only
     *
     * Usage:
     *   TicketType::withQuotaStats()->get()
     *   $event->ticketTypes()->withQuotaStats()->get()
     *
     * After loading, access stats via:
     *   $type->remaining_quota  (uses committed_qty if preloaded)
     *   $type->committed_qty
     *   $type->sold_qty
     */
    public function scopeWithQuotaStats(Builder $query): Builder
    {
        $countingStatuses = OrderStatus::countingStatuses();

        return $query
            ->withSum(
                ['orders as committed_qty' => fn (Builder $q) => $q->whereIn('status', $countingStatuses)],
                'quantity'
            )
            ->withSum(
                ['orders as sold_qty' => fn (Builder $q) => $q->where('status', OrderStatus::Paid)],
                'quantity'
            );
    }

    /**
     * Calculate remaining quota.
     *
     * When withQuotaStats() scope was applied, uses the preloaded `committed_qty`
     * attribute to avoid an extra query. Falls back to a live DB query otherwise.
     */
    public function getRemainingQuotaAttribute(): int
    {
        $used = isset($this->attributes['committed_qty'])
            ? (int) $this->attributes['committed_qty']
            : (int) $this->orders()
                ->whereIn('status', OrderStatus::countingStatuses())
                ->sum('quantity');

        return max(0, $this->quota - $used);
    }

    /**
     * @deprecated Use $type->committed_qty (after withQuotaStats()) or remaining_quota directly.
     */
    public function remainingQuota(): int
    {
        return $this->remaining_quota;
    }

    /**
     * Quota committed by pending + waiting + paid orders.
     * Prefer withQuotaStats() scope to avoid N+1.
     */
    public function committedQuota(): int
    {
        return isset($this->attributes['committed_qty'])
            ? (int) $this->attributes['committed_qty']
            : (int) $this->orders()
                ->whereIn('status', OrderStatus::countingStatuses())
                ->sum('quantity');
    }

    /**
     * Quota sold (paid orders only).
     * Prefer withQuotaStats() scope to avoid N+1.
     */
    public function soldQuota(): int
    {
        return isset($this->attributes['sold_qty'])
            ? (int) $this->attributes['sold_qty']
            : (int) $this->orders()
                ->where('status', OrderStatus::Paid)
                ->sum('quantity');
    }
}

<?php

use App\Models\Event;
use App\Services\EventService;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

if (! function_exists('format_wib')) {
    /**
     * Format a date into Indonesian locale with WIB suffix.
     * Default format: 'd F Y, H:i' -> e.g. "28 November 2026, 14:00 WIB"
     */
    function format_wib(mixed $date, string $format = 'd F Y, H:i'): string
    {
        if (blank($date)) {
            return '-';
        }

        if (! $date instanceof CarbonInterface) {
            $date = Carbon::parse($date);
        }

        return $date->locale('id')->translatedFormat($format).' WIB';
    }
}

if (! function_exists('harfest_year')) {
    /**
     * Year of the given event, or of the active event, taken from the date set in the admin panel.
     * The active event's year is kept on the request because layouts ask for it several times per page.
     */
    function harfest_year(?Event $event = null): int
    {
        if ($event?->event_date) {
            return $event->event_date->year;
        }

        $attributes = request()->attributes;

        if (! $attributes->has('harfest_year')) {
            $attributes->set('harfest_year', app(EventService::class)->active()?->event_date?->year ?? now()->year);
        }

        return $attributes->get('harfest_year');
    }
}

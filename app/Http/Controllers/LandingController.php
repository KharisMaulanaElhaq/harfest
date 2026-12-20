<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Services\EventService;
use Illuminate\View\View;

class LandingController extends Controller
{
    /**
     * Display the Harfest landing page with active event.
     */
    public function index(EventService $eventService): View
    {
        $event = $eventService->active();

        if ($event) {
            $event->load([
                'bands' => fn ($query) => $query->orderBy('sort_order'),
                'ticketTypes' => fn ($query) => $query->with('opensAfter')->where('is_active', true)->orderBy('price'),
            ]);
        }

        $bands = $event ? $event->bands : collect();
        $headliners = $event ? $event->headliners : collect();
        $regularBands = $event ? $event->regularBands : collect();
        $ticketTypes = $event ? $event->ticketTypes : collect();

        $heroVideo = $event?->heroVideo();
        $memoryVideos = $this->memoryVideos();

        return view('landing.index', compact('event', 'bands', 'headliners', 'regularBands', 'ticketTypes', 'heroVideo', 'memoryVideos'));
    }

    /**
     * Collect concert memory videos from every published edition, newest edition first.
     *
     * @return list<array{type: string, id: ?string, url: string, embed_url: string, thumbnail_url: ?string, event_name: string}>
     */
    protected function memoryVideos(): array
    {
        return Event::query()
            ->where('status', '!=', EventStatus::Draft)
            ->where(fn ($query) => $query->whereNotNull('memory_videos')->orWhereNotNull('memory_video_urls'))
            ->orderByDesc('edition')
            ->get()
            ->flatMap(fn (Event $memoryEvent) => collect($memoryEvent->memoryVideos())
                ->map(fn (array $video) => [...$video, 'event_name' => $memoryEvent->name]))
            ->values()
            ->all();
    }
}

<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\User;
use App\Services\VideoEmbedService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EventVideoTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Event $event;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => UserRole::Admin,
            'phone' => '08111222333',
        ]);

        $this->event = Event::create([
            'name' => 'Harfest 2026',
            'description' => 'Festival Musik Tahunan',
            'venue' => 'Lapangan Utama',
            'event_date' => now()->addDays(30),
            'status' => EventStatus::OnSale,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function eventPayload(array $overrides = []): array
    {
        return [
            'name' => $this->event->name,
            'description' => $this->event->description,
            'venue' => $this->event->venue,
            'event_date' => $this->event->event_date->format('Y-m-d H:i'),
            'status' => $this->event->status->value,
            ...$overrides,
        ];
    }

    public function test_video_embed_service_recognises_supported_links(): void
    {
        $videoEmbedService = app(VideoEmbedService::class);

        $instagram = $videoEmbedService->resolve('https://www.instagram.com/reel/Db23iNcPqhl/?fqnt=am04YmkzaHdtbzFp');
        $this->assertSame('instagram', $instagram['type']);
        $this->assertSame('https://www.instagram.com/reel/Db23iNcPqhl/embed', $instagram['embed_url']);

        $this->assertSame('dQw4w9WgXcQ', $videoEmbedService->resolve('https://youtu.be/dQw4w9WgXcQ?si=abc')['id']);
        $this->assertSame('dQw4w9WgXcQ', $videoEmbedService->resolve('https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=10s')['id']);
        $this->assertSame('dQw4w9WgXcQ', $videoEmbedService->resolve('https://youtube.com/shorts/dQw4w9WgXcQ')['id']);
        $this->assertSame('file', $videoEmbedService->resolve('https://cdn.example.com/aftermovie.webm')['type']);
        $this->assertNull($videoEmbedService->resolve('https://cdn.example.com/aftermovie.mp4'));

        $this->assertNull($videoEmbedService->resolve('https://example.com/halaman-biasa'));
        $this->assertNull($videoEmbedService->resolve('javascript:alert(1)'));
        $this->assertNull($videoEmbedService->resolve(null));
    }

    public function test_admin_can_save_memory_links_one_per_line_and_landing_shows_them(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.events.update', $this->event), $this->eventPayload([
                'hero_video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'memory_video_urls' => "https://www.instagram.com/reel/Db23iNcPqhl/?fqnt=am04YmkzaHdtbzFp\r\n\r\nhttps://youtu.be/aBcDeFgHiJk\n",
            ]))
            ->assertRedirect(route('admin.events.index'))
            ->assertSessionHasNoErrors();

        $this->event->refresh();

        $this->assertSame([
            'https://www.instagram.com/reel/Db23iNcPqhl/?fqnt=am04YmkzaHdtbzFp',
            'https://youtu.be/aBcDeFgHiJk',
        ], $this->event->memory_video_urls);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('KENANGAN HARFEST')
            ->assertSee('https://www.instagram.com/reel/Db23iNcPqhl/embed', false)
            ->assertSee('youtube-nocookie.com/embed/aBcDeFgHiJk?rel=0', false)
            ->assertSee('youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1&mute=1&loop=1&playlist=dQw4w9WgXcQ', false);
    }

    public function test_unsupported_links_are_rejected(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.events.update', $this->event), $this->eventPayload([
                'hero_video_url' => 'https://www.instagram.com/reel/Db23iNcPqhl/',
                'memory_video_urls' => 'https://example.com/bukan-video',
            ]))
            ->assertSessionHasErrors(['hero_video_url', 'memory_video_urls.0']);

        $this->assertNull($this->event->fresh()->memory_video_urls);
    }

    public function test_admin_can_upload_and_remove_hero_video_file(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)
            ->put(route('admin.events.update', $this->event), $this->eventPayload([
                'hero_video' => UploadedFile::fake()->create('hero.webm', 2048, 'video/webm'),
            ]))
            ->assertSessionHasNoErrors();

        $heroVideoPath = $this->event->fresh()->hero_video;
        Storage::disk('public')->assertExists($heroVideoPath);

        $this->get(route('home'))->assertSee('storage/'.$heroVideoPath, false);

        $this->actingAs($this->admin)
            ->delete(route('admin.events.videos.destroy', $this->event), ['video_path' => $heroVideoPath])
            ->assertRedirect(route('admin.events.edit', $this->event));

        $this->assertNull($this->event->fresh()->hero_video);
        Storage::disk('public')->assertMissing($heroVideoPath);
    }

    public function test_landing_hides_memory_section_without_videos_and_skips_draft_events(): void
    {
        Event::create([
            'name' => 'Harfest Draft',
            'description' => 'Belum rilis',
            'venue' => 'Lapangan Utama',
            'event_date' => now()->addYear(),
            'status' => EventStatus::Draft,
            'memory_video_urls' => ['https://www.instagram.com/reel/DraftReel123/'],
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('KENANGAN HARFEST')
            ->assertDontSee('DraftReel123');
    }

    public function test_admin_can_upload_and_delete_memory_video_files_shown_without_frame(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)
            ->put(route('admin.events.update', $this->event), $this->eventPayload([
                'memory_video_files' => [
                    UploadedFile::fake()->create('aftermovie.webm', 4096, 'video/webm'),
                    UploadedFile::fake()->create('momen-seru.webm', 2048, 'video/webm'),
                ],
            ]))
            ->assertSessionHasNoErrors();

        [$firstPath, $secondPath] = $this->event->fresh()->memory_videos;
        Storage::disk('public')->assertExists([$firstPath, $secondPath]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('KENANGAN HARFEST')
            ->assertSee('AFTERMOVIE SERU')
            ->assertSee('<video src="'.asset('storage/'.$firstPath).'" controls', false);

        $this->actingAs($this->admin)
            ->get(route('admin.events.edit', $this->event))
            ->assertOk()
            ->assertSee('form="delete-event-video" name="video_path" value="'.$firstPath.'"', false)
            ->assertSee('id="delete-event-video"', false);

        $this->actingAs($this->admin)
            ->delete(route('admin.events.videos.destroy', $this->event), ['video_path' => $firstPath])
            ->assertRedirect(route('admin.events.edit', $this->event));

        $this->assertSame([$secondPath], $this->event->fresh()->memory_videos);
        Storage::disk('public')->assertMissing($firstPath);
    }

    public function test_memory_video_upload_rejects_non_webm_files(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)
            ->put(route('admin.events.update', $this->event), $this->eventPayload([
                'memory_video_files' => [
                    UploadedFile::fake()->image('poster.png'),
                    UploadedFile::fake()->create('aftermovie.mp4', 2048, 'video/mp4'),
                ],
            ]))
            ->assertSessionHasErrors(['memory_video_files.0', 'memory_video_files.1']);

        $this->assertNull($this->event->fresh()->memory_videos);
    }

    public function test_delete_video_ignores_paths_not_owned_by_the_event(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('events/posters/poster.png', 'image');

        $this->actingAs($this->admin)
            ->delete(route('admin.events.videos.destroy', $this->event), ['video_path' => 'events/posters/poster.png'])
            ->assertSessionHas('error');

        Storage::disk('public')->assertExists('events/posters/poster.png');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\RegistrationParticipant;
use App\Models\Team;
use Database\Seeders\LoadTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ListPerformanceTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = ['/events', '/events?available=1', '/teams', '/users', '/audit', '/reports', '/notifications'];

    private const MAX_QUERIES = 16;

    public function test_lists_do_not_make_query_per_row(): void
    {
        $this->seed(LoadTestSeeder::class);
        $this->actingAs($this->demoAdmin());

        foreach (self::PAGES as $page) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get($page)->assertOk();
            $this->assertLessThanOrEqual(self::MAX_QUERIES, count(DB::getQueryLog()), "Слишком много запросов на $page");
        }
    }

    public function test_load_data_respects_capacity_and_overlaps(): void
    {
        $this->seed(LoadTestSeeder::class);

        $this->assertSame(200, Event::where('title', 'like', 'Проверочная уборка%')->count());
        $this->assertSame(300, Team::where('name', 'like', 'Отряд%')->count());
        $this->assertSame(200 * 72 + 52, RegistrationParticipant::count());
        $this->assertSame(0, Event::withSeats()->get()->filter(fn (Event $event) => $event->occupiedSeats() > $event->capacity)->count());
        $this->assertSame(200, Event::where('title', 'like', 'Проверочная%')->distinct()->count(DB::raw('DATE(starts_at)')));
    }
}

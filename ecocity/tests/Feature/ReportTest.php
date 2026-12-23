<?php

namespace Tests\Feature;

use App\Services\ReportService;
use App\Support\LocalTime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_are_for_admin_only(): void
    {
        foreach (['/reports', '/reports/events/5', '/reports/events/5.csv'] as $path) {
            $this->app['auth']->forgetGuards();
            $this->get($path)->assertRedirect('/login');
            $this->actingAs($this->demoUser(1))->get($path)->assertForbidden();
            $this->actingAs($this->demoAdmin())->get($path)->assertOk();
        }
    }

    public function test_summary_is_calculated_by_direction(): void
    {
        $water = app(ReportService::class)->directions([])->firstWhere('name', 'Очистка берегов водоёмов');

        $this->assertEquals(['open' => 1, 'completed' => 1], $water->statuses->all());
        $this->assertSame([2, 12], [$water->teams, $water->participants]);
        $this->assertSame('50,7 %', ReportService::percent($water->occupancy));
        $this->assertSame('83,3 %', ReportService::percent($water->attendance));
    }

    public function test_period_limits_every_part_of_report(): void
    {
        $day = LocalTime::now()->subDays(19)->format('Y-m-d');

        $this->assertCount(10, app(ReportService::class)->topVolunteers([]));
        $this->assertCount(0, app(ReportService::class)->topVolunteers(['from' => $day]));
        $this->actingAs($this->demoAdmin())->get("/reports?from=$day")->assertOk()->assertDontSee('Весенняя уборка набережной');
        $this->get("/reports?to=$day")->assertSee('Весенняя уборка набережной')->assertDontSee('Субботник в Центральном парке');
    }

    public function test_event_report_is_exported(): void
    {
        $csv = $this->actingAs($this->demoAdmin())->get('/reports/events/5.csv')->streamedContent();

        $this->assertStringStartsWith("\u{FEFF}Команда;Участник;Телефон;Email;Присутствие\n", $csv);
        $this->assertSame(10, substr_count($csv, ';Присутствовал'));
        $this->assertSame(2, substr_count($csv, ';Отсутствовал'));
        $this->assertStringContainsString("\"Процент присутствия\";\"83,3 %\"\n", $csv);
        $this->get('/reports/events/999.csv')->assertNotFound();
    }
}

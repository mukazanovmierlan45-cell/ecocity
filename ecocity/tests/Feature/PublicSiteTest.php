<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Support\Text;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('publicPages')]
    public function test_public_page_has_required_markup(string $path): void
    {
        $html = $this->get($path)->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'), 'На странице должен быть один h1');
        $this->assertStringContainsString('<html lang="ru">', $html);
        $this->assertStringContainsString('rel="canonical"', $html);
        $this->assertStringContainsString('property="og:image"', $html);
        $this->assertStringContainsString('name="description"', $html);
    }

    public static function publicPages(): array
    {
        return [['/'], ['/about'], ['/events'], ['/events/1'], ['/volunteer']];
    }

    public function test_guest_sees_seven_events_with_seats(): void
    {
        $this->get('/events')
            ->assertSee('Найдено мероприятий: 7')
            ->assertSee('занято 12, свободно 8')
            ->assertDontSee('Озеленение школьного двора');
    }

    public function test_draft_is_not_found_for_everyone_but_admin(): void
    {
        $draft = $this->demoEvent('Озеленение школьного двора');

        $this->get("/events/{$draft->id}")->assertNotFound();
        $this->actingAs($this->demoUser(2))->get("/events/{$draft->id}")->assertNotFound();
        $this->actingAs($this->demoAdmin())->get("/events/{$draft->id}")->assertOk();
        $this->get('/events')->assertSee('Найдено мероприятий: 8');
    }

    public function test_events_are_sorted_with_upcoming_first(): void
    {
        $this->get('/events')->assertSeeInOrder([
            'Высадка деревьев в сквере Победы', 'Субботник в Центральном парке', 'Очистка берега реки Есиль',
            'Чистые улицы Старого города', 'Эко-марафон', 'Уборка лесопарка', 'Весенняя уборка набережной',
        ]);
    }

    public function test_participants_are_declined_by_russian_rules(): void
    {
        $this->get('/events/5')->assertSee('Зелёный патруль — 4 участника')->assertSee('Эко-десант — 8 участников');
    }

    public function test_events_can_be_filtered(): void
    {
        $this->get('/events?status=cancelled')->assertSee('Найдено мероприятий: 1');
        $this->get('/events?q=Есиль')->assertSee('Найдено мероприятий: 2');
        $this->get('/events?q=%25')->assertSee('Найдено мероприятий: 0');
        $this->get('/events?available=1')->assertSee('Найдено мероприятий: 7');

        Event::where('title', 'Субботник в Центральном парке')->update(['capacity' => 12]);
        $this->get('/events?available=1&sort=seats_desc')->assertSee('Найдено мероприятий: 6');

        // Неверные значения не ломают страницу, а просто не применяются.
        $this->get('/events?status=wrong&from=abc&direction[]=1&q[]=x&sort=x')->assertSee('Найдено мероприятий: 7');
    }

    public function test_home_shows_three_nearest_events_with_open_registration_first(): void
    {
        $this->get('/')->assertSeeInOrder([
            'Субботник в Центральном парке', 'Очистка берега реки Есиль', 'Чистые улицы Старого города',
        ])->assertDontSee('Уборка лесопарка')->assertDontSee('Высадка деревьев');
    }

    public function test_home_call_to_action_depends_on_visitor(): void
    {
        $this->get('/')->assertSee('Стать волонтёром');
        $this->actingAs($this->demoUser(27))->get('/')->assertSee('Найти команду');
        $this->actingAs($this->demoUser(21))->get('/')->assertSee('Ближайшее мероприятие команды: Высадка деревьев');
        $this->actingAs($this->demoUser(26))->get('/')->assertSee('Выбрать мероприятие');
    }

    public function test_statistics_are_calculated_from_database(): void
    {
        // 29 незаблокированных пользователей, 6 команд, 1 завершённое мероприятие, 10 присутствовавших.
        foreach (['/', '/about'] as $path) {
            $this->get($path)->assertSeeInOrder(['волонтёров на платформе', '<dd>29</dd>', 'действующих команд', '<dd>6</dd>', '<dd>1</dd>', '<dd>10</dd>'], false);
        }
    }

    public function test_description_is_cut_at_word_boundary(): void
    {
        $text = Text::excerpt('<b>Слово</b> '.str_repeat('длинное ', 40), 160);

        $this->assertLessThanOrEqual(160, mb_strlen($text));
        $this->assertStringStartsWith('Слово длинное', $text);
        $this->assertStringEndsWith('длинное…', $text);
    }

    public function test_sitemap_and_robots(): void
    {
        $draft = $this->demoEvent('Озеленение школьного двора');

        $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertCount(11, simplexml_load_string($sitemap)->url);
        $this->assertStringNotContainsString("/events/{$draft->id}<", $sitemap);

        $this->get('/robots.txt')->assertSee('Disallow: /users')->assertSee('/sitemap.xml');
    }

    public function test_security_headers_are_present_on_every_response(): void
    {
        foreach (['/', '/no-such-page', '/profile'] as $path) {
            $this->get($path)
                ->assertHeader('X-Frame-Options', 'DENY')
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        }

        $this->assertStringContainsString("script-src 'self'", $this->get('/')->headers->get('Content-Security-Policy'));
    }

    public function test_not_found_page_keeps_site_design(): void
    {
        $this->actingAs($this->demoUser(1))->get('/no-such-page')
            ->assertNotFound()->assertSee('Страница не найдена')->assertSee('Выход');
    }
}

<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Mail\EventCancelledMail;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Support\LocalTime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EventLifecycleTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function form(Event $event, array $override = []): array
    {
        return [
            'title' => $event->title,
            'direction_id' => $event->direction_id,
            'description' => $event->description,
            'address' => $event->address,
            'capacity' => $event->capacity,
            'starts_at' => LocalTime::input($event->starts_at),
            'ends_at' => LocalTime::input($event->ends_at),
            'registration_starts_at' => LocalTime::input($event->registration_starts_at),
            'registration_ends_at' => LocalTime::input($event->registration_ends_at),
            'version' => $event->version,
            ...$override,
        ];
    }

    public function test_ordinary_user_has_no_access_to_event_management(): void
    {
        $event = $this->demoEvent('Субботник в Центральном парке');

        $this->get('/events/new')->assertRedirect('/login');
        $this->actingAs($this->demoUser(2));

        $this->get('/events/new')->assertForbidden();
        $this->post('/events')->assertForbidden();
        $this->get("/events/{$event->id}/edit")->assertForbidden();
        $this->put("/events/{$event->id}")->assertForbidden();
        $this->post("/events/{$event->id}/status", ['status' => 'closed'])->assertForbidden();
        $this->delete("/events/{$event->id}")->assertForbidden();
        $this->assertSame(EventStatus::Open, $event->fresh()->status);
    }

    #[DataProvider('invalidTransitions')]
    public function test_invalid_transition_is_rejected(EventStatus $from, EventStatus $to): void
    {
        $event = Event::factory()->past()->create(['status' => $from, 'cancel_reason' => 'Причина для отменённых']);

        $this->actingAs($this->demoAdmin())
            ->post("/events/{$event->id}/status", ['status' => $to->value, 'comment' => 'Достаточно длинная причина'])
            ->assertSessionHas('error', "Переход из статуса «{$this->label($from)}» в статус «{$this->label($to)}» недопустим.");

        $this->assertSame($from, $event->fresh()->status);
        $this->assertSame(0, $event->statusChanges()->count());
    }

    /** Все сочетания статусов, которых нет в схеме переходов задания. */
    public static function invalidTransitions(): iterable
    {
        $allowed = ['draft-open', 'open-draft', 'open-closed', 'closed-open', 'closed-completed', 'draft-cancelled', 'open-cancelled', 'closed-cancelled'];

        foreach (EventStatus::cases() as $from) {
            foreach (EventStatus::cases() as $to) {
                $key = "{$from->value}-{$to->value}";
                if (! in_array($key, $allowed, true)) {
                    yield $key => [$from, $to];
                }
            }
        }
    }

    private function label(EventStatus $status): string
    {
        return $status->label();
    }

    public function test_event_cannot_be_completed_before_its_end(): void
    {
        $event = $this->demoEvent('Высадка деревьев в сквере Победы');
        $this->actingAs($this->demoAdmin());

        $this->post("/events/{$event->id}/status", ['status' => 'completed'])
            ->assertSessionHas('error', 'Завершить мероприятие можно только после его окончания.');
        $this->assertSame(EventStatus::Closed, $event->fresh()->status);

        $this->travelTo($event->ends_at->addMinute());
        $this->post("/events/{$event->id}/status", ['status' => 'completed'])->assertSessionHas('success');
        $this->assertSame(EventStatus::Completed, $event->fresh()->status);
    }

    public function test_open_event_with_any_registration_does_not_return_to_draft(): void
    {
        $this->actingAs($this->demoAdmin());

        $this->post("/events/{$this->demoEvent('Чистые улицы Старого города')->id}/status", ['status' => 'draft'])->assertSessionHas('error');
        $this->post("/events/{$this->demoEvent('Уборка лесопарка')->id}/status", ['status' => 'draft'])->assertSessionHas('success');
    }

    public function test_closed_event_reopens_only_after_registration_is_extended(): void
    {
        $event = $this->demoEvent('Высадка деревьев в сквере Победы');
        $this->actingAs($this->demoAdmin());

        $this->post("/events/{$event->id}/status", ['status' => 'open'])->assertSessionHas('error');
        $this->put("/events/{$event->id}", $this->form($event, ['registration_ends_at' => LocalTime::input(now()->addDay())]))
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->post("/events/{$event->id}/status", ['status' => 'open'])->assertSessionHas('success');
    }

    public function test_cancellation_ends_registrations_and_queues_mails(): void
    {
        Queue::fake();
        $event = $this->demoEvent('Чистые улицы Старого города');
        $this->actingAs($this->demoAdmin());

        $this->post("/events/{$event->id}/status", ['status' => 'cancelled'])->assertSessionHasErrorsIn('status', 'comment');
        $this->post("/events/{$event->id}/status", ['status' => 'cancelled', 'comment' => 'Штормовое предупреждение'])->assertSessionHas('success');

        $this->assertSame(['event_cancelled'], $event->registrations()->toBase()->distinct()->pluck('status')->all());
        $this->assertSame('Штормовое предупреждение', $event->fresh()->cancel_reason);
        // 8 человек «Эко-десанта» и 5 «Зелёного патруля» из листа ожидания.
        Queue::assertPushed(SendQueuedMailable::class, 13);
        Queue::assertPushed(SendQueuedMailable::class, fn ($job) => $job->mailable instanceof EventCancelledMail
            && $job->mailable->hasTo('user05@ecocity.wsk'));
        $this->assertSame(1, $this->demoUser(14)->unreadNotifications()->count());
    }

    public function test_command_closes_registration_once(): void
    {
        $event = $this->demoEvent('Чистые улицы Старого города');
        $this->travelTo($event->registration_ends_at->addMinute());
        // К этому моменту истёк период и у двух более ранних мероприятий.
        $this->artisan('events:close-registrations')->expectsOutput('Обработано мероприятий: 3')->assertSuccessful();

        $this->assertSame(EventStatus::Closed, $event->fresh()->status);
        $this->assertSame(['confirmed', 'expired'], $event->registrations()->toBase()->orderBy('id')->pluck('status')->all());
        $this->assertNull($event->statusChanges()->latest('id')->first()->user_id);
        $version = $event->fresh()->version;
        $notifications = $this->demoUser(1)->notifications()->count();

        $this->artisan('events:close-registrations')->expectsOutput('Обработано мероприятий: 0')->assertSuccessful();
        $this->assertSame($version, $event->fresh()->version);
        $this->assertSame($notifications, $this->demoUser(1)->notifications()->count());
        $this->actingAs($this->demoAdmin())->get("/events/{$event->id}")->assertSee('Система');
    }

    public function test_stale_form_does_not_overwrite_changes(): void
    {
        $event = $this->demoEvent('Чистые улицы Старого города');
        $this->actingAs($this->demoAdmin());

        $this->put("/events/{$event->id}", $this->form($event, ['title' => 'Первая вкладка']))->assertSessionHas('success');
        $this->put("/events/{$event->id}", $this->form($event, ['title' => 'Вторая вкладка']))
            ->assertRedirect("/events/{$event->id}/edit")
            ->assertSessionHas('error', 'Мероприятие было изменено другим пользователем. Проверьте актуальные данные и повторите сохранение.');

        $this->assertSame('Первая вкладка', $event->fresh()->title);
        $this->get("/events/{$event->id}/edit")
            ->assertSee('value="Вторая вкладка"', false)
            ->assertSee('Сейчас в системе')
            ->assertSee('name="version" value="2"', false);
    }

    public function test_validation_error_keeps_original_version(): void
    {
        $event = $this->demoEvent('Уборка лесопарка');
        $this->actingAs($this->demoAdmin());
        $event->fresh()->update(['title' => 'Изменено другим администратором']);

        $this->from("/events/{$event->id}/edit")->put("/events/{$event->id}", $this->form($event, ['title' => 'abc']))->assertSessionHasErrors('title');
        $this->get("/events/{$event->id}/edit")->assertSee('name="version" value="1"', false);
    }

    public function test_capacity_and_dates_depend_on_status(): void
    {
        $this->actingAs($this->demoAdmin());
        $open = $this->demoEvent('Субботник в Центральном парке');
        $closed = $this->demoEvent('Высадка деревьев в сквере Победы');

        $this->put("/events/{$open->id}", $this->form($open, ['capacity' => 11]))->assertSessionHasErrors('capacity');
        $this->put("/events/{$open->id}", $this->form($open, ['capacity' => 12]))->assertSessionHasNoErrors();
        $this->put("/events/{$closed->id}", $this->form($closed, ['capacity' => 50]))->assertSessionHasErrors('capacity');
        $this->put("/events/{$closed->id}", $this->form($closed, ['starts_at' => LocalTime::input($closed->starts_at->addHour())]))
            ->assertSessionHasErrors('starts_at');
    }

    public function test_bigger_capacity_confirms_waitlist_and_new_address_notifies(): void
    {
        $event = $this->demoEvent('Чистые улицы Старого города');

        $this->actingAs($this->demoAdmin())
            ->put("/events/{$event->id}", $this->form($event, ['capacity' => 13, 'address' => 'Новый адрес']))->assertSessionHas('success');

        $this->assertSame(13, $event->fresh()->occupiedSeats());
        $this->assertSame(1, $this->demoUser(13)->notifications()->count());
        // Секунды в датах, которых нет в форме, не теряются.
        $this->assertTrue($event->registration_ends_at->equalTo($event->fresh()->registration_ends_at));
    }

    #[DataProvider('invalidFields')]
    public function test_invalid_event_is_rejected(string $field, mixed $value): void
    {
        $this->actingAs($this->demoAdmin())
            ->post('/events', $this->form(Event::factory()->make(), [$field => $value]))->assertSessionHasErrors($field);
    }

    public static function invalidFields(): array
    {
        return [
            'короткое описание' => ['description', 'Мало текста'],
            'лимит меньше команды' => ['capacity', 1],
            'лимит больше 1000' => ['capacity', 1001],
            'окончание раньше начала' => ['ends_at', '2020-01-01T10:00'],
            'дольше 12 часов' => ['ends_at', '2099-01-01T10:00'],
            'регистрация после начала' => ['registration_ends_at', '2099-01-01T10:00'],
            'не дата' => ['starts_at', 'завтра'],
            'не изображение' => ['image', UploadedFile::fake()->createWithContent('photo.jpg', '<?php echo 1;')],
            'маленькое изображение' => ['image', UploadedFile::fake()->image('photo.jpg', 400, 225)],
        ];
    }

    public function test_image_is_converted_and_old_files_are_removed(): void
    {
        Storage::fake('public');
        $this->actingAs($this->demoAdmin());

        $this->post('/events', $this->form(Event::factory()->make(), [
            'title' => 'С изображением', 'image' => UploadedFile::fake()->image('Моё фото.png', 1600, 1200),
        ]))->assertSessionHasNoErrors();

        $event = $this->demoEvent('С изображением');
        $this->assertSame(EventStatus::Draft, $event->status);
        $files = Storage::disk('public')->files('events');
        $this->assertCount(2, $files);
        foreach (['thumb' => [400, 225], 'full' => [1200, 675]] as $size => [$width, $height]) {
            $info = getimagesizefromstring(Storage::disk('public')->get("events/{$event->image}-$size.webp"));
            $this->assertSame([$width, $height, 'image/webp'], [$info[0], $info[1], $info['mime']]);
        }

        $this->put("/events/{$event->id}", $this->form($event, ['image' => UploadedFile::fake()->image('new.jpg', 800, 450)]));
        $this->assertCount(2, Storage::disk('public')->files('events'));
        $this->assertNotContains($files[0], Storage::disk('public')->files('events'));

        $this->put("/events/{$event->id}", $this->form($event->fresh(), ['remove_image' => '1']));
        $this->assertSame([], Storage::disk('public')->files('events'));
        $this->get("/events/{$event->id}")->assertSee('images/event-park.jpg');
    }

    public function test_only_draft_can_be_deleted(): void
    {
        $this->actingAs($this->demoAdmin());
        $draft = $this->demoEvent('Озеленение школьного двора');
        $open = $this->demoEvent('Уборка лесопарка');

        $this->delete("/events/{$draft->id}")->assertRedirect('/events');
        $this->assertModelMissing($draft);
        $this->delete("/events/{$open->id}")->assertSessionHas('error', 'Удалить можно только черновик.');
        $this->assertModelExists($open);
        $this->assertSame(1, EventRegistration::where('event_id', 6)->count());
    }
}

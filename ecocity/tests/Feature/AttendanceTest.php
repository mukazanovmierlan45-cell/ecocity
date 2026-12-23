<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_attendance_is_editable_for_seven_days(): void
    {
        $event = $this->demoEvent('Высадка деревьев в сквере Победы');
        $this->travelTo($event->ends_at->addDay());
        $event->status = EventStatus::Completed;
        $event->save();
        $ids = $event->occupants()->orderBy('registration_participants.id')->pluck('registration_participants.id');
        $foreign = $this->demoEvent('Весенняя уборка набережной')->occupants()->where('attended', false)->value('registration_participants.id');

        $this->actingAs($this->demoAdmin())->get('/')->assertSee('<dd>10</dd>', false);
        $this->put("/events/{$event->id}/attendance", ['present' => [$ids[0], $ids[1], $foreign]])->assertSessionHas('success');

        $this->assertSame(2, $event->occupants()->where('attended', true)->count());
        $this->assertSame(3, $event->occupants()->where('attended', false)->count());
        $this->assertDatabaseHas('registration_participants', ['id' => $foreign, 'attended' => false]);
        $this->get('/')->assertSee('<dd>12</dd>', false);

        $this->travelTo($event->ends_at->addDays(8));
        $this->put("/events/{$event->id}/attendance", ['present' => []])->assertSessionHas('error');
        $this->assertSame(2, $event->occupants()->where('attended', true)->count());
    }

    /** Сценарий 9. */
    public function test_profile_shows_only_personal_participation(): void
    {
        $this->actingAs($this->demoUser(5))->get('/profile')->assertSee('Субботник в Центральном парке')->assertDontSee('Весенняя уборка набережной');
        $this->actingAs($this->demoUser(1))->get('/profile')->assertSeeInOrder(['Весенняя уборка набережной', 'Присутствовал']);
        $this->actingAs($this->demoUser(19))->get('/profile')->assertSeeInOrder(['Весенняя уборка набережной', 'Отсутствовал']);
    }
}

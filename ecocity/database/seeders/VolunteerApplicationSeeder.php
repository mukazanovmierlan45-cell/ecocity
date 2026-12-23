<?php

namespace Database\Seeders;

use App\Enums\ApplicationStatus;
use App\Enums\ParticipationFormat;
use App\Enums\TimeSlot;
use App\Models\Direction;
use App\Models\User;
use App\Models\VolunteerApplication;
use Carbon\CarbonImmutable;
use Database\Seeders\Concerns\FindsDemoUsers;
use Illuminate\Database\Seeder;

class VolunteerApplicationSeeder extends Seeder
{
    use FindsDemoUsers;

    public function run(CarbonImmutable $now): void
    {
        $user29 = $this->user(29);

        $approved = $this->application($user29->name, $user29->email, $user29->phone, DirectionSeeder::WATER,
            null, [TimeSlot::Weekend], $now->subDays(6));
        $this->review($approved, ApplicationStatus::Approved, $now->subDays(5), $user29);

        $rejected = $this->application('Борис Тестов', 'boris.testov@example.com', '+77059990011', DirectionSeeder::STREETS,
            null, [TimeSlot::WeekdayMorning], $now->subDays(4));
        $this->review($rejected, ApplicationStatus::Rejected, $now->subDays(3), reason: 'Указан неверный номер телефона, связаться с вами не удалось.');

        $this->application('Аружан Мусина', 'aruzhan.musina@example.com', '+77051112233', DirectionSeeder::PARKS,
            null, [TimeSlot::WeekdayEvening, TimeSlot::Weekend], $now->subDays(3), 'Могу помогать с фотосъёмкой.');
        $this->application('Николай Егоров', 'nikolay.egorov@example.com', '+77052223344', DirectionSeeder::GREENING,
            'Листопад', [TimeSlot::Weekend], $now->subDays(2));
        $this->application('Дана Серикбаева', 'dana.serikbaeva@example.com', '+77053334455', DirectionSeeder::WATER,
            'Новые лица', [TimeSlot::WeekdayMorning, TimeSlot::Weekend], $now->subDay(), 'Нас четверо, хотим участвовать вместе.');
    }

    /** @param  list<TimeSlot>  $slots */
    private function application(
        string $name, string $email, string $phone, string $direction,
        ?string $teamName, array $slots, CarbonImmutable $createdAt, ?string $comment = null,
    ): VolunteerApplication {
        $application = new VolunteerApplication([
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'format' => $teamName ? ParticipationFormat::Team : ParticipationFormat::Individual,
            'team_name' => $teamName,
            'direction_id' => Direction::where('name', $direction)->value('id'),
            'comment' => $comment,
            'consented_at' => $createdAt,
        ]);
        $application->created_at = $createdAt;
        $application->save();
        $application->slots()->createMany(array_map(fn (TimeSlot $slot) => ['slot' => $slot], $slots));

        return $application;
    }

    private function review(
        VolunteerApplication $application, ApplicationStatus $status, CarbonImmutable $reviewedAt,
        ?User $user = null, ?string $reason = null,
    ): void {
        $application->status = $status;
        $application->reject_reason = $reason;
        $application->reviewed_by = $this->admin()->id;
        $application->reviewed_at = $reviewedAt;
        $application->user_id = $user?->id;
        $application->save();
    }
}

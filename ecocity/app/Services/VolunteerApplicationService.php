<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\AuditAction;
use App\Enums\ParticipationFormat;
use App\Exceptions\BusinessRuleException;
use App\Mail\ApplicationApprovedMail;
use App\Mail\ApplicationRejectedMail;
use App\Models\Team;
use App\Models\User;
use App\Models\VolunteerApplication;
use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class VolunteerApplicationService
{
    private const TEMPORARY_PASSWORD_LENGTH = 12;

    public function __construct(
        private readonly AuditLogger $audit,
        private readonly Notifier $notifier,
        private readonly TeamJoinRequestService $joinRequests,
    ) {}

    /**
     * Сохраняет заявку гостя и возвращает её номер.
     *
     * @param  array<string, mixed>  $data
     */
    public function submit(array $data, string $ip): int
    {
        // hit() увеличивает счётчик атомарно, поэтому параллельные запросы лимит не обойдут.
        $key = "volunteer-form:$ip";

        if (RateLimiter::hit($key, 3600) > config('ecocity.volunteer_form_rate_limit')) {
            throw new TooManyRequestsHttpException(RateLimiter::availableIn($key));
        }

        return DB::transaction(function () use ($data) {
            $application = VolunteerApplication::create([
                ...Arr::except($data, ['slots', 'consent']),
                'consented_at' => now(),
            ]);
            $application->slots()->createMany(array_map(fn ($slot) => ['slot' => $slot], $data['slots']));

            $this->notifier->sendToAdmins('application_created',
                ['id' => $application->id, 'name' => $application->name], "/applications/{$application->id}");

            return $application->id;
        });
    }

    /** Номер для бота, попавшего в ловушку: заявка не сохраняется, ответ неотличим от настоящего. */
    public function decoyNumber(): int
    {
        return (int) VolunteerApplication::max('id') + 1;
    }

    /**
     * Создаёт пользователя из заявки. Возвращает предупреждение для
     * администратора, если заявку в указанную команду создать не удалось.
     */
    public function approve(VolunteerApplication $application, User $admin): ?string
    {
        return $this->review($application, function (VolunteerApplication $application) use ($admin) {
            if (User::where('email', $application->email)->exists()) {
                throw BusinessRuleException::because('application_email_taken', ['email' => $application->email]);
            }

            if (User::where('phone', $application->phone)->exists()) {
                throw BusinessRuleException::because('application_phone_taken');
            }

            $password = Str::password(self::TEMPORARY_PASSWORD_LENGTH, symbols: false);

            $user = new User([...$application->only('name', 'email', 'phone'), 'password' => $password]);
            $user->must_change_password = true;
            $user->save();

            $application->user_id = $user->id;
            $this->close($application, ApplicationStatus::Approved, $admin);
            $this->audit->log(AuditAction::ApplicationApproved, $application, new: ['status' => ApplicationStatus::Approved, 'user_id' => $user->id]);

            $warning = $this->requestTeam($application, $user);

            // Письмо уходит сразу, а не через очередь: иначе пароль попал бы в таблицу jobs.
            // Оно отправляется последним, и сбой почты отменяет одобрение целиком.
            Mail::to($user->email)->send(new ApplicationApprovedMail($user, $password));

            return $warning;
        });
    }

    public function reject(VolunteerApplication $application, User $admin, string $reason): void
    {
        $this->review($application, function (VolunteerApplication $application) use ($admin, $reason) {
            $application->reject_reason = $reason;
            $this->close($application, ApplicationStatus::Rejected, $admin);
            $this->audit->log(AuditAction::ApplicationRejected, $application, new: ['status' => ApplicationStatus::Rejected, 'reason' => $reason]);

            Mail::to($application->email)->send(new ApplicationRejectedMail($application));
        });
    }

    /** Блокирует строку заявки: второй администратор дождётся первого и получит отказ. */
    private function review(VolunteerApplication $application, Closure $action): mixed
    {
        return DB::transaction(function () use ($application, $action) {
            $locked = VolunteerApplication::lockForUpdate()->findOrFail($application->id);

            if (! $locked->isPending()) {
                throw BusinessRuleException::because('application_already_reviewed', ['id' => $locked->id]);
            }

            return $action($locked);
        });
    }

    private function close(VolunteerApplication $application, ApplicationStatus $status, User $admin): void
    {
        $application->status = $status;
        $application->reviewed_by = $admin->id;
        $application->reviewed_at = now();
        $application->save();
    }

    private function requestTeam(VolunteerApplication $application, User $user): ?string
    {
        if ($application->format !== ParticipationFormat::Team) {
            return null;
        }

        $team = Team::activeNamed($application->team_name)->first();

        if (! $team) {
            return __('messages.application_team_not_found', ['team' => $application->team_name]);
        }

        try {
            $this->joinRequests->submit($user, $team);
        } catch (BusinessRuleException $e) {
            return __('messages.application_team_unavailable', ['team' => $team->name, 'reason' => $e->getMessage()]);
        }

        return null;
    }
}

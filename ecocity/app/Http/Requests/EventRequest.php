<?php

namespace App\Http\Requests;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Services\EventService;
use App\Support\LocalTime;
use App\Support\Text;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/**
 * Создание и редактирование мероприятия. Даты вводятся по времени Алматы.
 */
class EventRequest extends FormRequest
{
    private const DATES = ['starts_at', 'ends_at', 'registration_starts_at', 'registration_ends_at'];

    private const MAX_HOURS = 12;

    public function authorize(): bool
    {
        $event = $this->route('event');

        return $event ? $this->user()->can('update', $event) : $this->user()->can('create', Event::class);
    }

    protected function prepareForValidation(): void
    {
        foreach (['title', 'address'] as $field) {
            if (is_string($value = $this->input($field))) {
                $this->merge([$field => Text::squish($value)]);
            }
        }
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $date = 'date_format:'.LocalTime::INPUT_FORMAT;

        return [
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'direction_id' => ['required', 'integer', Rule::exists('directions', 'id')],
            'description' => ['required', 'string', 'min:50', 'max:10000'],
            'address' => ['required', 'string', 'max:255'],
            'capacity' => ['bail', 'required', 'integer', 'min:'.config('ecocity.min_team_size'), 'max:1000', $this->capacityFits(...)],
            'starts_at' => ['bail', 'required', $date, $this->notLocked(...)],
            'ends_at' => ['bail', 'required', $date, 'after:starts_at', $this->shortEnough(...), $this->notLocked(...)],
            'registration_starts_at' => ['required', $date],
            'registration_ends_at' => ['bail', 'required', $date, 'after_or_equal:registration_starts_at', 'before_or_equal:starts_at'],
            // mimes определяет тип по содержимому файла, а не по расширению.
            'image' => ['bail', 'nullable', 'file', 'max:2048', 'mimes:jpg,jpeg,png,webp', 'dimensions:min_width=800,min_height=450,max_width=6000,max_height=6000'],
            'remove_image' => ['nullable', 'boolean'],
            'version' => [Rule::requiredIf($this->route('event') !== null), 'integer'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'title' => 'Название',
            'description' => 'Описание',
            'address' => 'Адрес',
            'capacity' => 'Максимальное количество участников',
            'starts_at' => 'Начало',
            'ends_at' => 'Окончание',
            'registration_starts_at' => 'Начало регистрации',
            'registration_ends_at' => 'Окончание регистрации',
            'image' => 'Изображение',
        ];
    }

    /** @return array<string, mixed> поля модели, даты переведены в UTC */
    public function eventData(): array
    {
        $data = Arr::except($this->validated(), ['image', 'remove_image', 'version']);

        foreach (self::DATES as $field) {
            $data[$field] = LocalTime::parse($data[$field]);
        }

        return $data;
    }

    private function shortEnough(string $attribute, mixed $value, Closure $fail): void
    {
        $start = $this->input('starts_at');

        if (! $this->getValidatorInstance()->errors()->has('starts_at')
            && LocalTime::parse($start)->diffInMinutes(LocalTime::parse($value)) > self::MAX_HOURS * 60) {
            $fail(__('messages.event_too_long', ['hours' => self::MAX_HOURS]));
        }
    }

    private function capacityFits(string $attribute, mixed $value, Closure $fail): void
    {
        $event = $this->route('event');

        if ($event && $this->isLocked($event) && (int) $value !== $event->capacity) {
            $fail(__('messages.event_fields_locked'));
        } elseif ($event?->status === EventStatus::Open && $value < $occupied = $event->occupiedSeats()) {
            $fail(__('messages.event_capacity_too_small', ['occupied' => $occupied]));
        }
    }

    private function notLocked(string $attribute, mixed $value, Closure $fail): void
    {
        $event = $this->route('event');

        if ($event && $this->isLocked($event) && $value !== LocalTime::input($event->$attribute)) {
            $fail(__('messages.event_fields_locked'));
        }
    }

    /** Если форма устарела, причину сообщит проверка версии, а не ошибки полей. */
    private function isLocked(Event $event): bool
    {
        return $event->version === $this->integer('version') && EventService::hasLockedFields($event->status);
    }
}

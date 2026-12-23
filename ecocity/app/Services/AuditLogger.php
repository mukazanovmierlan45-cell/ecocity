<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Пишет журнал аудита. Вызывается внутри транзакции операции, поэтому запись
 * о действии и само действие фиксируются или откатываются вместе.
 */
class AuditLogger
{
    /** Пароли, токены и хеши в журнал не попадают. */
    private const SECRET = ['password', 'remember_token', 'token', 'token_hash', '_token'];

    /** Служебные поля, которые меняются при каждом сохранении. */
    private const NOISE = ['updated_at', 'version'];

    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    public function log(AuditAction $action, ?Model $object = null, array $old = [], array $new = [], ?User $user = null): void
    {
        AuditLog::create([
            'user_id' => $user?->id ?? auth()->id(),
            'action' => $action->value,
            'object_type' => $object ? Str::snake(class_basename($object)) : null,
            'object_id' => $object?->getKey(),
            'old_values' => $this->clean($old),
            'new_values' => $this->clean($new),
            'ip' => app()->runningInConsole() && ! app()->runningUnitTests() ? null : request()->ip(),
        ]);
    }

    /** Записывает поля, изменённые последним save(). $before — getAttributes() до сохранения. */
    public function logChanges(AuditAction $action, Model $object, array $before): void
    {
        $new = Arr::except($object->getChanges(), self::NOISE);

        if ($new !== []) {
            $this->log($action, $object, Arr::only($before, array_keys($new)), $new);
        }
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>|null
     */
    private function clean(array $values): ?array
    {
        return Arr::except($values, self::SECRET) ?: null;
    }
}

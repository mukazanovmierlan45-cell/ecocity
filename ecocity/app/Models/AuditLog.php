<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Запись журнала аудита. Записи только добавляются.
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'action', 'object_type', 'object_id', 'old_values', 'new_values', 'ip'];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }

    protected static function booted(): void
    {
        $forbid = fn () => throw new LogicException('Записи журнала аудита нельзя изменить или удалить.');

        static::updating($forbid);
        static::deleting($forbid);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\LocalTime;
use App\Support\Text;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Просмотр журнала аудита.
 */
class AuditJournal
{
    private const PER_PAGE = 25;

    /** @param  array<string, mixed>  $filters  проверенные значения из AuditListRequest */
    public function paginate(array $filters): LengthAwarePaginator
    {
        return AuditLog::query()
            ->with('user')
            ->when($filters['user'] ?? null, fn (Builder $query, string $text) => $this->byUser($query, trim($text)))
            ->when($filters['object'] ?? null, fn (Builder $query, string $type) => $query->where('object_type', $type))
            ->when($filters['action'] ?? null, fn (Builder $query, string $action) => $query->where('action', $action))
            ->when($filters['from'] ?? null, fn (Builder $query, string $date) => $query->where('created_at', '>=', LocalTime::startOfDay($date)))
            ->when($filters['to'] ?? null, fn (Builder $query, string $date) => $query->where('created_at', '<=', LocalTime::endOfDay($date)))
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    private function byUser(Builder $query, string $text): void
    {
        if (mb_strtolower($text) === mb_strtolower(__('audit.system'))) {
            $query->whereNull('user_id');

            return;
        }

        $query->whereIn('user_id', User::query()->select('id')
            ->where('name', 'like', Text::like($text))
            ->orWhere('email', 'like', Text::like($text)));
    }
}

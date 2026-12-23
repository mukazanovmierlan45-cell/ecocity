<?php

namespace App\Console\Commands;

use App\Services\EventStatusService;
use Illuminate\Console\Command;

class CloseEventRegistrations extends Command
{
    protected $signature = 'events:close-registrations';

    protected $description = 'Закрывает регистрацию на мероприятия, период регистрации которых истёк';

    public function handle(EventStatusService $statuses): int
    {
        $this->info('Обработано мероприятий: '.$statuses->closeExpiredRegistrations());

        return self::SUCCESS;
    }
}

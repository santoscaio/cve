<?php

namespace App\Console\Commands;

use App\Service\Telegram\TelegramReportService;
use Illuminate\Console\Command;

class SendTelegramReportCommand extends Command
{
    protected $signature = 'cve:telegram-report';

    protected $description = 'Send yesterday and today\'s alert report to each configured Telegram chat';

    public function handle(TelegramReportService $reports): int
    {
        $result = $reports->sendDaily();

        $this->info(sprintf('Relatórios enviados: %d. Falhas: %d.', $result['sent'], $result['failed']));

        return $result['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}

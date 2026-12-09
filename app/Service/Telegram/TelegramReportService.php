<?php

namespace App\Service\Telegram;

use App\Models\Alert;
use App\Models\TelegramSubscription;
use App\Models\User;
use App\Service\Alerts\SeverityClassifier;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Throwable;

class TelegramReportService
{
    public function __construct(
        private readonly TelegramClient $telegram,
        private readonly SeverityClassifier $severity,
    ) {}

    /**
     * Send alerts from yesterday through today to chats whose full hour matches now.
     *
     * @return array{sent: int, failed: int}
     */
    public function sendDaily(?CarbonInterface $now = null): array
    {
        $moment = ($now ?? now())->timezone(config('app.timezone'));
        [$from, $to] = $this->period($moment);
        $sent = 0;
        $failed = 0;

        $subscriptions = TelegramSubscription::query()->with(['products'])->orderBy('id')->get();

        foreach ($subscriptions as $subscription) {
            if ($subscription->products->isEmpty() || $subscription->reportHour() !== (int) $moment->format('G')) {
                continue;
            }

            if ($subscription->reported_on?->toDateString() === $moment->toDateString()) {
                continue;
            }

            try {
                $this->deliver($subscription, $this->message($subscription, $from, $to));
                $subscription->reported_on = $moment->toDateString();
                $subscription->save();
                $sent++;
            } catch (Throwable) {
                $failed++;
            }
        }

        return ['sent' => $sent, 'failed' => $failed];
    }

    public function sendTest(User $user): void
    {
        $subscription = $this->ready($user);
        $this->telegram->send(
            $subscription->bot_token,
            $subscription->chat_id,
            "CVE Monitor\nTest message. This chat is receiving reports.",
        );
    }

    public function sendSummary(User $user, ?CarbonInterface $now = null): void
    {
        $subscription = $this->ready($user);
        [$from, $to] = $this->period($now);
        $this->deliver($subscription, $this->message($subscription, $from, $to));
    }

    public function message(TelegramSubscription $subscription, string $from, string $to): string
    {
        $products = $subscription->products->sortBy('name')->values();
        $alerts = Alert::query()
            ->with('cveEntry')
            ->whereIn('product_id', $products->pluck('id'))
            ->whereDate('alert_on', '>=', $from)
            ->whereDate('alert_on', '<=', $to)
            ->get()
            ->groupBy('product_id');

        $lines = [
            'CVE Monitor',
            $from === $to ? 'Alerts for '.$from : 'Alerts from '.$from.' to '.$to,
            '',
        ];
        $quiet = [];

        foreach ($products as $product) {
            /** @var Collection<int, Alert> $rows */
            $rows = $alerts->get($product->id, collect());

            if ($rows->isEmpty()) {
                $quiet[] = $product->name;

                continue;
            }

            $lines[] = $product->name.' ('.$rows->count().')';

            foreach ($this->ordered($rows) as $alert) {
                $entry = $alert->cveEntry;
                $level = $this->severity->classify($entry?->cvss);
                $score = $entry?->cvss === null ? 'no score' : 'score '.$entry->cvss;
                $kev = $entry?->kev ? ' — KEV' : '';
                $title = trim((string) ($entry->title ?? ''));
                $title = $title === '' ? '' : ' — '.$this->shorten($title);
                $lines[] = '• '.$entry?->cve_id.' — '.$level['label'].' — '.$score.$kev.$title;
                if ($entry?->url) {
                    $lines[] = '  '.$entry->url;
                }
            }

            $lines[] = '';
        }

        if ($quiet !== []) {
            $lines[] = 'No alerts: '.implode(', ', $quiet).'.';
        }

        return trim(implode("\n", $lines));
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function period(?CarbonInterface $now): array
    {
        $today = ($now ?? now())->copy()->timezone(config('app.timezone'))->startOfDay();

        return [$today->copy()->subDay()->toDateString(), $today->toDateString()];
    }

    private function ready(User $user): TelegramSubscription
    {
        $subscription = $user->telegramSubscription()->with('products')->first();

        if ($subscription === null || $subscription->products->isEmpty()) {
            throw ValidationException::withMessages([
                'telegram' => 'Set the token, the chat, and at least one product before sending.',
            ]);
        }

        return $subscription;
    }

    private function deliver(TelegramSubscription $subscription, string $text): void
    {
        foreach ($this->chunks($text) as $part) {
            $this->telegram->send($subscription->bot_token, $subscription->chat_id, $part);
        }
    }

    /**
     * @param  Collection<int, Alert>  $alerts
     * @return Collection<int, Alert>
     */
    private function ordered(Collection $alerts): Collection
    {
        return $alerts->sortByDesc(fn (Alert $alert): float => (float) ($alert->cveEntry?->cvss ?? -1))->values();
    }

    private function shorten(string $title): string
    {
        if (mb_strlen($title) <= 180) {
            return $title;
        }

        return rtrim(mb_substr($title, 0, 177)).'...';
    }

    /**
     * @return list<string>
     */
    private function chunks(string $text): array
    {
        if (mb_strlen($text) <= 4000) {
            return [$text];
        }

        $chunks = [];
        $current = '';

        foreach (preg_split("/\n/u", $text) ?: [] as $line) {
            $candidate = $current === '' ? $line : $current."\n".$line;

            if (mb_strlen($candidate) <= 4000) {
                $current = $candidate;

                continue;
            }

            if ($current !== '') {
                $chunks[] = $current;
            }

            $current = mb_substr($line, 0, 4000);
        }

        if ($current !== '') {
            $chunks[] = $current;
        }

        return $chunks === [] ? [''] : $chunks;
    }
}

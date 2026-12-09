<?php

namespace App\Service\Telegram;

use App\Models\Product;
use App\Models\TelegramSubscription;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class TelegramSubscriptionService
{
    /**
     * @return Collection<int, User>
     */
    public function list(): Collection
    {
        return User::query()
            ->with(['telegramSubscription.products'])
            ->orderBy('name')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return array{user: User, products: Collection<int, Product>, selected: list<int>, chat_id: string, has_token: bool, report_hour: int}
     */
    public function form(User $user): array
    {
        $subscription = $user->telegramSubscription()->with('products')->first();

        return [
            'user' => $user,
            'products' => Product::query()->orderBy('name')->get(),
            'selected' => $subscription?->products->pluck('id')->map(fn ($id): int => (int) $id)->all() ?? [],
            'chat_id' => $subscription->chat_id ?? '',
            'has_token' => $subscription !== null,
            'report_hour' => $subscription?->reportHour() ?? self::defaultHour(),
        ];
    }

    /**
     * @param  array{token?: string|null, chat_id?: string|null, products?: list<int|string>, report_time?: int|string|null}  $input
     */
    public function save(User $user, array $input): ?TelegramSubscription
    {
        $chatId = trim((string) ($input['chat_id'] ?? ''));
        $token = trim((string) ($input['token'] ?? ''));
        $productIds = collect($input['products'] ?? [])
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $subscription = $user->telegramSubscription;

        if ($chatId === '') {
            $subscription?->delete();
            $user->unsetRelation('telegramSubscription');

            return null;
        }

        if ($token === '' && $subscription === null) {
            throw ValidationException::withMessages([
                'token' => 'Enter the bot token.',
            ]);
        }

        if ($productIds === []) {
            throw ValidationException::withMessages([
                'products' => 'Choose at least one product.',
            ]);
        }

        if ($subscription === null) {
            $subscription = new TelegramSubscription(['user_id' => $user->id]);
        }

        if ($token !== '') {
            $subscription->bot_token = $token;
        }

        $subscription->chat_id = $chatId;
        $subscription->report_time = sprintf('%02d:00:00', self::hour($input['report_time'] ?? null));
        $subscription->save();
        $subscription->products()->sync($productIds);
        $user->unsetRelation('telegramSubscription');

        return $subscription;
    }

    public static function defaultHour(): int
    {
        $hour = filter_var(config('services.telegram.report_hour'), FILTER_VALIDATE_INT);

        return $hour !== false && $hour >= 0 && $hour <= 23 ? $hour : 21;
    }

    private static function hour(mixed $value): int
    {
        if ($value === null || $value === '') {
            return self::defaultHour();
        }

        $hour = filter_var($value, FILTER_VALIDATE_INT);

        return $hour !== false && $hour >= 0 && $hour <= 23 ? $hour : self::defaultHour();
    }
}

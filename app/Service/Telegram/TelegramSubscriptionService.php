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
     * @return array{user: User, products: Collection<int, Product>, selected: list<int>, chat_id: string, has_token: bool}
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
        ];
    }

    /**
     * @param  array{token?: string|null, chat_id?: string|null, products?: list<int|string>}  $input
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

            return null;
        }

        if ($token === '' && $subscription === null) {
            throw ValidationException::withMessages([
                'token' => 'Indique o token do robô.',
            ]);
        }

        if ($productIds === []) {
            throw ValidationException::withMessages([
                'products' => 'Escolha pelo menos um produto.',
            ]);
        }

        if ($subscription === null) {
            $subscription = new TelegramSubscription(['user_id' => $user->id]);
        }

        if ($token !== '') {
            $subscription->bot_token = $token;
        }

        $subscription->chat_id = $chatId;
        $subscription->save();
        $subscription->products()->sync($productIds);

        return $subscription;
    }
}

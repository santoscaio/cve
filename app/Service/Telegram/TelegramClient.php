<?php

namespace App\Service\Telegram;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class TelegramClient
{
    /**
     * Deliver one message. Failures stay generic so the bot token never leaves this call.
     */
    public function send(string $token, string $chatId, string $text): void
    {
        try {
            $response = Http::timeout(20)
                ->acceptJson()
                ->post('https://api.telegram.org/bot'.$token.'/sendMessage', [
                    'chat_id' => $chatId,
                    'text' => $text,
                    'disable_web_page_preview' => true,
                ]);
        } catch (ConnectionException) {
            throw new RuntimeException('The Telegram service could not be reached.');
        }

        if ($response->failed() || $response->json('ok') === false) {
            throw new RuntimeException('Telegram refused the message.');
        }
    }
}

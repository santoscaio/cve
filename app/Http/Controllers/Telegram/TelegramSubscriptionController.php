<?php

namespace App\Http\Controllers\Telegram;

use App\Http\Controllers\Controller;
use App\Http\Requests\TelegramSubscriptionRequest;
use App\Models\User;
use App\Service\Telegram\TelegramReportService;
use App\Service\Telegram\TelegramSubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class TelegramSubscriptionController extends Controller
{
    public function index(TelegramSubscriptionService $telegram): View
    {
        return view('telegram.index', [
            'users' => $telegram->list(),
        ]);
    }

    public function edit(User $user, TelegramSubscriptionService $telegram): View
    {
        return view('telegram.form', $telegram->form($user));
    }

    public function update(TelegramSubscriptionRequest $request, User $user, TelegramSubscriptionService $telegram): RedirectResponse
    {
        try {
            $telegram->save($user, $request->validated());
        } catch (ValidationException $exception) {
            return redirect()
                ->route('users.index')
                ->withErrors($exception->errors());
        }

        return redirect()->route('users.index')->with('status', 'Telegram channel saved.');
    }

    public function test(User $user, TelegramReportService $reports): RedirectResponse
    {
        return $this->send(fn () => $reports->sendTest($user), 'Test message sent.');
    }

    public function report(User $user, TelegramReportService $reports): RedirectResponse
    {
        return $this->send(fn () => $reports->sendSummary($user), 'Summary sent.');
    }

    /**
     * @param  callable(): void  $delivery
     */
    private function send(callable $delivery, string $status): RedirectResponse
    {
        try {
            $delivery();
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (RuntimeException $exception) {
            return back()->withErrors(['telegram' => $exception->getMessage()]);
        }

        return back()->with('status', $status);
    }
}

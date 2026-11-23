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
        $telegram->save($user, $request->validated());

        return redirect()->route('telegram.index')->with('status', 'Canal Telegram guardado.');
    }

    public function test(User $user, TelegramReportService $reports): RedirectResponse
    {
        return $this->send(fn () => $reports->sendTest($user), 'Mensagem de teste enviada.');
    }

    public function report(User $user, TelegramReportService $reports): RedirectResponse
    {
        return $this->send(fn () => $reports->sendSummary($user), 'Resumo enviado.');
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

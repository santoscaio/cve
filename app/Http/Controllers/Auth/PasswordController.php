<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\PasswordUpdateRequest;
use App\Models\User;
use App\Service\Users\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function edit(Request $request, ?User $user = null): View
    {
        $account = $this->account($request, $user);

        return view('auth.password', [
            'account' => $account,
            'self' => $request->user()?->is($account) ?? false,
        ]);
    }

    public function update(PasswordUpdateRequest $request, UserService $users, ?User $user = null): RedirectResponse
    {
        $actor = $request->user();
        $account = $this->account($request, $user);

        if ($actor === null) {
            abort(403);
        }

        $validated = $request->validated();

        if ($actor->is($account)) {
            $users->changePassword($account, $validated['current_password'], $validated['password']);
        } else {
            $users->replacePassword($account, $validated['password']);
        }

        return redirect()
            ->route('users.password', $account)
            ->with('status', 'Password changed.');
    }

    private function account(Request $request, ?User $user): User
    {
        if ($user instanceof User) {
            return $user;
        }

        $account = $request->user();

        if ($account === null) {
            abort(403);
        }

        return $account;
    }
}

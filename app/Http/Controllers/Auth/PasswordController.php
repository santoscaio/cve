<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\PasswordUpdateRequest;
use App\Service\Users\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function edit(): View
    {
        return view('auth.password');
    }

    public function update(PasswordUpdateRequest $request, UserService $users): RedirectResponse
    {
        $user = $request->user();

        if ($user === null) {
            abort(403);
        }

        $validated = $request->validated();
        $users->changePassword($user, $validated['current_password'], $validated['password']);

        return redirect()->route('password.edit')->with('status', 'Senha alterada.');
    }
}

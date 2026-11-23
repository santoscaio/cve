<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserStoreRequest;
use App\Http\Requests\UserUpdateRequest;
use App\Models\User;
use App\Service\Users\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(UserService $users): View
    {
        return view('users.index', [
            'users' => $users->list(),
        ]);
    }

    public function create(): View
    {
        return view('users.form', [
            'account' => new User,
        ]);
    }

    public function store(UserStoreRequest $request, UserService $users): RedirectResponse
    {
        $users->create($request->validated());

        return redirect()->route('users.index')->with('status', 'Utilizador criado.');
    }

    public function edit(User $user): View
    {
        return view('users.form', [
            'account' => $user,
        ]);
    }

    public function update(UserUpdateRequest $request, User $user, UserService $users): RedirectResponse
    {
        $input = $request->validated();

        if ($request->user()?->is($user)) {
            unset($input['password']);
        }

        $users->update($user, $input);

        return redirect()->route('users.index')->with('status', 'Utilizador atualizado.');
    }

    public function destroy(Request $request, User $user, UserService $users): RedirectResponse
    {
        $actor = $request->user();

        if ($actor === null) {
            abort(403);
        }

        $users->delete($user, $actor);

        return redirect()->route('users.index')->with('status', 'Utilizador removido.');
    }
}

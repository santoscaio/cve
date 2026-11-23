<?php

namespace App\Service\Users;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UserService
{
    /**
     * @return Collection<int, User>
     */
    public function list(): Collection
    {
        return User::query()->orderBy('name')->orderBy('id')->get();
    }

    /**
     * @param  array{name: string, email: string, password: string}  $input
     */
    public function create(array $input): User
    {
        return User::query()->create([
            'name' => trim($input['name']),
            'email' => $this->email($input['email']),
            'password' => $input['password'],
        ]);
    }

    /**
     * @param  array{name: string, email: string, password?: string|null}  $input
     */
    public function update(User $user, array $input): User
    {
        $user->name = trim($input['name']);
        $user->email = $this->email($input['email']);

        if (isset($input['password']) && $input['password'] !== '') {
            $user->password = $input['password'];
        }

        $user->save();

        return $user;
    }

    public function delete(User $user, User $actor): void
    {
        if ($user->is($actor)) {
            throw ValidationException::withMessages([
                'user' => 'Não pode remover a própria conta.',
            ]);
        }

        if (User::query()->count() <= 1) {
            throw ValidationException::withMessages([
                'user' => 'Tem de permanecer pelo menos um utilizador.',
            ]);
        }

        $user->delete();
    }

    public function changePassword(User $user, string $current, string $next): void
    {
        if (! Hash::check($current, (string) $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'A senha atual não confere.',
            ]);
        }

        $user->password = $next;
        $user->save();
    }

    private function email(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}

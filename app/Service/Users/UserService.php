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
     * @param  array{name: string, email: string, password: string, portuguese?: bool|int|string}  $input
     */
    public function create(array $input): User
    {
        return User::query()->create([
            'name' => trim($input['name']),
            'email' => $this->email($input['email']),
            'password' => $input['password'],
            'portuguese' => $this->portuguese($input),
        ]);
    }

    /**
     * @param  array{name: string, email: string, password?: string|null, portuguese?: bool|int|string}  $input
     */
    public function update(User $user, array $input): User
    {
        $user->name = trim($input['name']);
        $user->email = $this->email($input['email']);
        $user->portuguese = $this->portuguese($input);

        if (isset($input['password']) && $input['password'] !== '') {
            $user->password = $input['password'];
        }

        $user->save();

        return $user;
    }

    public function delete(User $user, User $actor, string $confirmation): void
    {
        if ($user->is($actor)) {
            throw ValidationException::withMessages([
                'user' => 'You cannot remove your own account.',
            ]);
        }

        if (mb_strtolower(trim($confirmation)) !== $user->email) {
            throw ValidationException::withMessages([
                'email' => 'Type the user email to confirm the removal.',
            ]);
        }

        if (User::query()->count() <= 1) {
            throw ValidationException::withMessages([
                'user' => 'At least one user must remain.',
            ]);
        }

        $user->delete();
    }

    public function changePassword(User $user, string $current, string $next): void
    {
        if (! Hash::check($current, (string) $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'The current password does not match.',
            ]);
        }

        $user->password = $next;
        $user->save();
    }

    public function replacePassword(User $user, string $next): void
    {
        $user->password = $next;
        $user->save();
    }

    private function email(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function portuguese(array $input): bool
    {
        return filter_var($input['portuguese'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }
}

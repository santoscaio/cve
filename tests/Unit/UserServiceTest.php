<?php

namespace Tests\Unit;

use App\Models\User;
use App\Service\Users\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class UserServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_updates_and_changes_a_password(): void
    {
        $service = app(UserService::class);
        $user = $service->create([
            'name' => 'Ana',
            'email' => 'Ana@Example.com',
            'password' => 'original-password',
            'portuguese' => '1',
        ]);

        $this->assertSame('ana@example.com', $user->email);
        $this->assertTrue(Hash::check('original-password', (string) $user->password));
        $this->assertTrue($user->portuguese);

        $service->update($user, [
            'name' => 'Ana Costa',
            'email' => 'ana@example.com',
            'password' => 'reset-password',
            'portuguese' => '0',
        ]);

        $this->assertTrue(Hash::check('reset-password', (string) $user->fresh()->password));
        $this->assertFalse($user->fresh()->portuguese);

        $service->changePassword($user->fresh(), 'reset-password', 'chosen-password');
        $service->replacePassword($user->fresh(), 'replaced-password');

        $this->assertTrue(Hash::check('replaced-password', (string) $user->fresh()->password));
    }

    public function test_it_rejects_a_wrong_current_password_and_self_removal(): void
    {
        $service = app(UserService::class);
        $user = User::factory()->create();
        $other = User::factory()->create();

        try {
            $service->changePassword($user, 'not-the-password', 'another-password');
            $this->fail('A wrong password was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('current_password', $exception->errors());
        }

        try {
            $service->delete($user, $user, $user->email);
            $this->fail('The user removed their own account.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('user', $exception->errors());
        }

        try {
            $service->delete($other, $user, 'wrong@example.com');
            $this->fail('A removal without the account email was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('email', $exception->errors());
        }

        $this->assertModelExists($other);
        $service->delete($other, $user, $other->email);

        $this->assertModelMissing($other);
    }
}

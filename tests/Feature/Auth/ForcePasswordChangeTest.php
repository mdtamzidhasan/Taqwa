<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ForcePasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_change_a_forced_temporary_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('temporary123'),
            'must_change_password' => true,
        ]);

        $response = $this->actingAs($user)->put(route('password.force-change.update'), [
            'current_password' => 'temporary123',
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));

        $user->refresh();

        $this->assertFalse($user->must_change_password);
        $this->assertTrue(Hash::check('new-secure-password', $user->password));
    }

    public function test_current_temporary_password_must_be_correct(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('temporary123'),
            'must_change_password' => true,
        ]);

        $response = $this->actingAs($user)->put(route('password.force-change.update'), [
            'current_password' => 'wrong-temporary',
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ]);

        $response->assertSessionHasErrors('current_password');
        $this->assertTrue($user->fresh()->must_change_password);
    }
}

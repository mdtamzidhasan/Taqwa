<?php

namespace Tests\Feature;

use App\Enums\UserStatus;
use App\Models\MemberProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
                'current_password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertSoftDeleted($user);
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    public function test_member_can_update_all_personal_professional_and_postal_information(): void
    {
        $user = User::factory()->create();
        $profile = [
            'full_name_bn' => 'মেহেদী হাসান',
            'date_of_birth' => '1990-05-01',
            'gender' => 'male',
            'occupation' => 'Engineer',
            'position' => 'Engineering Manager',
            'company' => 'Example Company',
            'website' => 'https://example.com',
            'bio' => 'I would like to help with education programs.',
            'present_address' => 'House 10, Road 2',
            'permanent_address' => 'Village, Post Office',
            'city' => 'Dhaka',
            'district' => 'Dhaka',
            'postal_code' => '0123',
            'country' => 'Bangladesh',
            'emergency_contact_name' => 'Emergency Contact',
            'emergency_contact_phone' => '+8801712345678',
            'identity_document_type' => 'passport',
            'identity_document_number' => 'AB1234567',
        ];

        $this->actingAs($user)->patch('/profile', [
            'name' => 'Updated Member',
            'phone' => '+8801712345678',
            'email' => 'MEMBER@EXAMPLE.COM',
            'current_password' => 'password',
            'preferred_locale' => 'en',
            ...$profile,
        ])->assertSessionHasNoErrors()->assertSessionHas('locale', 'en')
            ->assertSessionHas('status', 'profile-updated')->assertRedirect('/profile');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'phone' => '01712345678', 'email' => 'member@example.com', 'preferred_locale' => 'en']);
        $stored = $user->fresh()->memberProfile;
        foreach ($profile as $field => $value) {
            $actual = $stored->{$field};
            if ($actual instanceof \BackedEnum) {
                $actual = $actual->value;
            }
            if ($field === 'date_of_birth') {
                $actual = $actual->toDateString();
            }
            $this->assertSame($value, $actual, $field);
        }
        $this->actingAs($user)->get('/profile')->assertOk()
            ->assertSee('Engineering Manager')->assertSee('Example Company')->assertSee('0123');
    }

    public function test_updating_existing_profile_preserves_details_not_submitted(): void
    {
        $user = User::factory()->create();
        MemberProfile::factory()->for($user)->create(['company' => 'Existing Company', 'position' => 'Teacher']);

        $this->actingAs($user)->patch('/profile', ['name' => $user->name, 'position' => 'Head Teacher'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('member_profiles', 1);
        $this->assertDatabaseHas('member_profiles', ['user_id' => $user->id, 'company' => 'Existing Company', 'position' => 'Head Teacher']);
    }

    public function test_phone_only_member_can_save_without_an_email_and_clear_optional_details(): void
    {
        $user = User::factory()->create(['email' => null]);
        MemberProfile::factory()->for($user)->create(['position' => 'Manager', 'company' => 'Example']);

        $this->actingAs($user)->patch('/profile', ['name' => $user->name, 'phone' => $user->phone, 'email' => '', 'position' => '', 'company' => ''])
            ->assertSessionHasNoErrors();

        $this->assertNull($user->fresh()->email);
        $this->assertNull($user->fresh()->memberProfile->position);
        $this->assertNull($user->fresh()->memberProfile->company);
    }

    public function test_normalized_phone_and_email_must_be_unique(): void
    {
        $other = User::factory()->create(['phone' => '01712345678', 'email' => 'taken@example.com']);
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', ['name' => 'Changed', 'phone' => '+8801712345678', 'email' => 'TAKEN@EXAMPLE.COM'])
            ->assertSessionHasErrors(['phone', 'email']);

        $this->assertSame($user->name, $user->fresh()->name);
    }

    public function test_phone_verification_is_reset_only_when_phone_changes(): void
    {
        $user = User::factory()->create(['phone' => '01712345678', 'phone_verified_at' => now()]);

        $this->actingAs($user)->patch('/profile', ['name' => $user->name, 'phone' => '+8801712345678'])->assertSessionHasNoErrors();
        $this->assertNotNull($user->fresh()->phone_verified_at);

        $this->actingAs($user)->patch('/profile', ['name' => $user->name, 'phone' => '01812345678', 'current_password' => 'password'])->assertSessionHasNoErrors();
        $this->assertNull($user->fresh()->phone_verified_at);
    }

    public function test_invalid_profile_information_is_rejected_without_saving_account_changes(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', [
            'name' => 'Should not save',
            'phone' => 'invalid',
            'preferred_locale' => 'invalid',
            'date_of_birth' => now()->addDay()->toDateString(),
            'gender' => 'invalid',
            'position' => str_repeat('a', 256),
            'website' => 'javascript:alert(1)',
            'bio' => str_repeat('a', 2001),
            'postal_code' => str_repeat('1', 21),
            'identity_document_type' => 'passport',
        ])->assertSessionHasErrors(['phone', 'preferred_locale', 'date_of_birth', 'gender', 'position', 'website', 'bio', 'postal_code', 'identity_document_number']);

        $this->assertSame($user->name, $user->fresh()->name);
        $this->assertDatabaseCount('member_profiles', 0);
    }

    public function test_profile_updates_cannot_change_other_members_or_administrative_fields(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $otherProfile = MemberProfile::factory()->for($other)->create(['company' => 'Unchanged']);

        $this->actingAs($user)->patch('/profile', [
            'name' => $user->name,
            'user_id' => $other->id,
            'id' => $otherProfile->id,
            'status' => 'suspended',
            'member_code' => 'FAKE-CODE',
            'roles' => ['Super Admin'],
            'approved_at' => null,
            'company' => 'My Company',
        ])->assertSessionHasNoErrors();

        $this->assertSame(UserStatus::Active, $user->fresh()->status);
        $this->assertSame($user->member_code, $user->fresh()->member_code);
        $this->assertNotNull($user->fresh()->approved_at);
        $this->assertCount(0, $user->fresh()->roles);
        $this->assertSame('Unchanged', $otherProfile->fresh()->company);
        $this->assertDatabaseHas('member_profiles', ['user_id' => $user->id, 'company' => 'My Company']);
    }

    public function test_account_only_update_does_not_create_an_empty_member_profile(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->patch('/profile', ['name' => $user->name, 'position' => '', 'company' => ''])->assertSessionHasNoErrors();
        $this->assertNull($user->fresh()->memberProfile);
    }

    public function test_guests_cannot_update_a_member_profile(): void
    {
        $this->patch('/profile', ['name' => 'Guest', 'company' => 'Example'])->assertRedirect('/login');
        $this->assertDatabaseCount('member_profiles', 0);
    }
}

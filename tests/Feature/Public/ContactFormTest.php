<?php

namespace Tests\Feature\Public;

use App\Models\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    protected function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Rahim Uddin',
            'email' => 'rahim@example.com',
            'phone' => null,
            'subject' => 'A question about donations',
            'message' => 'I would like to know how to donate to the emergency relief fund.',
            'website' => '',
            'form_rendered_at' => Crypt::encryptString((string) now()->subSeconds(10)->timestamp),
        ], $overrides);
    }

    public function test_valid_submission_creates_a_contact_message(): void
    {
        $response = $this->post(route('contact.store'), $this->validPayload());

        $response->assertRedirect(route('contact'));
        $this->assertDatabaseHas('contact_messages', [
            'name' => 'Rahim Uddin',
            'email' => 'rahim@example.com',
        ]);
    }

    public function test_message_is_required(): void
    {
        $response = $this->post(route('contact.store'), $this->validPayload(['message' => '']));

        $response->assertSessionHasErrors('message');
        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_at_least_one_contact_method_is_required(): void
    {
        $response = $this->post(route('contact.store'), $this->validPayload(['email' => null, 'phone' => null]));

        $response->assertSessionHasErrors('email');
        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_filling_the_honeypot_field_rejects_the_submission(): void
    {
        $response = $this->post(route('contact.store'), $this->validPayload(['website' => 'http://spam.example']));

        $response->assertSessionHasErrors('website');
        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_submitting_too_quickly_after_render_is_rejected_as_likely_automated(): void
    {
        $response = $this->post(route('contact.store'), $this->validPayload([
            'form_rendered_at' => Crypt::encryptString((string) now()->timestamp),
        ]));

        $response->assertSessionHasErrors('form_rendered_at');
        $this->assertDatabaseCount('contact_messages', 0);
    }
}

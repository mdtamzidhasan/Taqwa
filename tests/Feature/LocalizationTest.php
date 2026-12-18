<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Lang;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_bangla_translations_keep_every_placeholder(): void
    {
        $translations = json_decode(file_get_contents(lang_path('bn.json')), true, flags: JSON_THROW_ON_ERROR);

        foreach ($translations as $english => $bangla) {
            preg_match_all('/:[a-z_]+/', $english, $expected);
            preg_match_all('/:[a-z_]+/', $bangla, $actual);

            $this->assertEqualsCanonicalizing(
                array_unique($expected[0]),
                array_unique($actual[0]),
                "Placeholders differ for \"{$english}\"",
            );
            $this->assertSame(substr_count($english, '|'), substr_count($bangla, '|'), "Plural forms differ for \"{$english}\"");
        }
    }

    public function test_bangla_and_english_key_files_have_the_same_keys(): void
    {
        foreach (glob(lang_path('en').'/*.php') as $file) {
            $name = basename($file, '.php');
            $english = array_keys(Arr::dot(require $file));
            $bangla = array_keys(Arr::dot(require lang_path("bn/{$name}.php")));

            $this->assertSame([], array_values(array_diff($english, $bangla)), "lang/bn/{$name}.php is missing keys");
        }
    }

    public function test_member_dashboard_renders_in_bangla(): void
    {
        $this->actingAs(User::factory()->create())
            ->withSession(['locale' => 'bn'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('অনুদানের ইতিহাস')
            ->assertSee('দ্রুত কাজ')
            ->assertSee('প্রথম অনুদান দিন')
            ->assertDontSee('Quick actions');
    }

    public function test_admin_dashboard_renders_in_bangla(): void
    {
        foreach (['dashboard.view', 'donation.view'] as $name) {
            Permission::findOrCreate($name, 'web');
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $admin = User::factory()->create();
        $admin->givePermissionTo(['dashboard.view', 'donation.view']);

        $this->actingAs($admin)
            ->withSession(['locale' => 'bn'])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('সব কাজ সম্পন্ন')
            ->assertSee('মাসিক অনুদান')
            ->assertSee('শীর্ষ দাতা')
            ->assertDontSee('All caught up');
    }

    public function test_form_placeholders_are_shown_in_the_visitors_language(): void
    {
        $this->withSession(['locale' => 'bn'])
            ->get(route('membership.create'))
            ->assertOk()
            ->assertSee('placeholder="আপনার পুরো নাম"', false)
            ->assertSee('placeholder="কমপক্ষে ৮ অক্ষর"', false);

        $this->withSession(['locale' => 'bn'])
            ->get(route('contact'))
            ->assertSee('placeholder="আপনার বার্তা এখানে লিখুন"', false);

        $this->withSession(['locale' => 'en'])
            ->get(route('contact'))
            ->assertSee('placeholder="Write your message here"', false);
    }

    public function test_status_names_are_translated(): void
    {
        app()->setLocale('bn');

        $this->assertSame('পরিশোধিত', __(ucfirst('paid')));
        $this->assertSame('পর্যালোচনাধীন', __(ucfirst(str_replace('_', ' ', 'under_review'))));
        $this->assertSame('জন্ম নিবন্ধন সনদ', __(str('birth_certificate')->replace('_', ' ')->title()->toString()));
    }

    public function test_validation_errors_use_bangla_field_names(): void
    {
        app()->setLocale('bn');

        $errors = validator(['donor_phone' => ''], ['donor_phone' => 'required'])->errors();

        $this->assertSame('দাতার ফোন নম্বর আবশ্যক।', $errors->first('donor_phone'));
        $this->assertTrue(Lang::has('validation.attributes.donation_month', 'bn'));
    }
}

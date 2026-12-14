<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * The first login of a new site is made in the browser, and only the first.
 */
class SetupTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function account(array $changes = []): array
    {
        return $changes + [
            'name' => 'Kim Owner',
            'email' => 'kim@example.com',
            'timezone' => 'Australia/Perth',
            'password' => 'a-good-password',
            'password_confirmation' => 'a-good-password',
        ];
    }

    public function test_the_login_page_of_a_site_with_no_login_goes_to_setup(): void
    {
        $this->get('/login')->assertRedirect(route('setup'));

        $this->get('/setup')
            ->assertOk()
            ->assertSee('account-pages', false)
            ->assertSee('action="'.route('setup').'"', false)
            ->assertSee('<option value="Australia/Melbourne" selected>', false);
    }

    public function test_setup_makes_the_login_and_signs_it_in(): void
    {
        $this->post('/setup', $this->account(['email' => ' Kim@Example.COM ']))->assertRedirect(route('dashboard'));

        $user = User::sole();
        $this->assertSame(['Kim Owner', 'kim@example.com', 'Australia/Perth'], [$user->name, $user->email, $user->timezone]);
        $this->assertTrue(Hash::check('a-good-password', $user->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_what_is_wrong_is_said_and_no_login_is_made(): void
    {
        $this->from('/setup')
            ->post('/setup', $this->account(['name' => '', 'email' => 'not-an-email', 'timezone' => 'Mars/Base', 'password_confirmation' => 'different']))
            ->assertRedirect('/setup')
            ->assertSessionHasErrors(['name', 'email', 'timezone', 'password']);

        $this->assertSame(0, User::count());
        $this->assertGuest();
    }

    public function test_setup_is_gone_once_there_is_a_login(): void
    {
        $user = User::factory()->create();

        $this->get('/login')->assertOk();
        $this->get('/setup')->assertNotFound();
        $this->post('/setup', $this->account())->assertNotFound();
        $this->actingAs($user)->get('/setup')->assertNotFound();

        $this->assertSame(1, User::count());
    }

    public function test_a_login_made_at_the_same_moment_is_not_joined_by_a_second(): void
    {
        // Another visitor's account lands after this request has checked that there is none.
        User::creating(function (User $user) {
            if ($user->email === 'kim@example.com') {
                User::factory()->create(['email' => 'first@example.com']);
            }
        });

        $this->post('/setup', $this->account())->assertNotFound();

        $this->assertSame(0, User::where('email', 'kim@example.com')->count());
        $this->assertGuest();
    }
}

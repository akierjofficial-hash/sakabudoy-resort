<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalStaffSignInTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_owner_can_sign_in_and_create_a_manager(): void
    {
        config(['app.env' => 'local']);
        $password = 'local-test-password';
        $email = 'owner@example.test';

        $this->artisan('resort:bootstrap-owner', ['email' => $email, '--local' => true])
            ->expectsQuestion('Choose a password (at least 12 characters, at most 72 bytes)', $password)
            ->expectsQuestion('Confirm the password', $password)
            ->assertSuccessful();
        $this->get(route('login'))->assertOk()->assertSee('Staff sign in');
        $this->post(route('login.staff'), ['email' => $email, 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post(route('login.staff'), ['email' => $email, 'password' => $password])
            ->assertRedirect(route('staff.bookings.index'));
        $this->assertAuthenticatedAs(User::where('role', User::OWNER)->sole());
        $this->get(route('staff.access'))->assertOk()->assertSee('Add Manager account');

        $this->post(route('staff.managers.local.store'), [
            'name' => 'Local Manager', 'email' => 'manager@example.test',
            'password' => $password, 'password_confirmation' => $password, 'role' => User::OWNER,
        ])->assertRedirect(route('staff.access'));
        $this->post(route('logout'));
        $this->post(route('login.staff'), ['email' => 'manager@example.test', 'password' => $password])
            ->assertRedirect(route('staff.bookings.index'));
        $this->assertAuthenticatedAs(User::where('role', User::MANAGER)->sole());
        $this->get(route('staff.bookings.index'))->assertOk()->assertDontSee('Add Manager account');
        $this->get(route('staff.access'))->assertForbidden();
        $this->post(route('staff.managers.local.store'))->assertForbidden();
    }

    public function test_local_login_rejects_guests_and_is_disabled_outside_local_mode(): void
    {
        config(['app.env' => 'local']);
        $password = 'local-test-password';
        $guest = User::factory()->create(['password' => $password]);
        $this->post(route('login.staff'), ['email' => $guest->email, 'password' => $password])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        config(['app.env' => 'production']);
        $this->get(route('login'))->assertOk()->assertDontSee('Staff sign in');
        $this->post(route('login.staff'), ['email' => $guest->email, 'password' => $password])->assertNotFound();
    }

    public function test_production_owner_can_use_opt_in_password_login(): void
    {
        config(['app.env' => 'production', 'resort.staff_password_login' => true]);
        $email = 'owner@example.test';
        $password = 'test-owner-password';

        $this->artisan('resort:bootstrap-owner', ['email' => $email, '--password' => true])
            ->expectsQuestion('Choose a password (at least 12 characters, at most 72 bytes)', $password)
            ->expectsQuestion('Confirm the password', $password)
            ->assertSuccessful();
        $this->get(route('login'))->assertOk()->assertSee('Staff sign in');
        $this->post(route('login.staff'), ['email' => $email, 'password' => $password])
            ->assertRedirect(route('staff.bookings.index'));
        config(['services.google.client_id' => null]);
        $this->get(route('staff.access'))->assertOk()->assertSee('Add Manager account')->assertDontSee('Grant Manager access');

        $managerEmail = 'manager@example.test';
        $this->post(route('staff.managers.local.store'), [
            'name' => 'Resort Manager', 'email' => $managerEmail,
            'password' => $password, 'password_confirmation' => $password,
        ])->assertRedirect(route('staff.access'))->assertSessionHasNoErrors();
        $this->post(route('logout'));
        $this->post(route('login.staff'), ['email' => $managerEmail, 'password' => $password])
            ->assertRedirect(route('staff.bookings.index'));
        $this->assertAuthenticatedAs(User::where('role', User::MANAGER)->sole());
        $this->post(route('staff.managers.local.store'))->assertForbidden();
    }
}

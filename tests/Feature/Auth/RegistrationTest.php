<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered_with_only_public_roles(): void
    {
        $response = $this->get('/register');

        $response->assertOk()
            ->assertSee('value="student"', false)
            ->assertSee('value="parent"', false)
            ->assertSee('value="alumni"', false)
            ->assertDontSee('value="teacher"', false)
            ->assertSee('Teacher / Faculty accounts are issued separately', false);
    }

    public function test_new_users_default_to_student_when_role_is_omitted(): void
    {
        $response = $this->post('/register', [
            'name' => 'Default Student',
            'email' => 'default-student@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('home', absolute: false));
        $this->assertDatabaseHas('users', [
            'email' => 'default-student@example.com',
            'role' => 'student',
        ]);
    }

    public function test_public_registration_persists_parent_role(): void
    {
        $response = $this->post('/register', [
            'name' => 'Parent Account',
            'email' => 'parent-registration@example.com',
            'role' => 'parent',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('home', absolute: false));
        $this->assertDatabaseHas('users', [
            'email' => 'parent-registration@example.com',
            'role' => 'parent',
        ]);
    }

    public function test_public_registration_persists_alumni_role(): void
    {
        $response = $this->post('/register', [
            'name' => 'Alumni Account',
            'email' => 'alumni-registration@example.com',
            'role' => 'alumni',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('home', absolute: false));
        $this->assertDatabaseHas('users', [
            'email' => 'alumni-registration@example.com',
            'role' => 'alumni',
        ]);
    }

    public function test_public_registration_rejects_teacher_role_assignment(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Unverified Teacher',
            'email' => 'unverified-teacher@example.com',
            'role' => 'teacher',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertRedirect('/register')
            ->assertSessionHasErrors('role');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', [
            'email' => 'unverified-teacher@example.com',
        ]);
    }

    public function test_public_registration_rejects_staff_and_admin_roles(): void
    {
        foreach (['records', 'accounting', 'cashier', 'admin'] as $role) {
            $email = $role . '-self-registration@example.com';

            $response = $this->from('/register')->post('/register', [
                'name' => 'Unverified ' . ucfirst($role),
                'email' => $email,
                'role' => $role,
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

            $response->assertRedirect('/register')
                ->assertSessionHasErrors('role');

            $this->assertDatabaseMissing('users', ['email' => $email]);
            $this->assertGuest();
        }
    }
}
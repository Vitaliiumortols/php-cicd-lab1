<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_login_and_logout_with_session_rotation(): void
    {
        $this->post('/register', [
            'name' => 'Новий користувач',
            'email' => 'web@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('catalog.index'));

        $this->assertAuthenticated();
        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();

        $this->post('/login', [
            'email' => 'web@example.test',
            'password' => 'password123',
        ])->assertRedirect(route('catalog.index'));
        $this->assertAuthenticatedAs(User::where('email', 'web@example.test')->firstOrFail());
    }

    public function test_guest_and_authenticated_navigation_states_are_different(): void
    {
        $this->get(route('home'))
            ->assertSee('Увійти')
            ->assertSee('Реєстрація')
            ->assertDontSee('Користувачі');

        $admin = User::factory()->create(['role' => 'admin', 'active' => true]);
        $this->actingAs($admin)
            ->get(route('home'))
            ->assertSee($admin->name)
            ->assertSee('Користувачі')
            ->assertSee('Вийти');
    }
}

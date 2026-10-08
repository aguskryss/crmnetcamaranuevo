<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OnlineUsersSidebarTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_see_recently_active_users_in_sidebar(): void
    {
        $admin = User::factory()->create([
            'name' => 'Administrador',
            'role' => 'admin',
            'is_active' => true,
        ]);

        User::factory()->create([
            'name' => 'Moises Torres',
            'is_active' => true,
            'last_seen_at' => now()->subMinutes(1),
        ]);

        User::factory()->create([
            'name' => 'Usuario Viejo',
            'is_active' => true,
            'last_seen_at' => now()->subMinutes(20),
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('En l&iacute;nea ahora', false);
        $response->assertSee('Administrador');
        $response->assertSee('Moises Torres');
        $response->assertDontSee('Usuario Viejo');
    }

    public function test_regular_user_cannot_see_online_users_sidebar(): void
    {
        $user = User::factory()->create([
            'name' => 'Usuario',
            'role' => 'usuario',
            'is_active' => true,
        ]);

        User::factory()->create([
            'name' => 'Moises Torres',
            'is_active' => true,
            'last_seen_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertDontSee('En l&iacute;nea ahora', false);
        $response->assertDontSee('Moises Torres');
    }

    public function test_admin_can_refresh_online_users_panel(): void
    {
        $admin = User::factory()->create([
            'name' => 'Administrador',
            'role' => 'admin',
            'is_active' => true,
        ]);

        User::factory()->create([
            'name' => 'Moises Torres',
            'is_active' => true,
            'last_seen_at' => now(),
        ]);

        $response = $this->actingAs($admin)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('online-users.index'));

        $response->assertOk();
        $response->assertSee('sidebarOnlineUsers');
        $response->assertSee('Moises Torres');
    }

    public function test_user_is_removed_from_online_list_when_marked_offline(): void
    {
        $admin = User::factory()->create([
            'name' => 'Administrador',
            'role' => 'admin',
            'is_active' => true,
            'last_seen_at' => now(),
        ]);

        $response = $this->actingAs($admin)->post(route('online-users.offline'));

        $response->assertNoContent();
        $this->assertNull($admin->fresh()->last_seen_at);
    }
}

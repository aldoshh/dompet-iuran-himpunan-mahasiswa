<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_admin_login_from_root(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_guest_cannot_access_ketua_dashboard(): void
    {
        $this->get('/dashboard/ketua')->assertRedirect(route('login'));
    }

    public function test_guest_cannot_access_anggota_dashboard(): void
    {
        $this->get('/dashboard/anggota')->assertRedirect(route('login.member'));
    }

    public function test_ketua_user_can_access_ketua_dashboard(): void
    {
        $ketua = User::factory()->ketua()->create();

        $this->actingAs($ketua, 'admin')->get('/dashboard/ketua')->assertOk();
    }

    public function test_admin_user_can_access_ketua_dashboard(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin, 'admin')->get('/dashboard/ketua')->assertOk();
    }

    public function test_admin_user_cannot_access_anggota_dashboard(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin, 'admin')
            ->get('/dashboard/anggota')
            ->assertRedirect(route('login.member'));
    }

    public function test_member_can_access_anggota_dashboard(): void
    {
        $member = Member::factory()->create();

        $this->actingAs($member, 'member')->get('/dashboard/anggota')->assertOk();
    }

    public function test_member_cannot_access_ketua_dashboard(): void
    {
        $member = Member::factory()->create();

        $this->actingAs($member, 'member')
            ->get('/dashboard/ketua')
            ->assertRedirect(route('login'));
    }

    public function test_dashboard_redirects_admin_to_ketua_dashboard(): void
    {
        $ketua = User::factory()->ketua()->create();

        $this->actingAs($ketua, 'admin')->get('/dashboard')->assertRedirect(route('dashboard.ketua'));
    }

    public function test_dashboard_redirects_member_to_anggota_dashboard(): void
    {
        $member = Member::factory()->create();

        $this->actingAs($member, 'member')->get('/dashboard')->assertRedirect(route('dashboard.anggota'));
    }

    public function test_dashboard_redirects_guest_to_admin_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }
}

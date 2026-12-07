<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacTest extends TestCase {
    use RefreshDatabase;

    private function user(string $role): User { return User::factory()->create(['role' => $role]); }

    public function test_guest_diarahkan_ke_login(): void {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/admin/users')->assertRedirect('/login');
    }

    public function test_login_berhasil_dan_gagal(): void {
        $u = $this->user('penilai');
        $this->post('/login', ['email' => $u->email, 'password' => 'password'])->assertRedirect('/dashboard');
        $this->post('/logout');
        $this->post('/login', ['email' => $u->email, 'password' => 'salah'])->assertSessionHasErrors('email');
    }

    public function test_hanya_admin_boleh_kelola_user(): void {
        $this->actingAs($this->user('admin'))->get('/admin/users')->assertOk();
        $this->actingAs($this->user('penilai'))->get('/admin/users')->assertForbidden();
        $this->actingAs($this->user('pimpinan'))->get('/admin/users')->assertForbidden();
    }

    public function test_dashboard_sesuai_role(): void {
        foreach (['admin', 'penilai', 'pimpinan'] as $r) {
            $this->actingAs($this->user($r))->get('/dashboard')->assertOk()->assertSee('Dashboard '.ucfirst($r));
        }
    }

    public function test_admin_membuat_user_dengan_password_ter_hash(): void {
        $this->actingAs($this->user('admin'))->post('/admin/users', [
            'name' => 'Budi', 'email' => 'budi@x.test', 'role' => 'penilai',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/admin/users');
        $this->assertNotSame('rahasia123', User::where('email', 'budi@x.test')->value('password'));
    }

    public function test_admin_tidak_bisa_hapus_diri_sendiri(): void {
        $admin = $this->user('admin');
        $this->actingAs($admin)->delete("/admin/users/{$admin->id}")->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_terakhir_tidak_bisa_diturunkan_role(): void {
        $admin = $this->user('admin');
        $this->actingAs($admin)->put("/admin/users/{$admin->id}", [
            'name' => $admin->name, 'email' => $admin->email, 'role' => 'penilai',
        ])->assertSessionHasErrors('role');
    }
}

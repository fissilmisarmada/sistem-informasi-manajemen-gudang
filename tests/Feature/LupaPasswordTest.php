<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class LupaPasswordTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::create([
            'name' => 'Admin Lupa',
            'email' => 'lupa@contoh.id',
            'password' => 'password-lama',
            'role' => 'admin',
        ]);
    }

    public function test_email_terdaftar_menerima_tautan_reset(): void
    {
        Notification::fake();
        $user = $this->user();

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('status', 'Tautan reset password telah dikirim ke email Anda.');

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notif) use ($user) {
            $url = $notif->toMail($user)->actionUrl;

            return str_contains($url, route('password.reset', ['token' => $notif->token]))
                && str_contains($url, 'email=' . urlencode($user->email));
        });
    }

    public function test_email_tidak_terdaftar_tidak_mengirim_apa_pun(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => 'tidak-ada@contoh.id'])
            ->assertSessionHasErrors('email');

        Notification::assertNothingSent();
        $this->assertSame(0, DB::table('password_reset_tokens')->count());
    }

    public function test_kirim_ulang_dalam_60_detik_dilaporkan_sebagai_throttle(): void
    {
        Notification::fake();
        $user = $this->user();

        $this->post(route('password.email'), ['email' => $user->email]);
        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHasErrors(['email' => 'Tautan baru saja dikirim. Tunggu sekitar 1 menit sebelum meminta lagi.']);
    }

    public function test_reset_password_dengan_token_valid_lalu_bisa_login(): void
    {
        $user = $this->user();
        $token = Password::createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee('Buat Password Baru');

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('password-baru-123', $user->refresh()->password));
        $this->assertSame(0, DB::table('password_reset_tokens')->count(), 'token harus terpakai/hangus');

        $this->post(route('login.perform'), ['email' => $user->email, 'password' => 'password-baru-123'])
            ->assertRedirect(route('dashboard.admin'));
    }

    public function test_token_salah_ditolak_dan_password_tidak_berubah(): void
    {
        $user = $this->user();
        Password::createToken($user);

        $this->post(route('password.update'), [
            'token' => 'token-palsu',
            'email' => $user->email,
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password-lama', $user->refresh()->password));
    }
}

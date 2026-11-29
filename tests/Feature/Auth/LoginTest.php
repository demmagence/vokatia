<?php

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\RateLimiter;

it('menampilkan halaman login beserta tombol Quick Login saat mode demo aktif', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('1-Click Demo Quick Login')
        ->assertSee('Mentor Industri');
});

it('mengarahkan setiap peran ke beranda masing-masing setelah login', function (UserRole $role, string $home) {
    $user = User::factory()->create(['role' => $role, 'email' => "{$role->value}@contoh.test"]);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route($home));

    $this->assertAuthenticatedAs($user);
})->with([
    [UserRole::Admin, 'admin.dashboard'],
    [UserRole::Teacher, 'teacher.dashboard'],
    [UserRole::Mentor, 'mentor.dashboard'],
    [UserRole::Student, 'student.home'],
]);

it('menolak kata sandi yang salah', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'salah-sandi'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('mengunci login setelah 5 percobaan gagal (anti brute-force)', function () {
    $user = User::factory()->create();
    RateLimiter::clear(strtolower($user->email).'|127.0.0.1');

    foreach (range(1, 5) as $attempt) {
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'salah']);
    }

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    // Sisa detik penguncian dapat berbeda 1 detik antar eksekusi, sehingga hanya awal pesan yang diperiksa.
    expect(session('errors')->first('email'))->toStartWith('Terlalu banyak percobaan login');

    $this->assertGuest();
});

it('meregenerasi session ID saat login untuk mencegah session fixation', function () {
    $user = User::factory()->create();
    $this->startSession();
    $before = session()->getId();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    expect(session()->getId())->not->toBe($before);
});

it('login 1-klik demo masuk sebagai akun representatif peran', function () {
    User::factory()->mentor()->create(['email' => 'mentor@vokatia.test']);

    $this->post(route('demo.login', 'mentor'))->assertRedirect(route('mentor.dashboard'));

    expect(auth()->user()->email)->toBe('mentor@vokatia.test');
});

it('menonaktifkan login demo ketika APP_DEMO=false', function () {
    config(['vokatia.demo_mode' => false]);
    User::factory()->admin()->create(['email' => 'admin@vokatia.test']);

    $this->post(route('demo.login', 'admin'))->assertNotFound();
    $this->assertGuest();
});

it('logout menginvalidasi session', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

it('memiliki akun demo untuk setiap peran di seeder', function () {
    $emails = [...array_column(UserSeeder::TEACHERS, 1), ...array_column(UserSeeder::MENTORS, 1)];

    expect($emails)->toContain('guru@vokatia.test', 'mentor@vokatia.test')
        ->and(config('vokatia.demo_accounts'))->toHaveKeys(['admin', 'teacher', 'mentor', 'student']);
});

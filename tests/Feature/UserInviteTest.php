<?php

namespace Tests\Feature;

use App\Actions\SendAdminInvite;
use App\Enums\UserRole;
use App\Filament\Pages\Auth\AcceptInviteOrResetPassword;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\User;
use App\Notifications\AdminInviteNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class UserInviteTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_user_has_a_random_password_and_cannot_login_before_setting_one(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Nhân viên mới', 'email' => 'moi@example.com', 'role' => UserRole::Editor])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::query()->where('email', 'moi@example.com')->first();

        $this->assertNotNull($user);
        $this->assertNotEmpty($user->password);
        $this->assertFalse(Auth::attempt(['email' => 'moi@example.com', 'password' => 'password']));
        $this->assertFalse(Auth::attempt(['email' => 'moi@example.com', 'password' => '']));
    }

    public function test_creating_a_user_sends_an_invite_email(): void
    {
        Notification::fake();
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Nhân viên mới', 'email' => 'moi@example.com', 'role' => UserRole::Editor])
            ->call('create');

        $user = User::query()->where('email', 'moi@example.com')->first();

        Notification::assertSentTo($user, AdminInviteNotification::class);
    }

    public function test_mail_failure_shows_a_warning_not_success_but_still_creates_the_user(): void
    {
        Notification::shouldReceive('send')->once()->andThrow(new \RuntimeException('Mail server down'));
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Nhân viên mới', 'email' => 'moi@example.com', 'role' => UserRole::Editor])
            ->call('create')
            ->assertNotified('Chưa gửi được email')
            ->assertNotNotified('Created');

        $this->assertDatabaseHas('users', ['email' => 'moi@example.com']);
    }

    public function test_resend_invite_button_sends_a_new_email(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();
        $user = User::factory()->editor()->create();

        $this->actingAs($admin);

        Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->callAction('resendInvite')
            ->assertNotified('Đã gửi lại link mời');

        Notification::assertSentTo($user, AdminInviteNotification::class);
    }

    public function test_resending_too_quickly_is_throttled_and_shows_a_warning_not_success(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();
        $user = User::factory()->editor()->create();
        $this->actingAs($admin);

        app(SendAdminInvite::class)->handle($user); // lần gửi đầu, chiếm throttle 60s

        Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->callAction('resendInvite')
            ->assertNotified('Chưa gửi được email')
            ->assertNotNotified('Đã gửi lại link mời');
    }

    public function test_resending_the_invite_invalidates_the_previous_link(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $firstToken = $this->captureInviteToken('moi@example.com', fn () => Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Nhân viên mới', 'email' => 'moi@example.com', 'role' => UserRole::Editor])
            ->call('create'));

        $user = User::query()->where('email', 'moi@example.com')->first();

        // Broker 'invites' throttle 60s giữa 2 lần gửi (xem config/auth.php)
        // — nhảy qua mốc đó để lần gửi lại này không bị chặn trong test.
        Carbon::setTestNow(now()->addSeconds(61));

        $secondToken = $this->captureInviteToken($user->email, fn () => Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->callAction('resendInvite'));

        Carbon::setTestNow();

        Auth::logout();

        Livewire::test(AcceptInviteOrResetPassword::class, ['email' => $user->email, 'token' => $firstToken])
            ->set('password', 'mat-khau-moi-123')
            ->set('passwordConfirmation', 'mat-khau-moi-123')
            ->call('resetPassword');

        $this->assertFalse(Auth::check(), 'Token đầu (đã bị gửi lại thay thế) không được chấp nhận.');

        Livewire::test(AcceptInviteOrResetPassword::class, ['email' => $user->email, 'token' => $secondToken])
            ->set('password', 'mat-khau-moi-123')
            ->set('passwordConfirmation', 'mat-khau-moi-123')
            ->call('resetPassword');

        $this->assertTrue(Auth::check());
        $this->assertSame($user->id, Auth::id());
    }

    public function test_invite_link_can_only_be_used_once(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $token = $this->captureInviteToken('moi@example.com', fn () => Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Nhân viên mới', 'email' => 'moi@example.com', 'role' => UserRole::Editor])
            ->call('create'));

        $user = User::query()->where('email', 'moi@example.com')->first();

        Auth::logout();

        Livewire::test(AcceptInviteOrResetPassword::class, ['email' => $user->email, 'token' => $token])
            ->set('password', 'mat-khau-lan-1')
            ->set('passwordConfirmation', 'mat-khau-lan-1')
            ->call('resetPassword');

        $this->assertTrue(Auth::check());
        Auth::logout();

        Livewire::test(AcceptInviteOrResetPassword::class, ['email' => $user->email, 'token' => $token])
            ->set('password', 'mat-khau-lan-2')
            ->set('passwordConfirmation', 'mat-khau-lan-2')
            ->call('resetPassword');

        $this->assertFalse(Auth::check(), 'Link mời đã dùng 1 lần, dùng lại phải bị từ chối.');
    }

    public function test_invite_link_expires_after_48_hours(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        Carbon::setTestNow(now());
        $token = $this->captureInviteToken('moi@example.com', fn () => Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Nhân viên mới', 'email' => 'moi@example.com', 'role' => UserRole::Editor])
            ->call('create'));

        $user = User::query()->where('email', 'moi@example.com')->first();

        Auth::logout();
        Carbon::setTestNow(now()->addHours(49));

        Livewire::test(AcceptInviteOrResetPassword::class, ['email' => $user->email, 'token' => $token])
            ->set('password', 'mat-khau-moi-123')
            ->set('passwordConfirmation', 'mat-khau-moi-123')
            ->call('resetPassword');

        $this->assertFalse(Auth::check(), 'Link mời quá 48 giờ phải bị từ chối.');

        Carbon::setTestNow();
    }

    public function test_accepting_a_valid_invite_logs_the_user_in(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $token = $this->captureInviteToken('moi@example.com', fn () => Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Nhân viên mới', 'email' => 'moi@example.com', 'role' => UserRole::Editor])
            ->call('create'));

        $user = User::query()->where('email', 'moi@example.com')->first();
        $originalPassword = $user->password;

        Auth::logout();

        Livewire::test(AcceptInviteOrResetPassword::class, ['email' => $user->email, 'token' => $token])
            ->set('password', 'mat-khau-moi-123')
            ->set('passwordConfirmation', 'mat-khau-moi-123')
            ->call('resetPassword');

        $this->assertTrue(Auth::check());
        $this->assertSame($user->id, Auth::id());
        $this->assertNotSame($originalPassword, $user->refresh()->password, 'Mật khẩu phải được cập nhật.');
    }

    public function test_a_genuine_forgot_password_link_still_uses_the_default_broker_without_auto_login(): void
    {
        $user = User::factory()->editor()->create();

        $token = Password::broker('users')->createToken($user);

        Livewire::test(AcceptInviteOrResetPassword::class, ['email' => $user->email, 'token' => $token])
            ->set('password', 'mat-khau-quen-123')
            ->set('passwordConfirmation', 'mat-khau-quen-123')
            ->call('resetPassword');

        $this->assertFalse(Auth::check(), 'Luồng "Quên mật khẩu" (broker mặc định) không tự đăng nhập.');
        $this->assertTrue(password_verify('mat-khau-quen-123', $user->refresh()->password));
    }

    /**
     * @param  callable(): Testable  $action
     */
    private function captureInviteToken(string $email, callable $action): string
    {
        Notification::fake();

        $action();

        $user = User::query()->where('email', $email)->firstOrFail();
        $token = null;

        Notification::assertSentTo($user, AdminInviteNotification::class, function (AdminInviteNotification $notification) use (&$token): bool {
            $token = $notification->token();

            return true;
        });

        return $token;
    }
}

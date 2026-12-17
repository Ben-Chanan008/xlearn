<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPassword;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_PASSWORD = 'N3w-Password!';

    public function test_the_forgot_password_page_renders(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee(route('password.email'));
    }

    public function test_a_reset_link_is_sent_to_an_existing_user(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
        $this->assertInstanceOf(ShouldQueue::class, new ResetPassword('token'));
    }

    public function test_an_unknown_email_gets_the_same_answer_and_no_email(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->from(route('password.request'))->post(route('password.email'), ['email' => $user->email]);
        $knownStatus = session('status');

        $this->from(route('password.request'))->post(route('password.email'), ['email' => 'nobody@example.com'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        $this->assertSame(
            str_replace($user->email, '', $knownStatus),
            str_replace('nobody@example.com', '', session('status')),
        );
        Notification::assertSentTimes(ResetPassword::class, 1);
    }

    public function test_the_email_links_to_the_reset_page(): void
    {
        $user = User::factory()->create();

        $mail = (new ResetPassword('abc123'))->toMail($user);

        $this->assertSame(route('password.reset', ['token' => 'abc123', 'email' => $user->email]), $mail->actionUrl);
    }

    public function test_the_reset_page_renders_with_the_email_filled_in(): void
    {
        $this->get(route('password.reset', ['token' => 'abc123', 'email' => 'jo@example.com']))
            ->assertOk()
            ->assertSee('value="abc123"', false)
            ->assertSee('value="jo@example.com"', false);
    }

    public function test_a_valid_token_resets_the_password(): void
    {
        $user = User::factory()->create();
        $oldRememberToken = $user->remember_token;
        $token = Password::createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ])->assertRedirect(route('login'))->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->password));
        $this->assertNotSame($oldRememberToken, $user->remember_token);

        // The link only works once
        $this->assertFalse(Password::tokenExists($user, $token));
    }

    public function test_the_user_can_sign_in_with_the_new_password(): void
    {
        $user = User::factory()->create();

        $this->post(route('password.update'), [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ]);

        $this->post(route('login.post'), ['email' => $user->email, 'password' => self::NEW_PASSWORD]);

        $this->assertAuthenticatedAs($user);
    }

    public function test_a_bad_token_is_rejected(): void
    {
        $user = User::factory()->create();
        $hash = $user->password;

        $this->from(route('password.reset', ['token' => 'wrong']))
            ->post(route('password.update'), [
                'token' => 'wrong',
                'email' => $user->email,
                'password' => self::NEW_PASSWORD,
                'password_confirmation' => self::NEW_PASSWORD,
            ])->assertSessionHasErrors('email');

        $this->assertSame($hash, $user->fresh()->password);
    }

    public function test_the_new_password_must_be_confirmed_and_follow_the_rules(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->post(route('password.update'), [
            'token' => $token, 'email' => $user->email,
            'password' => self::NEW_PASSWORD, 'password_confirmation' => 'Something-else1!',
        ])->assertSessionHasErrors('password');

        $this->post(route('password.update'), [
            'token' => $token, 'email' => $user->email,
            'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Password::tokenExists($user, $token));
    }

    public function test_mistyped_passwords_never_lock_the_reset_form(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        foreach (range(1, 6) as $attempt) {
            $this->post(route('password.update'), [
                'token' => $token, 'email' => $user->email,
                'password' => self::NEW_PASSWORD, 'password_confirmation' => "Typo-{$attempt}!",
            ])->assertSessionHasErrors('password');
        }

        $this->post(route('password.update'), [
            'token' => $token, 'email' => $user->email,
            'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD,
        ])->assertRedirect(route('login'));
    }

    public function test_sending_links_is_rate_limited(): void
    {
        Notification::fake();

        foreach (range(1, 5) as $attempt) {
            $this->post(route('password.email'), ['email' => "someone{$attempt}@example.com"])->assertRedirect();
        }

        $this->post(route('password.email'), ['email' => 'someone6@example.com'])->assertTooManyRequests();
    }

    public function test_signed_in_users_are_sent_away(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('password.request'))
            ->assertRedirect();
    }
}

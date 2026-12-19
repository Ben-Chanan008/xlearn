<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use App\Notifications\EnrollmentConfirmed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class StripeWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'whsec_test';

    private Course $course;
    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        config(['cashier.webhook.secret' => self::SECRET]);

        $this->course = Course::factory()->create();
        $this->student = User::factory()->create(['role' => 'student', 'stripe_id' => 'cus_test']);
    }

    private function payload(array $session = [], string $type = 'checkout.session.completed'): string
    {
        return json_encode([
            'id' => 'evt_test',
            'type' => $type,
            'data' => ['object' => $session + [
                'id' => 'cs_test',
                'object' => 'checkout.session',
                'customer' => 'cus_test',
                'payment_status' => 'paid',
                'metadata' => ['course_id' => (string) $this->course->id],
            ]],
        ]);
    }

    // Signs the body the way Stripe does
    private function sendWebhook(string $body, ?string $secret = self::SECRET)
    {
        $time = time();
        $headers = ['Content-Type' => 'application/json'];

        if ($secret) {
            $headers['Stripe-Signature'] = "t={$time},v1=".hash_hmac('sha256', "{$time}.{$body}", $secret);
        }

        return $this->call('POST', route('cashier.webhook'), [], [], [], $this->transformHeadersToServerVars($headers), $body);
    }

    private function isEnrolled(): bool
    {
        return $this->course->students()->whereKey($this->student->id)->exists();
    }

    public function test_a_paid_checkout_enrolls_the_student(): void
    {
        $this->sendWebhook($this->payload())->assertOk();

        $this->assertTrue($this->isEnrolled());
        Notification::assertSentTo($this->student, EnrollmentConfirmed::class);
    }

    public function test_the_same_webhook_twice_enrolls_and_notifies_once(): void
    {
        $this->sendWebhook($this->payload())->assertOk();
        $this->sendWebhook($this->payload())->assertOk();

        $this->assertSame(1, $this->course->students()->count());
        Notification::assertSentToTimes($this->student, EnrollmentConfirmed::class, 1);
    }

    public function test_a_delayed_payment_enrolls_once_it_succeeds(): void
    {
        $this->sendWebhook($this->payload(['payment_status' => 'unpaid']))->assertOk();
        $this->assertFalse($this->isEnrolled());

        $this->sendWebhook($this->payload([], 'checkout.session.async_payment_succeeded'))->assertOk();
        $this->assertTrue($this->isEnrolled());
    }

    public function test_an_unpaid_checkout_does_not_enroll(): void
    {
        $this->sendWebhook($this->payload(['payment_status' => 'unpaid']))->assertOk();

        $this->assertFalse($this->isEnrolled());
    }

    public function test_other_events_are_ignored(): void
    {
        $this->sendWebhook($this->payload([], 'checkout.session.expired'))->assertOk();

        $this->assertFalse($this->isEnrolled());
    }

    public function test_a_forged_signature_is_rejected(): void
    {
        $this->sendWebhook($this->payload(), 'whsec_wrong')->assertForbidden();

        $this->assertFalse($this->isEnrolled());
    }

    public function test_without_a_webhook_secret_nothing_is_trusted(): void
    {
        config(['cashier.webhook.secret' => null]);

        $this->sendWebhook($this->payload(), null)->assertOk();

        $this->assertFalse($this->isEnrolled());
    }

    public function test_an_unknown_customer_enrolls_nobody(): void
    {
        $this->sendWebhook($this->payload(['customer' => 'cus_nobody']))->assertOk();

        $this->assertSame(0, $this->course->students()->count());
    }
}

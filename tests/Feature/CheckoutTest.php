<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use App\Notifications\EnrollmentConfirmed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Stripe\ApiRequestor;
use Tests\FakeStripeClient;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private FakeStripeClient $stripe;
    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        config(['cashier.secret' => 'sk_test_fake']);
        ApiRequestor::setHttpClient($this->stripe = new FakeStripeClient);

        $this->student = User::factory()->create(['role' => 'student']);
    }

    protected function tearDown(): void
    {
        ApiRequestor::setHttpClient(null);

        parent::tearDown();
    }

    private function checkout(Course $course)
    {
        return $this->actingAs($this->student)->post(route('courses.checkout', $course));
    }

    public function test_a_paid_course_sends_the_student_to_stripe(): void
    {
        $course = Course::factory()->create(['price' => '49.99']);

        $this->checkout($course)->assertRedirect('https://checkout.stripe.com/c/pay/cs_test');

        $session = $this->stripe->sessionParams();
        $this->assertEquals(4999, $session['line_items'][0]['price_data']['unit_amount_decimal']);
        $this->assertSame(config('cashier.currency'), $session['line_items'][0]['price_data']['currency']);
        $this->assertSame($course->name, $session['line_items'][0]['price_data']['product_data']['name']);
        $this->assertEquals($course->id, $session['metadata']['course_id']);
        $this->assertSame(route('courses.paid', $course), $session['success_url']);
        $this->assertSame(route('courses.enroll', $course), $session['cancel_url']);

        // Not enrolled until the webhook says it's paid
        $this->assertSame(0, $course->students()->count());
        Notification::assertNothingSent();
    }

    public function test_a_free_course_enrolls_without_stripe(): void
    {
        $course = Course::factory()->create(['price' => '0']);

        $this->checkout($course)
            ->assertRedirect(route('my-courses'))
            ->assertSessionHas('success', 'Course enrolled successfully');

        $this->assertSame([], $this->stripe->requests);
        $this->assertTrue($course->students()->whereKey($this->student->id)->exists());
        Notification::assertSentTo($this->student, EnrollmentConfirmed::class);
    }

    public function test_a_full_course_never_reaches_stripe(): void
    {
        $course = Course::factory()->create(['max_students' => 1]);
        $course->students()->attach(User::factory()->create(['role' => 'student']), ['course_progress' => 0]);

        $this->checkout($course)->assertSessionHas('error');

        $this->assertSame([], $this->stripe->requests);
    }

    public function test_an_enrolled_student_cannot_pay_again(): void
    {
        $course = Course::factory()->create();
        $course->students()->attach($this->student, ['course_progress' => 0]);

        $this->checkout($course)->assertForbidden();

        $this->assertSame([], $this->stripe->requests);
    }

    public function test_a_stripe_error_shows_a_message(): void
    {
        $this->stripe->fail = true;
        $course = Course::factory()->create();

        $this->actingAs($this->student)
            ->from(route('courses.enroll', $course))
            ->post(route('courses.checkout', $course))
            ->assertRedirect(route('courses.enroll', $course))
            ->assertSessionHas('error', 'Something went wrong');
    }

    public function test_returning_from_stripe_before_the_webhook_says_payment_received(): void
    {
        $course = Course::factory()->create();

        $this->actingAs($this->student)->get(route('courses.paid', $course))
            ->assertRedirect(route('my-courses'))
            ->assertSessionHas('success', 'Payment received. Your course will appear here in a moment.');
    }

    public function test_returning_from_stripe_after_the_webhook_says_enrolled(): void
    {
        $course = Course::factory()->create();
        $course->students()->attach($this->student, ['course_progress' => 0]);

        $this->actingAs($this->student)->get(route('courses.paid', $course))
            ->assertSessionHas('success', 'Course enrolled successfully');
    }
}

<?php

namespace App\Listeners;

use App\Actions\EnrollStudent;
use App\Models\Course;
use Illuminate\Support\Facades\Log;
use Laravel\Cashier\Cashier;
use Laravel\Cashier\Events\WebhookReceived;

class EnrollPaidCheckout
{
    public function __construct(private EnrollStudent $enroll) {}

    public function handle(WebhookReceived $event): void
    {
        $session = $event->payload['data']['object'] ?? [];

        // Card payments are paid on completion; bank debits settle later as async_payment_succeeded
        $events = ['checkout.session.completed', 'checkout.session.async_payment_succeeded'];

        if (! in_array($event->payload['type'], $events) || ($session['payment_status'] ?? null) !== 'paid') {
            return;
        }

        // Cashier only checks Stripe's signature when the secret is set, so never trust an unsigned webhook
        if (! config('cashier.webhook.secret')) {
            Log::warning('Stripe webhook ignored: STRIPE_WEBHOOK_SECRET is not set');

            return;
        }

        $student = Cashier::findBillable($session['customer'] ?? null);
        $course = Course::find($session['metadata']['course_id'] ?? null);

        if (! $student || ! $course) {
            Log::error('Paid checkout with no matching student or course', ['session' => $session['id'] ?? null]);

            return;
        }

        $this->enroll->handle($student, $course);
    }
}

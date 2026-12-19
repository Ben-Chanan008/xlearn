# xlearn

An online learning platform built with Laravel. Instructors publish courses with lessons and assignments; students enroll, work through the content, submit assignments and get graded. Notifications arrive in a live bell (Reverb) and by email.

## Local development

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
composer dev
```

`composer dev` runs the server, a queue listener and Vite together. With Laravel Herd, the app is served at `http://xlearn.test` instead, and only the queue and Vite need to run:

```bash
php artisan queue:listen --tries=1
npm run dev
```

For live notifications and messages, also run `php artisan reverb:start`.

### Payments (Stripe)

Course payments go through Stripe Checkout with Laravel Cashier. Put your Stripe **test** keys in `.env` (`STRIPE_KEY`, `STRIPE_SECRET`). Students are enrolled when Stripe's webhook arrives, so forward it locally with the [Stripe CLI](https://docs.stripe.com/stripe-cli):

```bash
stripe listen --forward-to xlearn.test/stripe/webhook --events checkout.session.completed,checkout.session.async_payment_succeeded
```

It prints a `whsec_...` secret: set it as `STRIPE_WEBHOOK_SECRET`. Pay with the test card `4242 4242 4242 4242`, any future expiry and any CVC.

Run the tests with `php artisan test`.

## Production checklist

Notifications, emails, live updates and scheduled jobs all depend on background processes. Without them the site loads fine, but nothing is sent.

### 1. Queue worker

Every notification is queued. Keep a worker running under Supervisor (or your host's equivalent):

```ini
[program:xlearn-queue]
command=php /path/to/xlearn/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopwaitsecs=3600
```

Restart it after every deploy so it picks up new code: `php artisan queue:restart`.

### 2. Scheduler

Reply reminders, inactive-conversation checks, assignment due reminders, rating recalculation, missed-assignment grading and pruning run on the schedule in `bootstrap/app.php`. Add one cron entry:

```cron
* * * * * cd /path/to/xlearn && php artisan schedule:run >> /dev/null 2>&1
```

### 3. Reverb

The notification bell and messaging update live over Reverb. Run it under Supervisor:

```ini
[program:xlearn-reverb]
command=php /path/to/xlearn/artisan reverb:start
autostart=true
autorestart=true
```

Set `BROADCAST_CONNECTION=reverb`, the `REVERB_*` settings, and the matching `VITE_REVERB_*` settings to the production host, port and scheme. The `VITE_` values are baked into the JavaScript, so rebuild the assets after changing them.

### 4. Mail

Set `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` and `MAIL_FROM_NAME` for a real SMTP provider. If mail fails, the queued notification fails on its own and shows up in `failed_jobs`; the request that triggered it is not affected.

### 5. Stripe

- Set the **live** `STRIPE_KEY` and `STRIPE_SECRET`, and `CASHIER_CURRENCY` if it isn't USD.
- In the Stripe dashboard (Developers → Webhooks), add an endpoint at `https://<your-domain>/stripe/webhook` for `checkout.session.completed` and `checkout.session.async_payment_succeeded`.
- Copy that endpoint's signing secret into `STRIPE_WEBHOOK_SECRET`. **Without it no student is ever enrolled after paying**: unsigned webhooks are ignored, so nobody can fake a payment.
- Refunds are done by hand in the Stripe dashboard; remove the student from the course yourself.

### 6. Deploy steps

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan storage:link
php artisan optimize
php artisan queue:restart
```

`npm run build` is required on every deploy. Tailwind only generates the classes it finds at build time, so a stale build is missing the styles of anything changed since.

### 7. Admins

Nobody can sign up as an admin. Register the account normally, then promote it on the server:

```bash
php artisan app:make-admin someone@example.com
```

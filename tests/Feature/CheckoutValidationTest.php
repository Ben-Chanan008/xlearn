<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CheckoutValidationTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;
    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->travelTo('2026-12-17 10:00:00');

        $this->course = Course::factory()->create();
        $this->student = User::factory()->create(['role' => 'student']);
    }

    private function checkout(array $card = [])
    {
        return $this->actingAs($this->student)->post(route('courses.checkout', $this->course), $card + [
            'card_number' => '4242424242424242',
            'expiry_date' => '12/28',
            'cvv' => '123',
            'name_on_card' => 'Jane Doe',
        ]);
    }

    public static function badCards(): array
    {
        return [
            'card number fails the checksum' => ['card_number', '4242424242424241'],
            'card number has letters' => ['card_number', '4242abcd42424242'],
            'card number too short' => ['card_number', '424242424242'],
            'card number too long' => ['card_number', '42424242424242424242'],
            'expiry not MM/YY' => ['expiry_date', '2028-12'],
            'expiry month 13' => ['expiry_date', '13/28'],
            'expiry last month' => ['expiry_date', '11/26'],
            'cvv too short' => ['cvv', '12'],
            'cvv too long' => ['cvv', '12345'],
            'cvv has letters' => ['cvv', '12a'],
            'name has digits' => ['name_on_card', 'Jane D0e'],
            'name missing' => ['name_on_card', ''],
        ];
    }

    #[DataProvider('badCards')]
    public function test_a_bad_card_is_rejected_and_nothing_is_saved(string $field, string $value): void
    {
        $this->checkout([$field => $value])->assertSessionHasErrors($field);

        $this->assertDatabaseCount('card_details', 0);
        $this->assertFalse($this->course->students()->whereKey($this->student->id)->exists());
    }

    public function test_spaces_and_dashes_in_the_card_number_are_allowed(): void
    {
        $this->checkout(['card_number' => '4242 4242-4242 4242'])->assertRedirect(route('my-courses'));

        $this->assertDatabaseHas('card_details', ['user_id' => $this->student->id, 'card_number' => '4242424242424242']);
    }

    public function test_a_card_expiring_this_month_is_accepted(): void
    {
        $this->checkout(['expiry_date' => '12/26'])->assertRedirect(route('my-courses'));

        $this->assertTrue($this->course->students()->whereKey($this->student->id)->exists());
    }

    public function test_a_4_digit_cvv_is_accepted(): void
    {
        // Amex: 15 digits with a 4-digit CVV
        $this->checkout(['card_number' => '378282246310005', 'cvv' => '1234'])->assertRedirect(route('my-courses'));
    }
}

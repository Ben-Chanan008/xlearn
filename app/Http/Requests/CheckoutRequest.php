<?php

namespace App\Http\Requests;

use App\Rules\ValidCardNumber;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class CheckoutRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // The enroll gates are checked in CourseController::checkout
        return true;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // "4242 4242 4242 4242" and "4242-4242-..." are fine to type
        $this->merge([
            'card_number' => preg_replace('/[\s-]/', '', (string) $this->card_number),
            'expiry_date' => preg_replace('/\s/', '', (string) $this->expiry_date),
            'cvv' => trim((string) $this->cvv),
            'name_on_card' => trim((string) $this->name_on_card),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name_on_card' => ['required', 'string', 'max:100', "regex:/^[\pL\s'.-]+$/u"],
            'card_number' => ['bail', 'required', 'digits_between:13,19', new ValidCardNumber],
            'expiry_date' => ['bail', 'required', 'date_format:m/y', function (string $attribute, mixed $value, Closure $fail) {
                // A card works until the end of its expiry month; "!" starts from the 1st so today's day can't overflow the month
                if (Carbon::createFromFormat('!m/y', $value)->endOfMonth()->isPast()) {
                    $fail('This card has expired.');
                }
            }],
            'cvv' => ['required', 'digits_between:3,4'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name_on_card.regex' => 'The name on card may only contain letters, spaces, apostrophes, dots and hyphens.',
            'card_number.digits_between' => 'The card number must be 13 to 19 digits.',
            'expiry_date.date_format' => 'The expiry date must be in MM/YY format.',
            'cvv.digits_between' => 'The CVV must be 3 or 4 digits.',
        ];
    }
}

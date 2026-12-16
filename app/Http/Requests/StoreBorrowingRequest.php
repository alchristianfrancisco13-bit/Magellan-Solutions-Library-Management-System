<?php

namespace App\Http\Requests;

use App\Models\Borrowing;
use Illuminate\Foundation\Http\FormRequest;

class StoreBorrowingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'book_id' => ['required', 'integer', 'exists:books,id'],
            'member_id' => ['required', 'integer', 'exists:members,id'],
            'borrowed_at' => ['required', 'date'],
            'due_at' => [
                'bail',
                'required',
                'date',
                'after_or_equal:borrowed_at',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $borrowedAt = (string) $this->input('borrowed_at');
                    if (strtotime($borrowedAt) === false || strtotime((string) $value) === false) {
                        return;
                    }

                    if (Borrowing::exceedsMaxBorrowDays($borrowedAt, (string) $value)) {
                        $fail(sprintf('Borrowing duration cannot exceed %d days from the borrow date.', Borrowing::MAX_BORROW_DAYS));
                    }
                },
            ],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}

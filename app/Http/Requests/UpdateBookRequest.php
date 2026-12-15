<?php

namespace App\Http\Requests;

use App\Enums\BorrowingStatus;
use App\Models\Book;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookRequest extends FormRequest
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
        /** @var Book $book */
        $book = $this->route('book');
        $activeBorrowings = $book->borrowings()
            ->whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested])
            ->count();

        return [
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'isbn' => ['required', 'string', 'max:32', Rule::unique('books', 'isbn')->ignore($book->id)],
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'publisher' => ['nullable', 'string', 'max:255'],
            'published_year' => ['nullable', 'integer', 'min:1000', 'max:'.(date('Y') + 1)],
            'shelf_location' => ['nullable', 'string', 'max:64'],
            'total_copies' => ['required', 'integer', 'min:'.max(1, $activeBorrowings), 'max:1000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_cover_image' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Get custom validation error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'total_copies.min' => 'Total copies cannot be less than the number of copies currently borrowed.',
        ];
    }
}

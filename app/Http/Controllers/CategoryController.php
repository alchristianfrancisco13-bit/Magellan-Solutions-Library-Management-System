<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    /**
     * Display all book categories.
     */
    public function index(): Response
    {
        $categories = Category::query()
            ->withCount('books')
            ->orderBy('name')
            ->get()
            ->map(fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'description' => $category->description,
                'books_count' => $category->books_count,
            ]);

        return Inertia::render('Categories/Index', [
            'categories' => $categories,
        ]);
    }

    /**
     * Display the specified category and the books assigned to it.
     */
    public function show(Category $category): Response
    {
        $books = $category->books()
            ->orderBy('title')
            ->get()
            ->map(fn (Book $book): array => [
                'id' => $book->id,
                'isbn' => $book->isbn,
                'title' => $book->title,
                'author' => $book->author,
                'publisher' => $book->publisher,
                'published_year' => $book->published_year,
                'shelf_location' => $book->shelf_location,
                'total_copies' => $book->total_copies,
                'available_copies' => $book->available_copies,
                'cover_image_url' => $book->coverImageUrl(),
            ]);

        $totalCopies = (int) $books->sum('total_copies');
        $availableCopies = (int) $books->sum('available_copies');

        return Inertia::render('Categories/Show', [
            'category' => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'description' => $category->description,
                'created_at' => $category->created_at?->toDateString(),
            ],
            'books' => $books->values()->all(),
            'summary' => [
                'totalTitles' => $books->count(),
                'totalCopies' => $totalCopies,
                'availableCopies' => $availableCopies,
                'borrowedCopies' => max(0, $totalCopies - $availableCopies),
            ],
        ]);
    }

    /**
     * Store a newly created category in storage.
     */
    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $category = Category::create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']),
            'description' => $validated['description'] ?? null,
        ]);

        ActivityLog::record(
            actor: $request->user(),
            action: 'created',
            subjectType: 'Category',
            subjectId: $category->id,
            subjectLabel: $category->name,
            description: sprintf('Created category "%s".', $category->name),
        );

        return redirect()->route('categories.index')->with('success', 'Category created.');
    }

    /**
     * Update the specified category in storage.
     */
    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $validated = $request->validated();

        $category->update([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']),
            'description' => $validated['description'] ?? null,
        ]);

        ActivityLog::record(
            actor: $request->user(),
            action: 'updated',
            subjectType: 'Category',
            subjectId: $category->id,
            subjectLabel: $category->name,
            description: sprintf('Updated category "%s".', $category->name),
        );

        return redirect()->route('categories.index')->with('success', 'Category updated.');
    }

    /**
     * Remove the specified category from storage.
     */
    public function destroy(Request $request, Category $category): RedirectResponse
    {
        $categoryId = $category->id;
        $categoryName = $category->name;
        $category->delete();

        ActivityLog::record(
            actor: $request->user(),
            action: 'deleted',
            subjectType: 'Category',
            subjectId: $categoryId,
            subjectLabel: $categoryName,
            description: sprintf('Deleted category "%s".', $categoryName),
        );

        return redirect()->route('categories.index')->with('success', 'Category deleted.');
    }
}

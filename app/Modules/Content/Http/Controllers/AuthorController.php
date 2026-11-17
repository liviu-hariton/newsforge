<?php

declare(strict_types=1);

namespace App\Modules\Content\Http\Controllers;

use App\Models\User;
use App\Modules\Content\Actions\SaveAuthor;
use App\Modules\Content\Models\Author;
use App\Modules\Media\Contracts\MediaLibrary;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class AuthorController
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->value();
        $authors = Author::query()->with('user')->withCount('articles')
            ->when($search !== '', static fn (Builder $q): Builder => $q->where('name', 'ILIKE', '%'.$search.'%'))
            ->orderBy('name')->paginate(50)->withQueryString();

        return view('content.authors.index', ['authors' => $authors, 'search' => $search]);
    }

    public function create(): View
    {
        return $this->form(new Author(['is_active' => true]));
    }

    public function store(Request $request, SaveAuthor $save): RedirectResponse
    {
        $author = $save->handle(new Author, $this->validated($request, null));

        return to_route('admin.content.authors.index')->with('status', __('content.authors.created', ['name' => $author->name]));
    }

    public function edit(Author $author): View
    {
        return $this->form($author);
    }

    public function update(Request $request, SaveAuthor $save, Author $author): RedirectResponse
    {
        $save->handle($author, $this->validated($request, $author));

        return to_route('admin.content.authors.index')->with('status', __('content.authors.saved', ['name' => $author->name]));
    }

    public function destroy(Author $author, SlugRegistry $slugs): RedirectResponse
    {
        abort_if($author->articles()->exists(), 422, __('content.authors.has_articles'));
        $slugs->retire(Author::TYPE, $author->id);
        $author->delete();

        return to_route('admin.content.authors.index')->with('status', __('content.authors.deleted', ['name' => $author->name]));
    }

    /**
     * @return array{name: string, slug: string|null, user_id: int|null, email: string|null, photo_media_id: int|null, profiles: list<string>, is_active: bool, job_title: array<string, string|null>, bio: array<string, string|null>, expertise: array<string, string|null>}
     */
    private function validated(Request $request, ?Author $author): array
    {
        $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('authors', 'slug')->ignore($author?->id)],
            'user_id' => ['nullable', 'integer', 'exists:users,id', Rule::unique('authors', 'user_id')->ignore($author?->id)],
            'email' => ['nullable', 'email', 'max:190'],
            'photo_media_id' => ['nullable', 'integer', 'exists:media_items,id'],
            'profiles' => ['nullable', 'string', 'max:2000'],
            'job_title.*' => ['nullable', 'string', 'max:120'],
            'bio.*' => ['nullable', 'string', 'max:3000'],
            'expertise.*' => ['nullable', 'string', 'max:300'],
            'is_active' => ['boolean'],
        ]);

        $translated = static function (mixed $values): array {
            $clean = [];

            foreach (is_array($values) ? $values : [] as $locale => $value) {
                $clean[(string) $locale] = is_string($value) && trim($value) !== '' ? trim($value) : null;
            }

            return $clean;
        };
        $profiles = array_values(array_filter(array_map(trim(...), preg_split('/\R/', $request->string('profiles')->value()) ?: []), static fn (string $url): bool => filter_var($url, FILTER_VALIDATE_URL) !== false && str_starts_with($url, 'https://')));

        return [
            'name' => $request->string('name')->trim()->value(),
            'slug' => $request->filled('slug') ? $request->string('slug')->value() : null,
            'user_id' => $request->filled('user_id') ? $request->integer('user_id') : null,
            'email' => $request->filled('email') ? $request->string('email')->value() : null,
            'photo_media_id' => $request->filled('photo_media_id') ? $request->integer('photo_media_id') : null,
            'profiles' => $profiles,
            'is_active' => $request->boolean('is_active'),
            'job_title' => $translated($request->input('job_title')),
            'bio' => $translated($request->input('bio')),
            'expertise' => $translated($request->input('expertise')),
        ];
    }

    private function form(Author $author): View
    {
        $photo = $author->photo_media_id === null ? null : resolve(MediaLibrary::class)->find($author->photo_media_id);

        return view('content.authors.form', [
            'author' => $author,
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'email']),
            'photoThumb' => $author->photo_media_id === null ? null : route('admin.media.preview', [$author->photo_media_id, 'thumb']),
            'photo' => $photo,
        ]);
    }
}

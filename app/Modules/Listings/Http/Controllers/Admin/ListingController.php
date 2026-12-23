<?php

declare(strict_types=1);

namespace App\Modules\Listings\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Listings\Actions\Moderate;
use App\Modules\Listings\Actions\Publication;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingDecision;
use App\Modules\Listings\Models\ListingReport;
use App\Modules\Listings\Settings\ListingSettings;
use App\Modules\Listings\Support\ListingForm;
use App\Modules\Listings\Support\ListingPages;
use App\Modules\Listings\Support\Occurrences;
use App\Modules\Listings\Support\Photos;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Listings: the moderation queue first, then everything else by state.
 * Moderators approve, refuse, remove and restore (each decision logged, the
 * author told why); managers also write listings for the newsroom, which go
 * up at once.
 */
final class ListingController
{
    public const array TABS = ['pending', 'awaiting_payment', 'published', 'ended', 'all'];

    public function index(Request $request): View
    {
        $this->allow($request);
        $counts = Listing::query()->toBase()->select('status')->selectRaw('count(*) as n')->groupBy('status')->pluck('n', 'status')->map(static fn (mixed $n): int => is_numeric($n) ? (int) $n : 0)->all();
        $tab = in_array($request->string('tab')->value(), self::TABS, true) ? $request->string('tab')->value() : (($counts['pending'] ?? 0) > 0 ? 'pending' : 'published');
        $type = in_array($request->string('type')->value(), Listing::TYPES, true) ? $request->string('type')->value() : null;
        $search = $request->filled('q') ? $request->string('q')->trim()->value() : null;

        $listings = Listing::query()->with(['category', 'orders'])
            // Waiting for its author to confirm an address: nobody's yet, and deleted after two days.
            ->where('status', '!=', 'unconfirmed')
            ->when($tab === 'ended', static fn (Builder $q): Builder => $q->whereIn('status', ['rejected', 'expired', 'removed', 'withdrawn']))
            ->unless(in_array($tab, ['ended', 'all'], true), static fn (Builder $q): Builder => $q->where('status', $tab))
            ->when($type !== null, static fn (Builder $q): Builder => $q->where('type', $type))
            ->when($search !== null, static fn (Builder $q): Builder => $q->where('title', 'ilike', '%'.addcslashes((string) $search, '%_\\').'%'))
            ->orderBy($tab === 'pending' ? 'submitted_at' : 'updated_at', $tab === 'pending' ? 'asc' : 'desc')
            ->paginate(30)->withQueryString();

        return view('listings.admin.index', [
            'listings' => $listings,
            'tab' => $tab,
            'type' => $type,
            'search' => $search,
            'counts' => $counts,
            'openReports' => ListingReport::query()->where('status', 'open')->count(),
            'canManage' => $this->user($request)->can(Permission::ListingsManage->value),
        ]);
    }

    public function create(Request $request, ListingSettings $settings): View
    {
        $type = (string) $request->route('type');

        return $this->form(new Listing(['type' => $type, 'locale' => app()->getLocale(), 'country' => 'RO', 'contact_name' => $this->user($request)->name, 'contact_email' => $this->user($request)->email]), $settings, $request);
    }

    public function store(Request $request, Photos $photos, Publication $publication): RedirectResponse
    {
        $type = (string) $request->route('type');
        $this->validate($request, $type, resolve(ListingSettings::class)->photos($type));
        $user = $this->user($request);

        $listing = DB::transaction(static function () use ($request, $type, $user, $photos): Listing {
            $listing = Listing::query()->create([
                ...ListingForm::values($request, $type),
                'type' => $type,
                'status' => 'pending',
                'locale' => $request->string('locale')->value(),
                'user_id' => $user->id,
                'featured_days' => $request->integer('featured_days'),
                'submitted_at' => now(),
            ]);
            $photos->add($listing, (array) $request->file('photos', []));

            return $listing;
        });
        $publication->publish($listing);

        return to_route('admin.listings.edit', $listing)->with('status', __('listings.admin.published'));
    }

    public function edit(Request $request, Listing $listing, ListingSettings $settings): View
    {
        $this->allow($request);

        return $this->form($listing->load(['decisions', 'category', 'orders', 'plan']), $settings, $request);
    }

    public function update(Request $request, Listing $listing, Photos $photos): RedirectResponse
    {
        $this->allow($request);
        $kept = $listing->getMedia(Listing::PHOTOS)->reject(static fn (Media $m): bool => in_array((string) $m->id, array_map(static fn (mixed $id): string => is_scalar($id) ? (string) $id : '', (array) $request->input('remove_photos', [])), true))->count();
        $this->validate($request, $listing->type, ($listing->photo_limit ?? resolve(ListingSettings::class)->photos($listing->type)) - $kept);

        DB::transaction(static function () use ($request, $listing, $photos): void {
            $listing->update([...ListingForm::values($request, $listing->type), 'locale' => $request->string('locale')->value()]);
            $photos->remove($listing, (array) $request->input('remove_photos', []));
            $photos->add($listing, (array) $request->file('photos', []));

            // A published event whose dates moved comes down when its new last date is over.
            if ($listing->type === 'event' && $listing->isLive()) {
                $listing->update(['expires_at' => Occurrences::over($listing)]);
            }
        });

        return back()->with('status', __('listings.admin.saved'));
    }

    public function approve(Request $request, Listing $listing, Moderate $moderate): RedirectResponse
    {
        abort_unless($listing->status === 'pending', 409);
        $moderate->approve($listing, $this->user($request)->id);

        return to_route('admin.listings.index', ['tab' => 'pending'])->with('status', __(match ($listing->status) {
            'awaiting_payment' => 'listings.admin.approved_pay',
            'expired' => 'listings.admin.approved_ended',
            default => 'listings.admin.approved',
        }));
    }

    public function reject(Request $request, Listing $listing, Moderate $moderate): RedirectResponse
    {
        abort_unless(in_array($listing->status, ['pending', 'awaiting_payment'], true), 409);
        [$ground, $category, $note] = $this->decision($request);
        $moderate->reject($listing, $ground, $category, $note, $this->user($request)->id);

        return to_route('admin.listings.index', ['tab' => 'pending'])->with('status', __('listings.admin.rejected'));
    }

    public function remove(Request $request, Listing $listing, Moderate $moderate): RedirectResponse
    {
        abort_unless($listing->isLive(), 409);
        [$ground, $category, $note] = $this->decision($request);
        $moderate->remove($listing, $ground, $category, $note, $this->user($request)->id);

        return back()->with('status', __('listings.admin.removed'));
    }

    public function restore(Request $request, Listing $listing, Moderate $moderate): RedirectResponse
    {
        abort_unless(in_array($listing->status, ['removed', 'rejected'], true), 409);
        $moderate->restore($listing, $this->user($request)->id);

        return back()->with('status', __($listing->status === 'awaiting_payment' ? 'listings.admin.approved_pay' : 'listings.admin.restored'));
    }

    /** Featured on top of its list for a number of days, or no longer. */
    public function feature(Request $request, Listing $listing): RedirectResponse
    {
        $request->validate(['days' => ['required', 'integer', 'min:0', 'max:90']]);
        $days = $request->integer('days');
        $listing->update(['featured_until' => $days > 0 ? CarbonImmutable::now()->addDays($days) : null]);

        return back()->with('status', __($days > 0 ? 'listings.admin.featured' : 'listings.admin.unfeatured'));
    }

    private function form(Listing $listing, ListingSettings $settings, Request $request): View
    {
        $reader = $listing->reader_id !== null ? resolve(ReaderAccounts::class)->find($listing->reader_id) : null;

        return view('listings.admin.form', [
            'listing' => $listing,
            'type' => $listing->type,
            'categories' => ListingForm::categories($listing->type, $listing->locale),
            'photos' => $listing->exists ? Photos::of($listing) : [],
            'maxPhotos' => $listing->photo_limit ?? $settings->photos($listing->type),
            'reader' => $reader,
            'reports' => $listing->exists ? ListingReport::query()->where('listing_id', $listing->id)->latest('id')->get() : collect(),
            'categoriesOfDecision' => ListingDecision::CATEGORIES,
            'publicUrl' => $listing->exists ? resolve(ListingPages::class)->show($listing) : null,
            'canModerate' => $this->user($request)->can(Permission::ListingsModerate->value),
            'canManage' => $this->user($request)->can(Permission::ListingsManage->value),
        ]);
    }

    /** @param int $photos how many more photos it may take */
    private function validate(Request $request, string $type, int $photos): void
    {
        $request->validate([
            ...ListingForm::rules($type, staff: true),
            'photos' => ['nullable', 'array', 'max:'.max(0, $photos)],
            'photos.*' => ['image', 'mimes:jpeg,png,webp', 'max:8192'],
            'remove_photos' => ['nullable', 'array'],
            'featured_days' => ['nullable', 'integer', 'min:0', 'max:90'],
        ], [], ListingForm::attributes());
    }

    /** @return array{0: 'terms'|'illegal', 1: string, 2: string|null} */
    private function decision(Request $request): array
    {
        $request->validate([
            'ground' => ['required', Rule::in(['terms', 'illegal'])],
            'category' => ['required', Rule::in(ListingDecision::CATEGORIES)],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        return [$request->string('ground')->value() === 'illegal' ? 'illegal' : 'terms', $request->string('category')->value(), $request->filled('note') ? $request->string('note')->trim()->value() : null];
    }

    private function allow(Request $request): void
    {
        abort_unless($this->user($request)->canAny([Permission::ListingsModerate->value, Permission::ListingsManage->value]), 403);
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}

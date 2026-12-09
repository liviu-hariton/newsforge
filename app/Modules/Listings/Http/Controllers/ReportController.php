<?php

declare(strict_types=1);

namespace App\Modules\Listings\Http\Controllers;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingDecision;
use App\Modules\Listings\Models\ListingReport;
use App\Modules\Listings\Notifications\ReportNotice;
use App\Modules\Listings\Support\ListingPages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;

/** Reporting a listing (DSA Art. 16): anyone, signed in or not; a receipt by e-mail. */
final readonly class ReportController
{
    public function show(Listing $listing, ReaderAccounts $readers): Response
    {
        abort_unless($listing->isLive(), 404);
        app()->setLocale($listing->locale);

        return response()->view('listings.public.report', [
            'listing' => $listing,
            'reader' => request()->hasSession() ? $readers->current() : null,
            'categories' => ListingDecision::CATEGORIES,
            'url' => resolve(ListingPages::class)->show($listing),
        ])->header('Cache-Control', 'no-store');
    }

    public function store(Request $request, Listing $listing, ReaderAccounts $readers, ListingPages $pages): RedirectResponse
    {
        abort_unless($listing->isLive(), 404);
        app()->setLocale($listing->locale);
        $reader = $readers->current();
        $request->validate([
            'category' => ['required', Rule::in(ListingDecision::CATEGORIES)],
            'explanation' => ['required', 'string', 'min:10', 'max:3000'],
            'name' => [$reader instanceof ReaderView ? 'nullable' : 'required', 'string', 'max:120'],
            'email' => [$reader instanceof ReaderView ? 'nullable' : 'required', 'email:rfc', 'max:190'],
            'good_faith' => ['accepted'],
        ], [], ['explanation' => mb_strtolower((string) __('listings.report_form.explanation')), 'good_faith' => mb_strtolower((string) __('listings.report_form.good_faith_short'))]);

        if ($request->filled('website')) {
            return redirect()->to($pages->show($listing));
        }

        $report = ListingReport::query()->create([
            'listing_id' => $listing->id,
            'reader_id' => $reader?->id,
            'name' => $reader->name ?? $request->string('name')->trim()->value(),
            'email' => $reader->email ?? $request->string('email')->trim()->lower()->value(),
            'category' => $request->string('category')->value(),
            'explanation' => $request->string('explanation')->trim()->value(),
            'claims_illegal' => $request->string('category')->value() === 'illegal',
            'locale' => $listing->locale,
        ]);
        Notification::route('mail', $report->email)->notify(new ReportNotice('received', $report->id, $report->locale));

        return redirect()->to($pages->show($listing))->with('listing_status', __('listings.report_form.thanks', ['reference' => $report->id]));
    }
}

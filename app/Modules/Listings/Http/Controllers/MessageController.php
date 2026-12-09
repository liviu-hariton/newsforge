<?php

declare(strict_types=1);

namespace App\Modules\Listings\Http\Controllers;

use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Notifications\ListingMessage;
use App\Modules\Listings\Support\ListingPages;
use App\Modules\Platform\Contracts\Newsroom;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;

/**
 * Writing to a listing's author through the site: the author's e-mail is
 * never shown, the sender's goes along so the author can reply. A job without
 * its own application link takes applications here, with an optional CV.
 */
final readonly class MessageController
{
    public function send(Request $request, ListingPages $pages, Newsroom $newsroom): RedirectResponse
    {
        $locale = $pages->locale($request);
        $key = $request->route('key');
        $type = $request->route('type');
        $listing = Listing::query()->live()->where('type', is_string($type) ? $type : '')->find((int) (is_string($key) ? strtok($key, '-') : 0));
        abort_unless($listing instanceof Listing && ($listing->type !== 'job' || $listing->apply_url === null), 404);
        $back = $pages->show($listing).'#contact';

        $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9 +().\/-]{6,40}$/'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
            'cv' => ['nullable', 'file', 'max:5120', 'mimes:pdf,doc,docx,odt'],
            'consent' => ['accepted'],
        ], [], ['message' => mb_strtolower((string) __('listings.contact.message')), 'cv' => 'CV', 'consent' => mb_strtolower((string) __('listings.contact.consent_short'))]);

        // A robot fills the hidden field: it is told the message went, and nothing goes.
        if ($request->filled('website')) {
            return redirect()->to($back)->with('listing_status', __('listings.contact.sent'));
        }

        $cv = $listing->type === 'job' ? $request->file('cv') : null;
        Notification::route('mail', $listing->contact_email)->notify(new ListingMessage(
            kind: $listing->type === 'job' ? 'application' : 'message',
            title: $listing->title,
            url: $pages->show($listing),
            senderName: $request->string('name')->trim()->value(),
            senderEmail: $request->string('email')->trim()->lower()->value(),
            senderPhone: $request->filled('phone') ? $request->string('phone')->trim()->value() : null,
            body: $request->string('message')->trim()->value(),
            site: $newsroom->identity()->name,
            language: $locale,
            attachment: $cv instanceof UploadedFile ? ['name' => 'CV-'.str($request->string('name')->value())->slug()->limit(40, '')->value().'.'.$this->extension($cv), 'mime' => (string) $cv->getMimeType(), 'data' => (string) $cv->get()] : null,
        ));

        return redirect()->to($back)->with('listing_status', __($listing->type === 'job' ? 'listings.contact.applied' : 'listings.contact.sent'));
    }

    /** The CV's extension as its content shows it (validation allowed only these), never the name the sender gave it. */
    private function extension(UploadedFile $cv): string
    {
        $guessed = $cv->guessExtension();

        return in_array($guessed, ['pdf', 'doc', 'docx', 'odt'], true) ? $guessed : 'pdf';
    }
}

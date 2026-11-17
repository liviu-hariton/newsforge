<?php

declare(strict_types=1);

namespace App\Modules\Contacts\Actions;

use App\Modules\Contacts\Models\Contact;
use App\Modules\Contacts\Models\ContactLink;
use Illuminate\Support\Facades\DB;

/** Saves a contact and its links to sections, tags and topics (links to stories are kept). */
final readonly class SaveContact
{
    /**
     * @param  array{name: string, organisation: ?string, role: ?string, notes: ?string, email: ?string, phone: ?string, other: ?string, is_sensitive: bool}  $data
     * @param  array{category: list<int>, tag: list<int>, topic: list<int>}  $links
     */
    public function handle(Contact $contact, array $data, array $links, int $userId, bool $clearDetails = false): Contact
    {
        return DB::transaction(static function () use ($contact, $data, $links, $userId, $clearDetails): Contact {
            $clean = array_map(static fn (mixed $value): mixed => is_string($value) && trim($value) === '' ? null : (is_string($value) ? trim($value) : $value), $data);

            // On an existing contact, empty detail fields keep what is stored (the form never shows them).
            if ($contact->exists && ! $clearDetails) {
                $clean = array_filter($clean, static fn (mixed $value, string $field): bool => $value !== null || ! in_array($field, ['email', 'phone', 'other'], true), ARRAY_FILTER_USE_BOTH);
            }

            $contact->fill($clean);
            $contact->created_by ??= $userId;
            $contact->save();

            foreach ($links as $type => $ids) {
                ContactLink::query()->where('contact_id', $contact->id)->where('linkable_type', $type)->whereNotIn('linkable_id', $ids === [] ? [0] : $ids)->delete();

                foreach ($ids as $id) {
                    ContactLink::query()->firstOrCreate(['contact_id' => $contact->id, 'linkable_type' => $type, 'linkable_id' => $id], ['created_at' => now()]);
                }
            }

            return $contact;
        });
    }
}

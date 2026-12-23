<?php

declare(strict_types=1);

namespace App\Modules\Listings;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Api\Contracts\ApiResources;
use App\Modules\Audience\Data\ReaderDeleted;
use App\Modules\Listings\Actions\Publication;
use App\Modules\Listings\Api\ListingsResource;
use App\Modules\Listings\Console\SweepListingsCommand;
use App\Modules\Listings\Contracts\Listings;
use App\Modules\Listings\Dashboard\ListingsDashboard;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingReport;
use App\Modules\Listings\Support\Directory;
use App\Modules\Membership\Contracts\Invoiceables;
use App\Modules\Membership\Data\InvoiceParty;
use App\Modules\Membership\Data\InvoiceSubject;
use App\Modules\Membership\Data\PaymentSettled;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\AdminMenu;
use App\Modules\Platform\Contracts\Dashboard;
use App\Modules\Platform\Contracts\ScheduledTaskRegistry;
use App\Modules\Platform\Data\MenuGroup;
use App\Modules\Platform\Data\MenuItem;
use App\Modules\Platform\Data\ScheduledTaskDefinition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Override;

/**
 * Listings (PLAN › Listings): events, classifieds and jobs, sent by readers
 * or written by staff, approved by a moderator before they go up, paid for
 * when the newsroom asks a fee, taken down when their time is up. Anyone can
 * report one (DSA Art. 16); a refusal or removal says why (Art. 17).
 */
final class ListingsServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->scoped(Listings::class, Directory::class);
    }

    #[Override]
    public function boot(): void
    {
        parent::boot();

        // The dashboard: what this module shows the people allowed to see it.
        $dashboard = $this->app->make(Dashboard::class);
        $dashboard->addAlerts('listings.review', fn (User $user): array => $this->app->make(ListingsDashboard::class)->alerts($user));

        $this->loadRoutesFrom($this->path('Routes/public.php'));
        $this->loadRoutesFrom($this->path('Routes/admin.php'));

        // Its records in the REST API.
        $this->app->make(ApiResources::class)->add(ListingsResource::class);

        if ($this->app->runningInConsole()) {
            $this->commands([SweepListingsCommand::class]);
        }

        $this->app->make(ScheduledTaskRegistry::class)->add(new ScheduledTaskDefinition('listings:sweep', 'listings:sweep', '5 * * * *', 'listings.scheduler.group', 'listings.scheduler.sweep.label', 'listings.scheduler.sweep.help'));
        $this->app->make(AdminMenu::class)->add(new MenuItem(label: 'listings.admin.menu', route: 'admin.listings.index', icon: 'list-details', active: 'admin.listings.*', order: 50, permissions: [Permission::ListingsModerate->value, Permission::ListingsManage->value], group: MenuGroup::Community));

        // Paid: an approved listing goes up, a renewal runs on.
        Event::listen(PaymentSettled::class, static function (PaymentSettled $payment): void {
            if ($payment->payableType !== Listing::PAYABLE) {
                return;
            }

            $listing = DB::transaction(static function () use ($payment): ?Listing {
                $listing = Listing::query()->whereKey($payment->payableId)->lockForUpdate()->first();

                if (! $listing instanceof Listing || $listing->paid_at !== null) {
                    return null;
                }

                $listing->update(['paid_at' => now(), 'payment_reference' => (string) $payment->paymentId]);

                return $listing->status === 'awaiting_payment' ? $listing : null;
            });

            if ($listing instanceof Listing) {
                $publication = resolve(Publication::class);
                $listing->renewals > 0 && $listing->published_at !== null ? $publication->extend($listing) : $publication->publish($listing);
            }
        });

        // A paid listing is invoiced like a membership, to the company the author gave or to them by name.
        $this->app->make(Invoiceables::class)->register(Listing::PAYABLE, static function (int $id): ?InvoiceSubject {
            $listing = Listing::query()->find($id);

            if (! $listing instanceof Listing) {
                return null;
            }

            $billing = is_array($listing->billing) ? $listing->billing : [];
            $text = static fn (string $key): ?string => isset($billing[$key]) && trim($billing[$key]) !== '' ? trim($billing[$key]) : null;
            $buyer = $text('company') === null ? null : new InvoiceParty(
                name: $text('company'),
                company: $text('company'),
                taxId: $text('tax_id'),
                registration: $text('registration'),
                street: $text('street') ?? '-',
                locality: $text('locality') ?? '-',
                county: $text('county') ?? '-',
                postalCode: null,
                email: $listing->contact_email,
            );

            return new InvoiceSubject('L-'.$listing->id, 'Anunț L-'.$listing->id, (string) __('listings.invoice_line.'.$listing->type, ['title' => mb_strimwidth($listing->title, 0, 120, '…')], 'ro'), $buyer);
        });

        // An erased reader's listings go, photos and all; the notices about them stay, without the link.
        Event::listen(ReaderDeleted::class, static function (ReaderDeleted $event): void {
            foreach (Listing::query()->where('reader_id', $event->readerId)->get() as $listing) {
                $listing->delete();
            }

            ListingReport::query()->where('reader_id', $event->readerId)->update(['reader_id' => null]);
        });

    }
}

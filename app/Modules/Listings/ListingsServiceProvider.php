<?php

declare(strict_types=1);

namespace App\Modules\Listings;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Api\Contracts\ApiResources;
use App\Modules\Audience\Data\ReaderDeleted;
use App\Modules\Listings\Actions\SettleOrder;
use App\Modules\Listings\Api\ListingsResource;
use App\Modules\Listings\Console\SweepListingsCommand;
use App\Modules\Listings\Contracts\Listings;
use App\Modules\Listings\Dashboard\ListingsDashboard;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingOrder;
use App\Modules\Listings\Models\ListingReport;
use App\Modules\Listings\Support\Directory;
use App\Modules\Listings\Support\OrderInvoice;
use App\Modules\Membership\Contracts\Invoiceables;
use App\Modules\Membership\Data\InvoiceSubject;
use App\Modules\Membership\Data\PaymentSettled;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\AdminMenu;
use App\Modules\Platform\Contracts\Dashboard;
use App\Modules\Platform\Contracts\ScheduledTaskRegistry;
use App\Modules\Platform\Data\MenuGroup;
use App\Modules\Platform\Data\MenuItem;
use App\Modules\Platform\Data\ScheduledTaskDefinition;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Event;
use Override;

/**
 * Listings (PLAN › Listings): events, classifieds and jobs, sent by readers
 * (or, where the newsroom allows it, by anyone who confirms an address) or
 * written by staff, approved before they go up, paid for when their plan
 * costs something, taken down when their time is up. Anyone can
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
            resolve(SettleOrder::class)->handle($payment);
        });

        // What is paid for a listing is invoiced like a membership, to the company the author gave or to them by name.
        foreach ([ListingOrder::PAYABLE, ListingOrder::LEGACY_PAYABLE] as $payable) {
            $this->app->make(Invoiceables::class)->register($payable, static function (int $id) use ($payable): ?InvoiceSubject {
                $order = ListingOrder::behind($payable, $id);

                return $order instanceof ListingOrder ? OrderInvoice::subject($order) : null;
            });
        }

        // An erased reader's listings go, photos and all, with those sent from the same confirmed address without
        // signing in; the notices about them stay, without the link.
        Event::listen(ReaderDeleted::class, static function (ReaderDeleted $event): void {
            foreach (Listing::query()->where('reader_id', $event->readerId)
                ->when($event->verified, static fn (Builder $q): Builder => $q->orWhere(static fn (Builder $q): Builder => $q->whereNull('reader_id')->where('author_email', mb_strtolower($event->email))))->get() as $listing) {
                $listing->delete();
            }

            ListingReport::query()->where('reader_id', $event->readerId)->update(['reader_id' => null]);
        });
    }
}

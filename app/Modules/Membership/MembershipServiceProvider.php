<?php

declare(strict_types=1);

namespace App\Modules\Membership;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Audience\Data\ReaderDeleted;
use App\Modules\Membership\Access\Crawlers;
use App\Modules\Membership\Access\DatabaseGiftLinks;
use App\Modules\Membership\Access\MembershipAccessPolicy;
use App\Modules\Membership\Console\RenewDonationsCommand;
use App\Modules\Membership\Console\RenewMembershipsCommand;
use App\Modules\Membership\Contracts\AccessPolicy;
use App\Modules\Membership\Contracts\GiftLinks;
use App\Modules\Membership\Contracts\Invoiceables;
use App\Modules\Membership\Contracts\Invoices;
use App\Modules\Membership\Contracts\Memberships;
use App\Modules\Membership\Contracts\Payments;
use App\Modules\Membership\Contracts\Prompts;
use App\Modules\Membership\Dashboard\MembershipDashboard;
use App\Modules\Membership\Data\MembershipStarted;
use App\Modules\Membership\Data\PaymentSettled;
use App\Modules\Membership\Engine\DatabaseMemberships;
use App\Modules\Membership\Engine\DatabasePrompts;
use App\Modules\Membership\Engine\Donations;
use App\Modules\Membership\Engine\Lifecycle;
use App\Modules\Membership\Engine\WelcomeMember;
use App\Modules\Membership\Invoices\DatabaseInvoices;
use App\Modules\Membership\Invoices\Drivers\DemoInvoiceDriver;
use App\Modules\Membership\Invoices\Drivers\Fgo\FgoDriver;
use App\Modules\Membership\Invoices\Drivers\Oblio\OblioDriver;
use App\Modules\Membership\Invoices\Drivers\Pdf\PdfInvoiceDriver;
use App\Modules\Membership\Invoices\Drivers\SmartBill\SmartBillDriver;
use App\Modules\Membership\Jobs\IssueInvoice;
use App\Modules\Membership\Models\GroupInvite;
use App\Modules\Membership\Models\GroupMember;
use App\Modules\Membership\Payments\DatabasePayments;
use App\Modules\Membership\Payments\Drivers\Bpc\BpcDriver;
use App\Modules\Membership\Payments\Drivers\DemoPaymentDriver;
use App\Modules\Membership\Payments\Drivers\EuPlatesc\EuPlatescDriver;
use App\Modules\Membership\Payments\Drivers\LibraPay\LibraPayDriver;
use App\Modules\Membership\Payments\Drivers\Netopia\NetopiaDriver;
use App\Modules\Membership\Payments\Drivers\PayU\PayUDriver;
use App\Modules\Membership\Payments\Drivers\Stripe\StripeDriver;
use App\Modules\Membership\Payments\PaymentWebhooks;
use App\Modules\Membership\Support\InvoiceableRegistry;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\AdminMenu;
use App\Modules\Platform\Contracts\Dashboard;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Contracts\ScheduledTaskRegistry;
use App\Modules\Platform\Contracts\WebhookHandlers;
use App\Modules\Platform\Data\CredentialField;
use App\Modules\Platform\Data\DashboardTile;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Data\MenuGroup;
use App\Modules\Platform\Data\MenuItem;
use App\Modules\Platform\Data\ScheduledTaskDefinition;
use Illuminate\Support\Facades\Event;
use Override;

/**
 * Plans, paywall rules, the access policy, subscriptions, donations, prompts
 * and invoices (PLAN › Reader revenue). Card payments come from SyncSHOP's
 * Checkout, adapted to anything payable.
 */
final class MembershipServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->scoped(AccessPolicy::class, MembershipAccessPolicy::class);
        $this->app->scoped(GiftLinks::class, DatabaseGiftLinks::class);
        $this->app->scoped(Crawlers::class);
        $this->app->singleton(Payments::class, DatabasePayments::class);
        $this->app->singleton(Invoiceables::class, InvoiceableRegistry::class);
        $this->app->singleton(Invoices::class, DatabaseInvoices::class);
        $this->app->scoped(Memberships::class, DatabaseMemberships::class);
        $this->app->scoped(Prompts::class, DatabasePrompts::class);
    }

    #[Override]
    public function boot(): void
    {
        parent::boot();

        // The dashboard: what this module shows the people allowed to see it.
        $dashboard = $this->app->make(Dashboard::class);
        $dashboard->addTile('membership.members', fn (User $user): ?DashboardTile => $this->app->make(MembershipDashboard::class)->members($user), 30);

        $this->loadRoutesFrom($this->path('Routes/payments.php'));
        $this->loadRoutesFrom($this->path('Routes/public.php'));
        $this->loadRoutesFrom($this->path('Routes/admin.php'));

        if ($this->app->runningInConsole()) {
            $this->commands([RenewMembershipsCommand::class, RenewDonationsCommand::class]);
        }

        $this->app->make(ScheduledTaskRegistry::class)->add(new ScheduledTaskDefinition('memberships:renew', 'memberships:renew', '15 * * * *', 'membership.scheduler.group', 'membership.scheduler.renew.label', 'membership.scheduler.renew.help'));
        $this->app->make(ScheduledTaskRegistry::class)->add(new ScheduledTaskDefinition('donations:renew', 'donations:renew', '20 * * * *', 'membership.scheduler.group', 'membership.scheduler.donations.label', 'membership.scheduler.donations.help'));
        $menu = $this->app->make(AdminMenu::class);
        $menu->add(new MenuItem(label: 'membership.admin.menu', route: 'admin.membership.members.index', icon: 'star', active: 'admin.membership.*', order: 40, permissions: [Permission::MembersView->value], group: MenuGroup::Readership));

        Event::listen(PaymentSettled::class, static function (PaymentSettled $payment): void {
            resolve(Lifecycle::class)->paid($payment);
            resolve(Donations::class)->paid($payment);
        });
        Event::listen(MembershipStarted::class, static function (MembershipStarted $started): void {
            resolve(WelcomeMember::class)->handle($started);
        });
        // A deleted reader frees their group seat; the invitation they accepted keeps no link to them.
        Event::listen(ReaderDeleted::class, static function (ReaderDeleted $event): void {
            GroupMember::query()->where('reader_id', $event->readerId)->delete();
            GroupInvite::query()->where('reader_id', $event->readerId)->update(['reader_id' => null]);
        });

        $drivers = $this->app->make(Drivers::class);
        $drivers->register(new DriverDefinition(DriverFamily::Payment, DemoPaymentDriver::KEY, 'Demo', DemoPaymentDriver::class, demo: true));
        $drivers->register(new DriverDefinition(DriverFamily::Payment, StripeDriver::KEY, 'Stripe', StripeDriver::class, [
            CredentialField::secret('secret_key', 'membership.stripe.fields.secret_key', help: 'membership.stripe.help.secret_key'),
            CredentialField::secret('webhook_secret', 'membership.stripe.fields.webhook_secret', help: 'membership.stripe.help.webhook_secret'),
        ]));
        $drivers->register(new DriverDefinition(DriverFamily::Payment, NetopiaDriver::KEY, 'NETOPIA Payments', NetopiaDriver::class, [
            CredentialField::secret('api_key', 'membership.netopia.fields.api_key', help: 'membership.netopia.help.api_key'),
            CredentialField::text('pos_signature', 'membership.netopia.fields.pos_signature', help: 'membership.netopia.help.pos_signature'),
            CredentialField::text('base_url', 'membership.netopia.fields.base_url', help: 'membership.netopia.help.base_url'),
            CredentialField::textarea('public_key', 'membership.netopia.fields.public_key', help: 'membership.netopia.help.public_key'),
        ]));
        $drivers->register(new DriverDefinition(DriverFamily::Payment, PayUDriver::KEY, 'PayU', PayUDriver::class, [
            CredentialField::text('pos_id', 'membership.payu.fields.pos_id', help: 'membership.payu.help.pos_id'),
            CredentialField::secret('client_secret', 'membership.payu.fields.client_secret', help: 'membership.payu.help.client_secret'),
        ], sandbox: true));
        $drivers->register(new DriverDefinition(DriverFamily::Payment, EuPlatescDriver::KEY, 'EuPlătesc', EuPlatescDriver::class, [
            CredentialField::text('merchant_id', 'membership.euplatesc.fields.merchant_id', help: 'membership.euplatesc.help.merchant_id'),
            CredentialField::secret('key', 'membership.euplatesc.fields.key', help: 'membership.euplatesc.help.key'),
        ]));
        $drivers->register(new DriverDefinition(DriverFamily::Payment, LibraPayDriver::KEY, 'LibraPay', LibraPayDriver::class, [
            CredentialField::text('merchant', 'membership.librapay.fields.merchant', help: 'membership.librapay.help.merchant'),
            CredentialField::text('terminal', 'membership.librapay.fields.terminal'),
            CredentialField::secret('key', 'membership.librapay.fields.key', help: 'membership.librapay.help.key'),
            CredentialField::text('merchant_name', 'membership.librapay.fields.merchant_name', help: 'membership.librapay.help.merchant_name'),
            CredentialField::text('merchant_url', 'membership.librapay.fields.merchant_url'),
            CredentialField::text('email', 'membership.librapay.fields.email'),
        ], sandbox: true));

        foreach ([BpcDriver::ING => 'ING WebPay', BpcDriver::BT => 'BT iPay'] as $key => $name) {
            $drivers->register(new DriverDefinition(DriverFamily::Payment, $key, $name, BpcDriver::class, [
                CredentialField::text('username', 'membership.bpc.fields.username', help: 'membership.bpc.help.username'),
                CredentialField::secret('password', 'membership.bpc.fields.password'),
                CredentialField::text('base_url', 'membership.bpc.fields.base_url', help: 'membership.bpc.help.base_url_'.$key),
            ]));
        }

        $this->app->make(WebhookHandlers::class)->register(DriverFamily::Payment, PaymentWebhooks::class);

        // Invoicing services (SyncSHOP's drivers): each membership payment that comes in is invoiced.
        $drivers->register(new DriverDefinition(DriverFamily::Invoice, DemoInvoiceDriver::KEY, 'Demo', DemoInvoiceDriver::class, demo: true));
        $drivers->register(new DriverDefinition(DriverFamily::Invoice, SmartBillDriver::KEY, 'SmartBill', SmartBillDriver::class, [
            CredentialField::text('username', 'membership.invoicing.smartbill.fields.username', help: 'membership.invoicing.smartbill.help.username'),
            CredentialField::secret('token', 'membership.invoicing.smartbill.fields.token', help: 'membership.invoicing.smartbill.help.token'),
            CredentialField::text('vat_code', 'membership.invoicing.smartbill.fields.vat_code', help: 'membership.invoicing.smartbill.help.vat_code'),
            CredentialField::text('series', 'membership.invoicing.smartbill.fields.series', help: 'membership.invoicing.smartbill.help.series'),
            CredentialField::text('tax_standard', 'membership.invoicing.smartbill.fields.tax_standard', required: false, help: 'membership.invoicing.smartbill.help.taxes'),
            CredentialField::text('tax_reduced', 'membership.invoicing.smartbill.fields.tax_reduced', required: false),
            CredentialField::text('tax_zero', 'membership.invoicing.smartbill.fields.tax_zero', required: false, help: 'membership.invoicing.smartbill.help.tax_zero'),
        ]));
        $drivers->register(new DriverDefinition(DriverFamily::Invoice, OblioDriver::KEY, 'Oblio', OblioDriver::class, [
            CredentialField::text('email', 'membership.invoicing.oblio.fields.email'),
            CredentialField::secret('secret', 'membership.invoicing.oblio.fields.secret', help: 'membership.invoicing.oblio.help.secret'),
            CredentialField::text('cif', 'membership.invoicing.smartbill.fields.vat_code'),
            CredentialField::text('series', 'membership.invoicing.smartbill.fields.series'),
            CredentialField::text('tax_standard', 'membership.invoicing.smartbill.fields.tax_standard', required: false, help: 'membership.invoicing.oblio.help.taxes'),
            CredentialField::text('tax_reduced', 'membership.invoicing.smartbill.fields.tax_reduced', required: false),
            CredentialField::text('tax_zero', 'membership.invoicing.smartbill.fields.tax_zero', required: false, help: 'membership.invoicing.smartbill.help.tax_zero'),
        ]));
        $drivers->register(new DriverDefinition(DriverFamily::Invoice, FgoDriver::KEY, 'FGO', FgoDriver::class, [
            CredentialField::secret('private_key', 'membership.invoicing.fgo.fields.private_key', help: 'membership.invoicing.fgo.help.private_key'),
            CredentialField::text('cif', 'membership.invoicing.smartbill.fields.vat_code'),
            CredentialField::text('series', 'membership.invoicing.smartbill.fields.series'),
        ], sandbox: true));
        $drivers->register(new DriverDefinition(DriverFamily::Invoice, PdfInvoiceDriver::KEY, 'Newsforge PDF', PdfInvoiceDriver::class, [
            CredentialField::text('seller_name', 'membership.invoicing.pdf.fields.seller_name', help: 'membership.invoicing.pdf.help.seller_name'),
            CredentialField::textarea('seller_address', 'membership.invoicing.pdf.fields.seller_address', required: true),
            CredentialField::text('seller_tax_id', 'membership.invoicing.pdf.fields.seller_tax_id', required: false, help: 'membership.invoicing.pdf.help.seller_tax_id'),
            CredentialField::text('seller_registration', 'membership.invoicing.pdf.fields.seller_registration', required: false),
            CredentialField::text('seller_email', 'membership.invoicing.pdf.fields.seller_email', required: false),
            CredentialField::text('series', 'membership.invoicing.smartbill.fields.series', help: 'membership.invoicing.pdf.help.series'),
            CredentialField::text('language', 'membership.invoicing.pdf.fields.language', required: false, help: 'membership.invoicing.pdf.help.language'),
            CredentialField::textarea('notes', 'membership.invoicing.pdf.fields.notes', help: 'membership.invoicing.pdf.help.notes'),
        ]));
        Event::listen(PaymentSettled::class, static function (PaymentSettled $payment): void {
            if ($payment->payableType === Lifecycle::PAYABLE || resolve(Invoiceables::class)->has($payment->payableType)) {
                dispatch(new IssueInvoice($payment->paymentId));
            }
        });
    }
}

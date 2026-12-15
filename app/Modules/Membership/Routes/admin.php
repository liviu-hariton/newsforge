<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Membership\Http\Controllers\Admin\DonationController;
use App\Modules\Membership\Http\Controllers\Admin\GroupController;
use App\Modules\Membership\Http\Controllers\Admin\MemberController;
use App\Modules\Membership\Http\Controllers\Admin\PaywallController;
use App\Modules\Membership\Http\Controllers\Admin\PlanController;
use App\Modules\Membership\Http\Controllers\Admin\PromptController;
use App\Modules\Platform\Http\Middleware\RequireTwoFactor;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', RequireTwoFactor::class])->prefix('admin/membership')->name('admin.membership.')->group(static function (): void {
    Route::middleware('can:'.Permission::MembershipManage->value)->group(static function (): void {
        Route::resource('plans', PlanController::class)->except(['show', 'destroy'])->names('plans');
        Route::put('settings', [PlanController::class, 'settings'])->name('settings');
        Route::put('invoicing', [PlanController::class, 'invoicing'])->name('invoicing');
        Route::resource('prompts', PromptController::class)->except('show')->names('prompts');
        Route::put('donations/settings', [DonationController::class, 'settings'])->name('donations.settings');
        Route::get('paywall', [PaywallController::class, 'edit'])->name('paywall');
        Route::put('paywall', [PaywallController::class, 'update'])->name('paywall.update');
        Route::resource('groups', GroupController::class)->except(['create', 'show'])->names('groups');
        Route::post('groups/{group}/invite', [GroupController::class, 'invite'])->middleware('throttle:10,1')->name('groups.invite');
        Route::delete('groups/{group}/members/{member}', [GroupController::class, 'removeMember'])->name('groups.members.destroy');
        Route::delete('groups/{group}/invites/{invite}', [GroupController::class, 'revokeInvite'])->name('groups.invites.destroy');
    });

    Route::middleware('can:'.Permission::MembersView->value)->group(static function (): void {
        Route::get('members', [MemberController::class, 'index'])->name('members.index');
        Route::get('donations', [DonationController::class, 'index'])->name('donations.index');
        Route::get('members/{membership}', [MemberController::class, 'show'])->name('members.show');
        Route::post('members/{membership}/cancel', [MemberController::class, 'cancel'])->middleware('password.confirm')->name('members.cancel');
        Route::post('invoices/{invoice}/retry', [MemberController::class, 'retryInvoice'])->middleware('throttle:10,1')->name('invoices.retry');
    });
});

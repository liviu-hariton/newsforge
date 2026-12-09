<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers;

use App\Models\User;
use App\Modules\Platform\Data\AlertType;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

/** The admin's notifications: the list, opening one, and each person's alert choices. */
final class NotificationController
{
    public function index(Request $request): View
    {
        return view('platform.notifications.index', [
            'notifications' => $this->user($request)->notifications()->paginate(30),
        ]);
    }

    /** The bell's dropdown, refreshed when an alert arrives over Reverb. */
    public function latest(Request $request): JsonResponse
    {
        $user = $this->user($request);

        return response()->json([
            'unread' => $user->unreadNotifications()->count(),
            'html' => view('platform.notifications.items', ['notifications' => $user->notifications()->limit(8)->get()])->render(),
        ]);
    }

    public function open(Request $request, string $notification): RedirectResponse
    {
        $found = $this->user($request)->notifications()->whereKey($notification)->first();
        abort_unless($found instanceof DatabaseNotification, 404);
        $found->markAsRead();
        $url = is_string($found->data['url'] ?? null) ? $found->data['url'] : route('admin.notifications.index');

        // Only addresses on this site: a stored link never sends anyone elsewhere.
        $home = rtrim(url('/'), '/');

        return $url === $home || str_starts_with($url, $home.'/') ? redirect()->to($url) : to_route('admin.notifications.index');
    }

    public function readAll(Request $request): RedirectResponse
    {
        $this->user($request)->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', __('platform.alerts.all_read'));
    }

    public function settings(Request $request): View
    {
        return view('platform.notifications.settings', ['user' => $this->user($request), 'types' => AlertType::cases()]);
    }

    public function save(Request $request): RedirectResponse
    {
        $user = $this->user($request);
        $prefs = [];

        foreach (AlertType::cases() as $type) {
            $prefs[$type->value] = ['mail' => $request->boolean('mail.'.$type->value), 'browser' => $request->boolean('browser.'.$type->value)];
        }

        $user->notification_prefs = $prefs;
        $user->save();

        return to_route('admin.notifications.settings')->with('status', __('platform.alerts.saved'));
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Push\Http\Controllers;

use Illuminate\Http\Response;

/** The service worker that shows alerts and opens the story on a click. It does nothing else: no caching, no fetch. */
final readonly class ServiceWorkerController
{
    public function __invoke(): Response
    {
        $script = <<<'JS'
            self.addEventListener('push', (event) => {
                let data = {};
                try { data = event.data ? event.data.json() : {}; } catch (e) { data = {}; }
                const title = typeof data.title === 'string' ? data.title : '';
                if (title === '') { return; }
                event.waitUntil(self.registration.showNotification(title, {
                    body: typeof data.body === 'string' ? data.body : '',
                    tag: typeof data.tag === 'string' ? data.tag : undefined,
                    icon: '/newsforge/icon-192.png',
                    data: { url: typeof data.url === 'string' ? data.url : '/' },
                }));
            });

            self.addEventListener('notificationclick', (event) => {
                event.notification.close();
                const target = new URL(event.notification.data && event.notification.data.url ? event.notification.data.url : '/', self.location.origin);
                // Only this site's own pages open from an alert.
                const url = target.origin === self.location.origin ? target.href : self.location.origin + '/';
                event.waitUntil(self.clients.openWindow(url));
            });
            JS;

        return response($script, 200, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Cache-Control' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

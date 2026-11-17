<?php

declare(strict_types=1);

namespace App\Modules\Audience\Support;

use App\Modules\Platform\Contracts\Editions;
use Illuminate\Http\Request;

/** The edition a reader page is served in: the `{edition}` prefix, else the default; sets the app locale. */
final readonly class ReaderLocale
{
    public function __construct(private Editions $editions) {}

    public function resolve(Request $request): string
    {
        $edition = $request->route('edition');
        $locale = $this->editions->default();

        if (is_string($edition)) {
            abort_unless($this->editions->isEnabled($edition) && $edition !== $locale, 404);
            $locale = $edition;
        }

        app()->setLocale($locale);

        return $locale;
    }
}

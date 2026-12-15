<?php

declare(strict_types=1);

namespace App\Modules\Wire\Http\Controllers;

use App\Modules\Platform\Contracts\PublicWeb;
use App\Modules\Wire\Actions\PollSource;
use App\Modules\Wire\Models\WireItem;
use App\Modules\Wire\Models\WireSource;
use App\Modules\Wire\Readers\Formats;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Settings → Wire sources (wire.manage): the feeds the wire desk reads. */
final readonly class SourceController
{
    public function index(): View
    {
        $counts = DB::table('wire_items')->where('status', WireItem::NEW)->groupBy('source_id')->selectRaw('source_id, count(*) as total')
            ->pluck('total', 'source_id')->map(static fn (mixed $total): int => is_numeric($total) ? (int) $total : 0)->all();

        return view('wire.sources', ['sources' => WireSource::query()->orderBy('name')->get(), 'counts' => $counts, 'formats' => Formats::keys()]);
    }

    public function store(Request $request, PublicWeb $web): RedirectResponse
    {
        $source = WireSource::query()->create($this->validated($request, $web));
        activity('wire')->causedBy($request->user())->performedOn($source)->log('wire source added');

        return to_route('admin.wire.sources.index')->with('status', __('wire.sources.added', ['name' => $source->name]));
    }

    public function update(Request $request, PublicWeb $web, WireSource $source): RedirectResponse
    {
        $data = $this->validated($request, $web);

        // A blank key field keeps the stored one; "clear" removes it.
        if ($data['auth_header'] === null && ! $request->boolean('clear_auth')) {
            unset($data['auth_header']);
        }

        $source->update($data + ['is_active' => $request->boolean('is_active')]);
        activity('wire')->causedBy($request->user())->performedOn($source)->log('wire source changed');

        return to_route('admin.wire.sources.index')->with('status', __('wire.sources.saved', ['name' => $source->name]));
    }

    public function poll(PollSource $poll, WireSource $source): RedirectResponse
    {
        $new = $poll->handle($source);

        return $source->last_error === null
            ? to_route('admin.wire.sources.index')->with('status', trans_choice('wire.sources.polled', $new, ['count' => $new, 'name' => $source->name]))
            : to_route('admin.wire.sources.index')->withErrors(['source' => __('wire.sources.failed', ['name' => $source->name, 'error' => $source->errorText()])]);
    }

    public function destroy(Request $request, WireSource $source): RedirectResponse
    {
        activity('wire')->causedBy($request->user())->withProperties(['source' => $source->name])->log('wire source removed');
        $source->delete();

        return to_route('admin.wire.sources.index')->with('status', __('wire.sources.removed', ['name' => $source->name]));
    }

    /** @return array{name: string, format: string, url: string|null, auth_header: string|null, interval_minutes: int} */
    private function validated(Request $request, PublicWeb $web): array
    {
        $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'format' => ['required', Rule::in(Formats::keys())],
            'url' => ['nullable', 'required_unless:format,demo', 'url:https,http', 'max:2048'],
            'auth_header' => ['nullable', 'string', 'max:2000'],
            'interval_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
        ], [], ['url' => __('wire.sources.url')]);

        $url = $request->filled('url') ? $request->string('url')->trim()->value() : null;
        validator([], [])->after(static function (Validator $validator) use ($url, $web): void {
            if ($url !== null && ! $web->allows($url)) {
                $validator->errors()->add('url', __('wire.sources.url_private'));
            }
        })->validate();

        return [
            'name' => $request->string('name')->trim()->value(),
            'format' => $request->string('format')->value(),
            'url' => $url,
            'auth_header' => $request->filled('auth_header') ? $request->string('auth_header')->trim()->value() : null,
            'interval_minutes' => $request->integer('interval_minutes'),
        ];
    }
}

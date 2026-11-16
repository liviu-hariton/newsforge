<?php

declare(strict_types=1);

namespace App\Modules\Media\Http\Controllers;

use App\Enums\Permission;
use App\Modules\Media\Actions\DeleteMedia;
use App\Modules\Media\Actions\UpdateMedia;
use App\Modules\Media\Actions\UploadMedia;
use App\Modules\Media\Contracts\MediaUsages;
use App\Modules\Media\Http\Requests\MediaRequest;
use App\Modules\Media\Http\Requests\MediaUploadRequest;
use App\Modules\Media\Models\MediaItem;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class MediaController
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->value();
        $filter = $request->string('filter')->value();
        $items = MediaItem::query()->with('media')
            ->when($search !== '', static fn (Builder $q): Builder => $q->where(static fn (Builder $q) => $q->where('title', 'ILIKE', '%'.$search.'%')
                ->orWhere('credit', 'ILIKE', '%'.$search.'%')
                ->orWhereRaw('caption::text ILIKE ?', ['%'.$search.'%'])
                ->orWhereRaw('keywords::text ILIKE ?', ['%'.$search.'%'])))
            ->when($filter === 'private', static fn (Builder $q): Builder => $q->where('is_private', true))
            ->when($filter === 'expiring', static fn (Builder $q): Builder => $q->whereNotNull('licence_expires_on')->where('licence_expires_on', '<=', now()->addDays(30)))
            ->when($filter === 'ai', static fn (Builder $q): Builder => $q->where('is_ai_generated', true))
            ->latest('id')
            ->paginate(min(96, max(24, $request->integer('per_page', 48))))->withQueryString();

        return view('media.index', ['items' => $items, 'search' => $search, 'filter' => $filter]);
    }

    public function store(MediaUploadRequest $request, UploadMedia $upload): RedirectResponse
    {
        $files = array_values(array_filter((array) $request->file('files', []), static fn (mixed $file): bool => $file instanceof UploadedFile));
        $userId = $request->user()?->getAuthIdentifier();

        foreach ($files as $file) {
            $upload->handle($file, is_int($userId) ? $userId : null, $request->boolean('is_private'));
        }

        return to_route('admin.media.index')->with('status', trans_choice('media.uploaded', count($files), ['count' => count($files)]));
    }

    public function edit(MediaItem $item, MediaUsages $usages): View
    {
        return view('media.edit', ['item' => $item, 'uses' => $usages->usedBy($item->id)]);
    }

    public function update(MediaRequest $request, UpdateMedia $update, MediaItem $item): RedirectResponse
    {
        $this->authorizeChange($request, $item);
        $update->handle($item, $request->media());

        return to_route('admin.media.edit', $item)->with('status', __('media.saved'));
    }

    public function destroy(Request $request, DeleteMedia $delete, MediaItem $item): RedirectResponse
    {
        $this->authorizeChange($request, $item);
        $delete->handle($item);

        return to_route('admin.media.index')->with('status', __('media.deleted'));
    }

    /**
     * Images for the pickers in the editor and forms (newest first, searchable).
     */
    public function picker(Request $request): JsonResponse
    {
        $search = $request->string('q')->trim()->value();
        $items = MediaItem::query()->with('media')
            ->when($search !== '', static fn (Builder $q): Builder => $q->where(static fn (Builder $q) => $q->where('title', 'ILIKE', '%'.$search.'%')->orWhere('credit', 'ILIKE', '%'.$search.'%')->orWhereRaw('caption::text ILIKE ?', ['%'.$search.'%'])))
            ->latest('id')->limit(30)->get();

        return response()->json($items->map(static fn (MediaItem $item): array => [
            'id' => $item->id,
            'title' => $item->title,
            'credit' => $item->credit,
            'private' => $item->is_private,
            'thumb' => route('admin.media.preview', [$item, 'thumb']),
        ])->values()->all());
    }

    /**
     * Staff see every image, embargoed ones included, through here: the
     * private disk has no public URL.
     */
    public function preview(MediaItem $item, string $size = 'thumb'): StreamedResponse
    {
        $file = $item->file();
        abort_unless($file instanceof Media, 404);

        $conversion = $size === 'original' || ! $file->hasGeneratedConversion($size) ? '' : $size;
        $disk = $conversion === '' ? $file->disk : ($file->conversions_disk ?? $file->disk);
        $path = $conversion === '' ? $file->getPathRelativeToRoot() : $file->getPathRelativeToRoot($conversion);

        return response()->stream(static function () use ($disk, $path): void {
            $stream = Storage::disk($disk)->readStream($path);

            if (is_resource($stream)) {
                fpassthru($stream);
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $conversion === '' ? (string) $file->mime_type : 'image/webp',
            'Cache-Control' => 'private, max-age=600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Uploaders change their own images; others need media.manage. */
    private function authorizeChange(Request $request, MediaItem $item): void
    {
        $user = $request->user();
        abort_unless($user !== null && ($user->can(Permission::MediaManage->value) || $item->uploaded_by === $user->getAuthIdentifier()), 403);
    }
}

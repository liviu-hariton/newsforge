@php
    use App\Modules\Planning\Support\PlanningRules;
    $item = $card['item'];
    $story = $card['story'];
    $stage = $card['stage'];
    $initials = fn (?string $name) => $name ? collect(preg_split('/\s+/', $name))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') : '';
@endphp
<article class="card nf-plan-card">
    <div class="card-body">
        <div class="nf-plan-card__meta">
            @if ($item->desk_id && isset($deskNames[$item->desk_id]))<span class="nf-plan-card__desk">{{ $deskNames[$item->desk_id] }}</span>@endif
            @if ($item->due_at)<span class="nf-num">{{ __('planning.due', ['time' => $item->due_at->timezone($tz)->format($item->due_at->timezone($tz)->isToday() ? 'H:i' : 'j M, H:i')]) }}</span>@endif
            @if ($item->length)<span>{{ $item->length }}</span>@endif
            @if ($item->format->value !== 'text')<span><x-icon :name="$item->format->icon()" :size="14" class="me-1" />{{ $item->format->label() }}</span>@endif
            @if ($story && $story->isEmbargo && $story->status === App\Modules\Content\Data\ArticleStatus::Scheduled)<span class="badge bg-warning-lt"><x-icon name="nf-embargo" :size="14" class="me-1" />{{ __('planning.embargo', ['time' => $story->publishedAt?->timezone($tz)->format('j M, H:i')]) }}</span>@endif
            @if ($stage)<x-stage-badge :kind="$stage->kind->badge()">{{ $stage->label }}</x-stage-badge>@elseif ($story && $story->status === App\Modules\Content\Data\ArticleStatus::Scheduled)<x-stage-badge kind="ready">{{ $story->status->label() }}</x-stage-badge>@endif
        </div>
        <h3 class="nf-plan-card__title">
            @if ($story)<a href="{{ $story->editUrl }}">{{ $story->headline }}</a>@elseif (PlanningRules::canEdit($user, $item))<a href="{{ route('admin.planning.edit', $item) }}">{{ $item->title }}</a>@else{{ $item->title }}@endif
        </h3>
        @if ($item->angle)<p class="nf-plan-card__angle">{{ \Illuminate\Support\Str::limit($item->angle, 140) }}</p>@endif
        <div class="nf-plan-card__people">
            @if ($item->assignee)
                <span class="d-inline-flex align-items-center gap-1"><span class="avatar avatar-xs">{{ $initials($item->assignee->name) }}</span>{{ $item->assignee->name }}</span>
            @elseif ($item->pitcher)
                <span class="text-secondary">{{ __('planning.pitched_by', ['name' => $item->pitcher->name]) }}</span>
            @endif
            @if ($item->photographer)
                <span class="text-secondary"><x-icon name="photo" :size="14" class="me-1" />{{ $item->photographer->name }}</span>
            @elseif ($item->needs_photo)
                <span class="text-warning"><x-icon name="photo" :size="14" class="me-1" />{{ __('planning.photo_needed') }}</span>
            @endif
        </div>
        @if (! $story && (PlanningRules::canStart($user, $item) || PlanningRules::canEdit($user, $item)))
            <div class="nf-plan-card__actions">
                @if (PlanningRules::canStart($user, $item))
                    <form method="POST" action="{{ route('admin.planning.start', $item) }}">@csrf<button type="submit" class="btn btn-sm">{{ __('planning.start') }}</button></form>
                @endif
                @if (PlanningRules::canEdit($user, $item))
                    <a href="{{ route('admin.planning.edit', $item) }}" class="btn btn-sm btn-ghost-secondary">{{ PlanningRules::canAssign($user) && ! $item->assignee_id ? __('planning.assign') : __('planning.edit') }}</a>
                @endif
            </div>
        @endif
    </div>
</article>

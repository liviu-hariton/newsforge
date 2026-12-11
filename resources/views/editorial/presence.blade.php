{{-- Who else has the story open, and who holds the editing lock (mockups/ScreenEditor "Also here"). --}}
<div class="nf-presence" x-data="nfPresence(@js([
        'story' => $articleId,
        'me' => $me,
        'canEdit' => $canEdit,
        'realtime' => $realtime,
        'csrf' => csrf_token(),
        'beat' => route('admin.editorial.stories.lock.beat', $articleId),
        'takeOver' => route('admin.editorial.stories.lock.take-over', $articleId),
        'release' => route('admin.editorial.stories.lock.release', $articleId),
    ]))">
    <div class="nf-presence__bar" x-show="others.length" x-cloak>
        <span class="small text-secondary">{{ __('editorial.presence.also_here') }}</span>
        <ul class="nf-presence__people">
            <template x-for="person in others" :key="person.id">
                <li class="avatar avatar-sm" :title="person.name"><span x-text="initials(person.name)" aria-hidden="true"></span><span class="visually-hidden" x-text="person.name"></span></li>
            </template>
        </ul>
    </div>

    {{-- x-show sits on a wrapper: Bootstrap's d-flex is !important and would beat Alpine's display: none. --}}
    <div x-show="holder && holder.id !== {{ $me }}" x-cloak>
        <div class="alert alert-warning d-flex align-items-center gap-3 flex-wrap" role="status">
            <x-icon name="pencil" :size="20" />
            <div class="flex-fill">
                <strong x-text="holder?.name"></strong> {{ __('editorial.presence.editing') }}
                <span x-show="takenBy">{{ __('editorial.presence.taken_note') }}</span>
            </div>
            @if ($canEdit)
                <button type="button" class="btn btn-sm" x-on:click="takeOver()" :disabled="busy">{{ __('editorial.presence.take_over') }}</button>
            @endif
        </div>
    </div>
</div>

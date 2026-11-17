{{-- The workflow panel's forms (its controls point at them with form=…). --}}
@inject('workflows', 'App\Modules\Editorial\Support\Workflows')
@php($state = $workflows->state($articleId))
@foreach ($state->desk->workflow->stages as $stage)
    <form method="POST" action="{{ route('admin.editorial.stories.move', $articleId) }}" id="wf-move-{{ $stage->id }}" hidden>@csrf<input type="hidden" name="stage_id" value="{{ $stage->id }}"></form>
@endforeach
<form method="POST" action="{{ route('admin.editorial.stories.move', $articleId) }}" id="wf-back" hidden>@csrf</form>
<form method="POST" action="{{ route('admin.editorial.stories.desk', $articleId) }}" id="wf-desk-form" hidden>@csrf</form>
<form method="POST" action="{{ route('admin.editorial.stories.notes.store', $articleId) }}" id="wf-note-form" hidden>@csrf</form>
@foreach ($state->desk->checks as $check)
    <form method="POST" action="{{ route('admin.editorial.stories.sign', [$articleId, $check]) }}" id="wf-sign-{{ $check->id }}" hidden>@csrf</form>
    <form method="POST" action="{{ route('admin.editorial.stories.withdraw', [$articleId, $check]) }}" id="wf-withdraw-{{ $check->id }}" hidden>@csrf</form>
@endforeach
@foreach (App\Modules\Editorial\Models\Note::query()->where('article_id', $articleId)->whereNull('resolved_at')->pluck('id') as $noteId)
    <form method="POST" action="{{ route('admin.editorial.stories.notes.resolve', [$articleId, $noteId]) }}" id="wf-resolve-{{ $noteId }}" hidden>@csrf</form>
@endforeach

<form method="POST" action="{{ route('admin.contacts.link', $articleId) }}" id="contact-link" hidden>@csrf</form>
@foreach ($linked as $contactId)
    <form method="POST" action="{{ route('admin.contacts.unlink', [$articleId, $contactId]) }}" id="contact-unlink-{{ $contactId }}" hidden>@csrf @method('DELETE')</form>
@endforeach

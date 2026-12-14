<form method="POST" action="{{ route('admin.fronts.headline-tests.start', $articleId) }}" id="headline-test-start" hidden>@csrf</form>
@if ($running)
    <form method="POST" action="{{ route('admin.fronts.headline-tests.end', $running) }}" id="headline-test-keep-a" hidden>@csrf<input type="hidden" name="keep" value="a"></form>
    <form method="POST" action="{{ route('admin.fronts.headline-tests.end', $running) }}" id="headline-test-keep-b" hidden>@csrf<input type="hidden" name="keep" value="b"></form>
@endif

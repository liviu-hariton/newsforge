@props(['action', 'name', 'question', 'confirm'])
{{--
    Delete through the shared confirmation. The question says what is lost and
    the button repeats the consequence (DESIGN.md §11):
    <x-delete-button :action="route('admin.products.destroy', $product)" :name="$product->name"
        :question="__('catalog.products.confirm_delete', ['name' => $product->name, 'stores' => 3])"
        :confirm="__('catalog.products.delete')" />
--}}
<form method="POST" action="{{ $action }}" class="d-inline" data-confirm="{{ $question }}" data-confirm-button="{{ $confirm }}">
    @csrf
    @method('DELETE')
    <button type="submit" {{ $attributes->class(['btn btn-icon btn-ghost-danger']) }} data-bs-toggle="tooltip" title="{{ __('platform.delete') }}"
            aria-label="{{ __('platform.delete_named', ['name' => $name]) }}">
        <x-icon name="trash" :size="20" />
    </button>
</form>

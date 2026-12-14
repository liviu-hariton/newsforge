<datalist id="{{ $id }}">
    @foreach ($options as $option)
        <option value="{{ $option['value'] }}">{{ $option['path'] }}</option>
    @endforeach
</datalist>

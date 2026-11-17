{{-- Each genre's own fields (genre_data), shown for the genre chosen above. --}}
@php($data = old('genre_data', $article->genre_data ?? []))
@foreach (\App\Modules\Content\Data\Genre::cases() as $genreCase)
    @if ($genreCase->fields() !== [])
        <div class="nf-panel__group" x-show="genre === '{{ $genreCase->value }}'" x-cloak>
            @foreach ($genreCase->fields() as $fieldName)
                @php($name = 'genre_data['.$fieldName.']')
                @if ($fieldName === 'item_type')
                    <x-form.field :name="$name" type="select" :label="__('content.editor.genre_fields.'.$fieldName)" x-bind:disabled="genre !== '{{ $genreCase->value }}'">
                        @foreach (__('content.editor.item_types') as $value => $label)
                            <option value="{{ $value }}" @selected(($data[$fieldName] ?? null) === $value)>{{ $label }}</option>
                        @endforeach
                    </x-form.field>
                @elseif (in_array($fieldName, ['ingredients', 'steps'], true))
                    <x-form.field :name="$name" type="textarea" rows="4" :label="__('content.editor.genre_fields.'.$fieldName)" :value="$data[$fieldName] ?? null" x-bind:disabled="genre !== '{{ $genreCase->value }}'" />
                @else
                    <x-form.field :name="$name" :type="in_array($fieldName, ['born_on', 'died_on'], true) ? 'date' : (in_array($fieldName, ['rating', 'prep_minutes', 'cook_minutes'], true) ? 'number' : ($fieldName === 'sponsor_url' ? 'url' : 'text'))"
                        :label="__('content.editor.genre_fields.'.$fieldName)" :value="$data[$fieldName] ?? null" :required="$fieldName === 'sponsor_name'" step="any" x-bind:disabled="genre !== '{{ $genreCase->value }}'" />
                @endif
            @endforeach
        </div>
    @endif
@endforeach

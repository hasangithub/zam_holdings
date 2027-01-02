{{--
Reusable item picker (TomSelect JS/CSS must be loaded by the page or layout).
@include('partials.item-picker', ['id' => 'itemPicker', 'items' => $items])
Optional: 'name' => 'selected_items', 'selected' => old('selected_items', [])
--}}
<select id="{{ $id }}" class="form-control item-picker" multiple @isset($name) name="{{ $name }}[]" @endisset>
    @foreach($items as $item)
        @php
                    $value = data_get($item, 'item_id') ?? data_get($item, 'id');
            $code = (string) data_get($item, 'item_code');
            $parts = explode('-', $code);
            $altCode = count($parts) === 3 ? "{$parts[0]}-{$parts[2]}-{$parts[1]}" : '';
        @endphp
        <option value="{{ $value }}" data-meta="{{ json_encode($item) }}" data-item-code="{{ $code }}"
            data-alt-code="{{ $altCode }}" data-category="{{ data_get($item, 'category.name') }}"
            @selected(in_array($value, $selected ?? []))>
            {{ data_get($item, 'item_name') ?? data_get($item, 'name') }}
        </option>
    @endforeach
</select>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const element = document.getElementById(@json($id));

            if (typeof TomSelect === 'undefined') {
                console.error('TomSelect library is not loaded');
                return;
            }

            const meta = {};
            Array.from(element.options).forEach(o => meta[o.value] = JSON.parse(o.dataset.meta));

            const code = id => String(meta[id].item_code || '');
            const sort = ids => [...ids].sort(function (a, b) {
                if (!code(a) !== !code(b)) return code(a) ? -1 : 1;
                return code(a).localeCompare(code(b), undefined, { numeric: true });
            });

            // Put options in item_code order before TomSelect reads them
            const byValue = new Map(Array.from(element.options, o => [o.value, o]));
            sort(byValue.keys()).forEach(id => element.appendChild(byValue.get(id)));

            const select = new TomSelect(element, {
                plugins: ['remove_button'],
                maxItems: null,
                maxOptions: null,
                hideSelected: true,
                closeAfterSelect: false,
                placeholder: 'Search and select items...',
                dropdownParent: 'body',
                searchField: ['text', 'itemCode', 'altCode', 'category'],
                sortField: [{ field: '$order' }]
            });

            window.itemPickers = window.itemPickers || {};
            window.itemPickers[element.id] = {
                ids: () => sort(select.items),              // selected, in item_code order
                data: id => meta[id],                       // full item record
                remove: id => select.removeItem(id, true),
                selectAll: () => select.setValue(sort(Object.keys(meta)), true)
            };
        });
    </script>
@endpush
@php
    $productRows = old('products', $productRows ?? []);
    if ($productRows instanceof \Illuminate\Support\Collection) {
        $productRows = $productRows->all();
    }
    $productRows = is_array($productRows) && count($productRows) ? $productRows : [[]];
    $compact = $compact ?? false;
@endphp
<div data-product-list>
    <div data-product-rows>
        @foreach($productRows as $index => $product)
            <div class="row g-2 align-items-end mb-2" data-product-row data-index="{{ $index }}">
                <div class="col-6 col-md-3">
                    <label class="form-label {{ $compact ? 'small' : '' }}">Make</label>
                    <input name="products[{{ $index }}][product_make]" value="{{ data_get($product, 'product_make') }}" class="form-control {{ $compact ? 'form-control-sm' : '' }}" maxlength="100">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label {{ $compact ? 'small' : '' }}">Model</label>
                    <input name="products[{{ $index }}][product_model]" value="{{ data_get($product, 'product_model') }}" class="form-control {{ $compact ? 'form-control-sm' : '' }}" maxlength="100">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label {{ $compact ? 'small' : '' }}">Capacity</label>
                    <input name="products[{{ $index }}][product_capacity]" value="{{ data_get($product, 'product_capacity') }}" class="form-control {{ $compact ? 'form-control-sm' : '' }}" maxlength="60">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label {{ $compact ? 'small' : '' }}">Serial Number</label>
                    <input name="products[{{ $index }}][serial_number]" value="{{ data_get($product, 'serial_number') }}" class="form-control {{ $compact ? 'form-control-sm' : '' }} dup-check" maxlength="100">
                </div>
                <div class="col-12 col-md-1">
                    <button type="button" class="btn btn-outline-danger {{ $compact ? 'btn-sm' : '' }} w-100" data-remove-product aria-label="Remove product">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>
        @endforeach
    </div>
    <button type="button" class="btn btn-sm btn-outline-secondary" data-add-product><i class="bi bi-plus"></i> Add another product</button>
</div>
@once
    @push('scripts')
        <script>
            document.querySelectorAll('[data-product-list]').forEach(list => {
                const rows = list.querySelector('[data-product-rows]');
                let nextIndex = Math.max(...Array.from(rows.children, row => Number(row.dataset.index))) + 1;

                list.addEventListener('click', event => {
                    const addButton = event.target.closest('[data-add-product]');
                    const removeButton = event.target.closest('[data-remove-product]');

                    if (addButton) {
                        const row = rows.firstElementChild.cloneNode(true);
                        row.dataset.index = nextIndex;
                        row.querySelectorAll('input').forEach(input => {
                            input.name = input.name.replace(/products\[\d+\]/, `products[${nextIndex}]`);
                            input.value = '';
                        });
                        nextIndex++;
                        rows.appendChild(row);
                    }

                    if (removeButton) {
                        const row = removeButton.closest('[data-product-row]');
                        if (rows.children.length === 1) {
                            row.querySelectorAll('input').forEach(input => input.value = '');
                        } else {
                            row.remove();
                        }
                    }
                });
            });
        </script>
    @endpush
@endonce

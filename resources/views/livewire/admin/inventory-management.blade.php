<div>
    <h1 style="position:absolute;margin:0"><x-screen-reader-text>Inventory</x-screen-reader-text></h1>
    @if(session('success'))
    <div class="alert alert-success">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
        <span>{{ session('success') }}</span>
    </div>
    @endif
    @if(session('error'))
    <div class="alert alert-error">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <span>{{ session('error') }}</span>
    </div>
    @endif
    @if(session('csv_error'))
    <div class="alert alert-error">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <span>{{ session('csv_error') }}</span>
    </div>
    @endif

    {{-- Tab Navigation --}}
    <div class="page-header" style="border-bottom:1px solid var(--color-border);padding-bottom:0.875rem;margin-bottom:1.25rem;">
        <div style="display:flex;gap:0.5rem;flex-wrap:wrap;align-items:center;">
            @foreach(['products'=>'Products','categories'=>'Categories','brands'=>'Brands'] as $t=>$label)
            <button wire:click="$set('tab','{{ $t }}')" class="btn {{ $tab===$t ? 'btn-accent' : 'btn-ghost' }} btn-sm">{{ $label }}</button>
            @endforeach
        </div>
        @if($tab==='products')
        <button wire:click="$set('showModal',true)" class="btn btn-accent">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Add product
        </button>
        @endif
    </div>

    {{-- Products Tab --}}
    @if($tab==='products')

    @if($errors->has('csv_file'))
        <div class="alert alert-error">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <span>{{ $errors->first('csv_file') }}</span>
        </div>
    @endif

    {{-- CSV Import Box --}}
    <div class="card" style="margin-bottom:1.25rem;padding:1rem 1.25rem;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:1rem;">
        <div style="display:flex;align-items:center;gap:0.75rem;">
            <div style="width:36px;height:36px;border-radius:6px;background:var(--color-surface2);border:1px solid var(--color-border);display:flex;align-items:center;justify-content:center;color:var(--color-accent-text);flex-shrink:0;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
            </div>
            <div>
                <h4 style="font-weight:600;margin:0;color:var(--color-text);font-size:0.9375rem;">Bulk import from CSV</h4>
                <p style="margin:0.15rem 0 0;font-size:0.78rem;color:var(--color-muted);">Upload products, categories, unit prices, and opening stock quantities</p>
            </div>
        </div>
        <div style="display:flex;align-items:center;gap:0.75rem;flex-wrap:wrap;">
            <button type="button" wire:click="downloadSampleCsv" class="btn btn-ghost btn-sm">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                Sample CSV
            </button>
            <form method="POST" action="{{ route('admin.inventory.import-csv') }}" enctype="multipart/form-data"
                  style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;"
                  onsubmit="this.querySelector('button[type=submit]').disabled=true; this.querySelector('.csv-btn-text').textContent='Importing...';">
                @csrf
                <input type="file" name="csv_file" id="csv_file_input" accept=".csv,.txt"
                       style="font-size:0.75rem;color:var(--color-muted);max-width:220px;">
                <button type="submit" class="btn btn-primary btn-sm">
                    <span class="csv-btn-text">Upload &amp; import</span>
                </button>
            </form>
        </div>
    </div>

    <div style="display:flex;gap:0.75rem;margin-bottom:1rem;flex-wrap:wrap;">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search name, SKU, or barcode" class="form-input" style="flex:1;min-width:250px;">
        <select wire:model.live="filterCatId" class="form-input" style="width:190px;">
            <option value="0">All categories</option>
            @foreach($categories as $c) <option value="{{ $c->id }}">{{ $c->name }}</option> @endforeach
        </select>
    </div>

    <div class="card" style="padding:0;overflow:hidden;">
        <div class="table-responsive">
            <table class="tbl" style="min-width:1000px;white-space:nowrap;">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>SKU / Barcode</th>
                        <th>Category / HSN</th>
                        <th style="text-align:right;">Stock</th>
                        <th style="text-align:right;">Cost</th>
                        <th style="text-align:right;">Price</th>
                        <th>GST</th>
                        <th>Status</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($products as $p)
                    <tr>
                        <td>
                            <div style="font-weight:500;color:var(--color-text);">{{ $p->name }}</div>
                            <div style="font-size:0.72rem;color:var(--color-muted);margin-top:2px;">
                                {{ $p->brand->name ?? 'Unbranded' }}
                            </div>
                        </td>
                        <td class="mono" style="font-size:0.75rem;">
                            <div style="display:flex;flex-direction:column;gap:2px;">
                                <span><span style="color:var(--color-muted);">SKU:</span> <span style="color:var(--color-text);">{{ $p->sku }}</span></span>
                                <span><span style="color:var(--color-muted);">BAR:</span> <span style="color:var(--color-accent-text);">{{ $p->barcode }}</span></span>
                            </div>
                        </td>
                        <td>
                            <span class="badge" style="background:var(--color-surface2);color:var(--color-text-secondary);border:1px solid var(--color-border);">
                                {{ $p->category->name ?? 'General' }}
                            </span>
                            @if($p->hsn_code)
                                <div class="mono" style="font-size:0.7rem;color:var(--color-muted);margin-top:3px;">HSN: {{ $p->hsn_code }}</div>
                            @endif
                        </td>
                        <td style="text-align:right;">
                            @if($p->stock_balance <= 0)
                                <span class="badge badge-danger mono tabular">Out of stock</span>
                            @elseif((float) $p->stock_balance <= ($p->reorder_level ?? 5))
                                <span class="badge badge-warning mono tabular">Low ({{ number_format((float) $p->stock_balance) }} {{ $p->baseUnit->short_name ?? 'pcs' }})</span>
                            @else
                                <span class="badge badge-success mono tabular">{{ number_format((float) $p->stock_balance) }} {{ $p->baseUnit->short_name ?? 'pcs' }}</span>
                            @endif
                        </td>
                        <td class="mono tabular" style="text-align:right;color:var(--color-muted);">
                            ₹{{ number_format((float) $p->cost_price, 2) }}
                        </td>
                        <td class="mono tabular" style="text-align:right;font-weight:600;color:var(--color-accent-text);">
                            ₹{{ number_format((float) $p->selling_price, 2) }}
                        </td>
                        <td class="mono" style="font-size:0.75rem;">
                            @if($p->taxRate)
                                <span class="text-success" style="font-weight:500;">{{ $p->taxRate->name }} ({{ $p->taxRate->rate }}%)</span>
                            @else
                                <span style="color:var(--color-muted);">Exempt (0%)</span>
                            @endif
                        </td>
                        <td>
                            <button wire:click="toggleActive({{ $p->id }})"
                                class="badge {{ $p->is_active ? 'badge-success' : '' }}"
                                style="cursor:pointer;{{ $p->is_active ? 'border:1px solid rgba(16,185,129,0.25);' : 'background:var(--color-surface2);color:var(--color-muted);border:1px solid var(--color-border);' }}">
                                {{ $p->is_active ? 'Active' : 'Inactive' }}
                            </button>
                        </td>
                        <td style="text-align:right;">
                            <div style="display:inline-flex;gap:0.35rem;">
                                <button wire:click="editProduct({{ $p->id }})" class="btn btn-ghost btn-sm">Edit</button>
                                <button wire:click="deleteProduct({{ $p->id }})" wire:confirm="Are you sure you want to delete this product?" class="btn btn-danger btn-sm">Delete</button>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div style="padding:1rem;border-top:1px solid var(--color-border);">{{ $products->links() }}</div>
    </div>
    @endif

    {{-- Categories Tab --}}
    @if($tab==='categories')
    <div class="grid-2" style="align-items:start;">
        <div class="card">
            <h3 style="font-weight:600;font-size:0.9375rem;margin:0 0 1rem;color:var(--color-text);">{{ $editingCatId ? 'Edit category' : 'New category' }}</h3>
            <form wire:submit.prevent="saveCategory" style="display:grid;gap:0.75rem;">
                <div><label class="form-label">Name</label><input type="text" wire:model="catName" class="form-input"></div>
                <div style="display:flex;gap:0.5rem;">
                    <button type="submit" class="btn btn-accent">Save</button>
                    @if($editingCatId) <button type="button" wire:click="$set('editingCatId',null)" class="btn btn-ghost">Cancel</button> @endif
                </div>
            </form>
        </div>
        <div class="card">
            <h3 style="font-weight:600;font-size:0.9375rem;margin:0 0 1rem;color:var(--color-text);">Categories</h3>
            @foreach($categories as $c)
            <div style="display:flex;justify-content:space-between;align-items:center;padding:0.55rem 0;border-bottom:1px solid var(--color-border);">
                <span style="font-weight:500;color:var(--color-text);">{{ $c->name }}</span>
                <div>
                    <button wire:click="editCategory({{ $c->id }})" class="btn btn-ghost btn-sm">Edit</button>
                    <button wire:click="deleteCategory({{ $c->id }})" wire:confirm="Delete?" class="btn btn-danger btn-sm" style="margin-left:0.3rem;">Delete</button>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Brands Tab --}}
    @if($tab==='brands')
    <div class="grid-2" style="align-items:start;">
        <div class="card">
            <h3 style="font-weight:600;font-size:0.9375rem;margin:0 0 1rem;color:var(--color-text);">{{ $editingBrandId ? 'Edit brand' : 'New brand' }}</h3>
            <form wire:submit.prevent="saveBrand" style="display:grid;gap:0.75rem;">
                <div><label class="form-label">Name</label><input type="text" wire:model="brandName" class="form-input"></div>
                <div style="display:flex;gap:0.5rem;">
                    <button type="submit" class="btn btn-accent">Save</button>
                    @if($editingBrandId) <button type="button" wire:click="$set('editingBrandId',null)" class="btn btn-ghost">Cancel</button> @endif
                </div>
            </form>
        </div>
        <div class="card">
            <h3 style="font-weight:600;font-size:0.9375rem;margin:0 0 1rem;color:var(--color-text);">Brands</h3>
            @foreach($brands as $b)
            <div style="display:flex;justify-content:space-between;align-items:center;padding:0.55rem 0;border-bottom:1px solid var(--color-border);">
                <span style="font-weight:500;color:var(--color-text);">{{ $b->name }}</span>
                <div>
                    <button wire:click="editBrand({{ $b->id }})" class="btn btn-ghost btn-sm">Edit</button>
                    <button wire:click="deleteBrand({{ $b->id }})" wire:confirm="Delete?" class="btn btn-danger btn-sm" style="margin-left:0.3rem;">Delete</button>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Product Modal --}}
    @if($showModal)
    <div class="modal-overlay">
        <div class="modal-box" style="max-width:620px;max-height:90vh;overflow-y:auto;">
            <h2 class="modal-title">{{ $editingId ? 'Edit product' : 'Add product' }}</h2>
            <form wire:submit.prevent="saveProduct" class="form-grid-2" style="gap:0.875rem;">
                <div style="grid-column:1/-1;"><label class="form-label">Product name</label><input type="text" wire:model="name" class="form-input">@error('name')<span class="form-error">{{ $message }}</span>@enderror</div>
                <div><label class="form-label">SKU</label><input type="text" wire:model="sku" class="form-input mono">@error('sku')<span class="form-error">{{ $message }}</span>@enderror</div>
                <div><label class="form-label">Barcode</label><input type="text" wire:model="barcode" class="form-input mono">@error('barcode')<span class="form-error">{{ $message }}</span>@enderror</div>
                <div><label class="form-label">Category</label><select wire:model="categoryId" class="form-input"><option value="">Select category</option>@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>@error('categoryId')<span class="form-error">{{ $message }}</span>@enderror</div>
                <div><label class="form-label">Brand</label><select wire:model="brandId" class="form-input"><option value="">None</option>@foreach($brands as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></div>
                <div><label class="form-label">Tax rate (GST)</label><select wire:model="taxRateId" class="form-input"><option value="">Tax exempt (0%)</option>@foreach($taxRates as $tr)<option value="{{ $tr->id }}">{{ $tr->name }} ({{ $tr->rate }}%)</option>@endforeach</select>@error('taxRateId')<span class="form-error">{{ $message }}</span>@enderror</div>
                <div><label class="form-label">HSN code</label><input type="text" wire:model="hsnCode" class="form-input mono" placeholder="08081000">@error('hsnCode')<span class="form-error">{{ $message }}</span>@enderror</div>
                <div><label class="form-label">Cost price (₹)</label><input type="number" wire:model="costPrice" step="0.0001" class="form-input mono">@error('costPrice')<span class="form-error">{{ $message }}</span>@enderror</div>
                <div><label class="form-label">Selling price (₹)</label><input type="number" wire:model="sellingPrice" step="0.0001" class="form-input mono">@error('sellingPrice')<span class="form-error">{{ $message }}</span>@enderror</div>
                <div><label class="form-label">Stock balance (base units)</label><input type="number" wire:model="stockBalance" step="1" class="form-input mono">@error('stockBalance')<span class="form-error">{{ $message }}</span>@enderror</div>

                <div>
                    <label class="form-label">Base unit</label>
                    <select wire:model.live="baseUnitId" class="form-input">
                        <option value="">Select base unit</option>
                        @foreach($units as $u)
                            <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->short_name }})</option>
                        @endforeach
                    </select>
                    @error('baseUnitId')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                {{-- Unit Conversions Section --}}
                <div style="grid-column:1/-1;border-top:1px solid var(--color-border);padding-top:0.875rem;margin-top:0.25rem;">
                    <h4 style="font-weight:600;color:var(--color-text);font-size:0.85rem;margin:0 0 0.5rem;">Unit conversions</h4>

                    @if(session()->has('conversion_error'))
                        <div class="text-danger" style="font-size:0.75rem;margin-bottom:0.5rem;">{{ session('conversion_error') }}</div>
                    @endif

                    @php $globals = $this->getGlobalConversions(); @endphp
                    @if(count($globals) > 0)
                        <div style="margin-bottom:0.75rem;">
                            <span style="font-size:0.72rem;font-weight:500;color:var(--color-muted);display:block;margin-bottom:0.25rem;">Global defaults</span>
                            <div style="background:var(--color-accent-soft);border:1px solid rgba(16,185,129,0.22);border-radius:6px;padding:0.5rem 0.65rem;display:flex;flex-direction:column;gap:0.2rem;">
                                @foreach($globals as $gc)
                                    <div class="mono" style="font-size:0.75rem;color:var(--color-accent-text);">
                                        1 {{ $gc->fromUnit->short_name ?? '' }} =
                                        @if($gc->operator === 'multiply')
                                            {{ (float) $gc->factor }}
                                        @else
                                            (1 / {{ (float) $gc->factor }})
                                        @endif
                                        {{ $gc->toUnit->short_name ?? '' }}
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div style="display:flex;gap:0.5rem;align-items:flex-end;margin-bottom:0.75rem;background:var(--color-surface2);border:1px solid var(--color-border);padding:0.75rem;border-radius:6px;">
                        <div style="flex:2;">
                            <label class="form-label" style="font-size:0.72rem;">Conversion unit</label>
                            <select wire:model="newConversionUnitId" class="form-input" style="font-size:0.8rem;padding:0.35rem 0.5rem;">
                                <option value="0">Select unit</option>
                                @foreach($units as $u)
                                    @if($u->id != $baseUnitId)
                                        <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->short_name }})</option>
                                    @endif
                                @endforeach
                            </select>
                            @error('newConversionUnitId')<span class="form-error">{{ $message }}</span>@enderror
                        </div>
                        <div style="flex:1.5;">
                            <label class="form-label" style="font-size:0.72rem;">Operator</label>
                            <select wire:model="newConversionOperator" class="form-input" style="font-size:0.8rem;padding:0.35rem 0.5rem;">
                                <option value="multiply">Multiply (*)</option>
                                <option value="divide">Divide (/)</option>
                            </select>
                            @error('newConversionOperator')<span class="form-error">{{ $message }}</span>@enderror
                        </div>
                        <div style="flex:1.5;">
                            <label class="form-label" style="font-size:0.72rem;">Factor</label>
                            <input type="number" step="0.0001" wire:model="newConversionFactor" class="form-input mono" style="font-size:0.8rem;padding:0.35rem 0.5rem;">
                            @error('newConversionFactor')<span class="form-error">{{ $message }}</span>@enderror
                        </div>
                        <div>
                            <button type="button" wire:click="addConversion" class="btn btn-primary btn-sm" style="height:32px;">+ Add</button>
                        </div>
                    </div>

                    @if(count($selectedConversions) > 0)
                        <div style="background:var(--color-surface2);border:1px solid var(--color-border);border-radius:6px;padding:0.4rem 0.6rem;max-height:120px;overflow-y:auto;">
                            @foreach($selectedConversions as $idx => $c)
                                <div class="mono" style="display:flex;justify-content:space-between;align-items:center;padding:0.25rem 0.25rem;border-bottom:1px solid var(--color-border);font-size:0.75rem;color:var(--color-text-secondary);">
                                    <span>
                                        1 <strong>{{ $c['short_name'] }}</strong> =
                                        @if($c['operator'] == 'multiply')
                                            {{ $c['factor'] }} base units
                                        @else
                                            (1 / {{ $c['factor'] }}) base units
                                        @endif
                                    </span>
                                    <button type="button" wire:click="removeConversion({{ $idx }})" style="background:none;border:none;color:var(--color-danger);font-weight:500;cursor:pointer;font-size:0.75rem;">Remove</button>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p style="font-size:0.75rem;color:var(--color-muted);margin:0;">No alternative conversion units configured</p>
                    @endif
                </div>

                <div style="grid-column:1/-1;display:flex;align-items:center;gap:0.5rem;">
                    <input type="checkbox" wire:model="isActive" id="is_active" style="width:16px;height:16px;">
                    <label for="is_active" class="form-label" style="margin:0;cursor:pointer;">Active in catalog</label>
                </div>
                <div style="grid-column:1/-1;display:flex;gap:0.75rem;">
                    <button type="button" wire:click="$set('showModal',false)" class="btn btn-ghost" style="flex:1;justify-content:center;">Cancel</button>
                    <button type="submit" class="btn btn-accent" style="flex:1;justify-content:center;">Save product</button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>

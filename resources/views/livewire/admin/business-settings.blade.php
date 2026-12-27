<div>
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

    <div class="page-header" style="border-bottom:1px solid var(--color-border);padding-bottom:0.875rem;">
        <div>
            <h1 class="page-title">Business &amp; tax settings</h1>
            <p class="page-subtitle">Store profile, GST details, loyalty rates, and tax slabs</p>
        </div>
    </div>

    <div class="grid-2" style="gap:1.25rem;align-items:start;">
        <div>
            {{-- Business Profile --}}
            <div class="card">
                <h2 style="font-size:0.9375rem;font-weight:600;margin:0 0 1rem;padding-bottom:0.75rem;border-bottom:1px solid var(--color-border);color:var(--color-text);">Business profile</h2>
                <form wire:submit.prevent="saveBusiness" style="display:grid;gap:0.875rem;">
                    <div>
                        <label class="form-label">Shop name</label>
                        <input type="text" wire:model="shopName" class="form-input" placeholder="Green Mart">
                        @error('shopName') <span class="form-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="form-grid-2">
                        <div>
                            <label class="form-label">Phone</label>
                            <input type="text" wire:model="phone" class="form-input mono" placeholder="+91 98765 43210">
                        </div>
                        <div>
                            <label class="form-label">Email</label>
                            <input type="email" wire:model="email" class="form-input" placeholder="shop@email.com">
                        </div>
                    </div>
                    <div>
                        <label class="form-label">Address</label>
                        <input type="text" wire:model="address" class="form-input" placeholder="Street address">
                    </div>
                    <div class="form-grid-2">
                        <div>
                            <label class="form-label">City</label>
                            <input type="text" wire:model="city" class="form-input" placeholder="City">
                        </div>
                        <div>
                            <label class="form-label">State</label>
                            <input type="text" wire:model="state" class="form-input" placeholder="State">
                        </div>
                    </div>

                    <div style="background:var(--color-surface2);border:1px solid var(--color-border);border-radius:6px;padding:0.875rem;display:grid;gap:0.75rem;">
                        <h3 style="font-size:0.8125rem;font-weight:600;color:var(--color-text-secondary);margin:0;">GST details</h3>
                        <div>
                            <label class="form-label">GSTIN</label>
                            <input type="text" wire:model="gstin" class="form-input mono" placeholder="22AAAAA0000A1Z5">
                            @error('gstin') <span class="form-error">{{ $message }}</span> @enderror
                        </div>
                        <div style="display:flex;align-items:center;gap:0.65rem;">
                            <input type="checkbox" wire:model="showGstinOnReceipt" id="show_gstin" style="width:16px;height:16px;cursor:pointer;">
                            <label for="show_gstin" style="font-size:0.8125rem;cursor:pointer;color:var(--color-text-secondary);">Show GSTIN on printed and digital receipts</label>
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div>
                            <label class="form-label">Currency symbol</label>
                            <input type="text" wire:model="currencySymbol" class="form-input mono" placeholder="₹" style="max-width:88px;">
                        </div>
                        <div>
                            <label class="form-label">Currency code</label>
                            <input type="text" wire:model="currencyCode" class="form-input mono" placeholder="INR" style="max-width:108px;">
                        </div>
                    </div>
                    <div>
                        <label class="form-label">Receipt footer message</label>
                        <input type="text" wire:model="receiptFooter" class="form-input" placeholder="Thank you for shopping with us">
                    </div>

                    <button type="submit" class="btn btn-accent" style="justify-content:center;">Save business settings</button>
                </form>
            </div>

            {{-- Loyalty Points Program --}}
            <div class="card" style="margin-top:1.25rem;">
                <h2 style="font-size:0.9375rem;font-weight:600;margin:0 0 1rem;padding-bottom:0.75rem;border-bottom:1px solid var(--color-border);color:var(--color-text);">Loyalty points program</h2>
                <form wire:submit.prevent="saveBusiness" style="display:grid;gap:0.875rem;">
                    <div style="background:var(--color-surface2);border:1px solid var(--color-border);border-radius:6px;padding:0.875rem;display:grid;gap:0.5rem;">
                        <div style="display:flex;align-items:center;gap:0.65rem;">
                            <input type="checkbox" wire:model.live="enableLoyalty" id="enable_loyalty" style="width:16px;height:16px;cursor:pointer;">
                            <label for="enable_loyalty" style="font-size:0.875rem;font-weight:600;cursor:pointer;color:var(--color-text);">Enable loyalty points</label>
                        </div>
                        <p style="font-size:0.75rem;color:var(--color-muted);margin:0;line-height:1.45;">
                            Reward points to enrolled customers on checkout and redeem them for bill discounts.
                        </p>
                    </div>

                    @if($enableLoyalty)
                    <div class="form-grid-2">
                        <div>
                            <label class="form-label">Points per ₹100 spent</label>
                            <input type="number" step="0.01" wire:model="loyaltyEarnRate" class="form-input mono" placeholder="1.00">
                            @error('loyaltyEarnRate') <span class="form-error">{{ $message }}</span> @enderror
                            <p style="font-size:0.7rem;color:var(--color-muted);margin:0.25rem 0 0;">1.0 earns 1 point per ₹100</p>
                        </div>
                        <div>
                            <label class="form-label">Value of 1 point (₹)</label>
                            <input type="number" step="0.01" wire:model="loyaltyRedeemRate" class="form-input mono" placeholder="1.00">
                            @error('loyaltyRedeemRate') <span class="form-error">{{ $message }}</span> @enderror
                            <p style="font-size:0.7rem;color:var(--color-muted);margin:0.25rem 0 0;">1.0 grants ₹1.00 discount per point</p>
                        </div>
                    </div>

                    <div>
                        <label class="form-label">Minimum points to redeem</label>
                        <input type="number" step="1" wire:model="loyaltyMinRedemptionPoints" class="form-input mono" placeholder="0">
                        @error('loyaltyMinRedemptionPoints') <span class="form-error">{{ $message }}</span> @enderror
                    </div>
                    @endif

                    <button type="submit" class="btn btn-primary" style="justify-content:center;">Save loyalty settings</button>
                </form>
            </div>
        </div>

        {{-- Tax Rates --}}
        <div>
            <div class="card">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;">
                    <h2 style="font-size:0.9375rem;font-weight:600;margin:0;color:var(--color-text);">Tax rates / GST slabs</h2>
                    <button wire:click="$set('showTaxModal',true)" class="btn btn-accent btn-sm">+ Add rate</button>
                </div>

                @if($taxRates->count() === 0)
                    <div style="text-align:center;padding:2rem;color:var(--color-muted);">
                        <div style="display:flex;justify-content:center;margin-bottom:0.5rem;color:var(--color-muted);">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1-2-1Z"/><path d="M8 7h8"/><path d="M8 11h8"/><path d="M8 15h5"/></svg>
                        </div>
                        <p style="font-size:0.8125rem;margin:0;">No tax rates configured yet. Add slabs like 0%, 5%, 12%, or 18%.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="tbl" style="min-width:540px;white-space:nowrap;">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th style="text-align:right;">Rate</th>
                                    <th>Default</th>
                                    <th>Status</th>
                                    <th style="text-align:right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($taxRates as $t)
                                <tr>
                                    <td style="font-weight:500;">{{ $t->name }}</td>
                                    <td class="mono tabular" style="text-align:right;font-weight:600;color:var(--color-accent-text);">{{ $t->rate }}%</td>
                                    <td>
                                        @if($t->is_default)
                                        <span class="badge badge-success">Default</span>
                                        @endif
                                    </td>
                                    <td>
                                        <button wire:click="toggleTaxActive({{ $t->id }})"
                                            class="badge {{ $t->is_active ? 'badge-success' : '' }}"
                                            style="cursor:pointer;{{ $t->is_active ? 'border:1px solid rgba(16,185,129,0.25);' : 'background:var(--color-surface2);color:var(--color-muted);border:1px solid var(--color-border);' }}">
                                            {{ $t->is_active ? 'Active' : 'Inactive' }}
                                        </button>
                                    </td>
                                    <td style="text-align:right;">
                                        <button wire:click="editTax({{ $t->id }})" class="btn btn-ghost btn-sm">Edit</button>
                                        <button wire:click="deleteTax({{ $t->id }})" wire:confirm="Delete this tax rate?" class="btn btn-danger btn-sm" style="margin-left:0.25rem;">Delete</button>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- GST Quick Reference Card --}}
            <div class="card" style="margin-top:1.25rem;">
                <h3 style="font-size:0.8125rem;font-weight:600;color:var(--color-text-secondary);margin:0 0 0.75rem;">India GST reference</h3>
                <div style="font-size:0.78rem;color:var(--color-muted);display:grid;gap:0.35rem;">
                    <div style="display:flex;justify-content:space-between;"><span>Fresh fruits &amp; vegetables</span><span class="mono text-success" style="font-weight:600;">0%</span></div>
                    <div style="display:flex;justify-content:space-between;"><span>Packaged food, milk, tea</span><span class="mono text-warning" style="font-weight:600;">5%</span></div>
                    <div style="display:flex;justify-content:space-between;"><span>Butter, ghee, cheese</span><span class="mono text-warning" style="font-weight:600;">12%</span></div>
                    <div style="display:flex;justify-content:space-between;"><span>Biscuits, pastries</span><span class="mono text-danger" style="font-weight:600;">18%</span></div>
                    <div style="display:flex;justify-content:space-between;"><span>Carbonated beverages</span><span class="mono text-danger" style="font-weight:600;">28%</span></div>
                </div>
            </div>
        </div>
    </div>

    {{-- Tax Rate Modal --}}
    @if($showTaxModal)
    <div class="modal-overlay">
        <div class="modal-box" style="max-width:400px;">
            <h2 class="modal-title">{{ $editingTaxId ? 'Edit tax rate' : 'Add tax rate' }}</h2>
            <form wire:submit.prevent="saveTaxRate" style="display:grid;gap:0.875rem;">
                <div>
                    <label class="form-label">Tax name</label>
                    <input type="text" wire:model="taxName" class="form-input" placeholder="GST 5%">
                    @error('taxName') <span class="form-error">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="form-label">Rate (%)</label>
                    <input type="number" wire:model="taxRate" step="0.01" min="0" max="100" class="form-input mono" placeholder="5.00">
                    @error('taxRate') <span class="form-error">{{ $message }}</span> @enderror
                </div>
                <div style="display:flex;align-items:center;gap:0.65rem;">
                    <input type="checkbox" wire:model="taxIsDefault" id="tax_default" style="width:16px;height:16px;cursor:pointer;">
                    <label for="tax_default" style="font-size:0.8125rem;cursor:pointer;">Set as default rate for new products</label>
                </div>
                <div style="display:flex;gap:0.75rem;margin-top:0.25rem;">
                    <button type="button" wire:click="$set('showTaxModal',false)" class="btn btn-ghost" style="flex:1;justify-content:center;">Cancel</button>
                    <button type="submit" class="btn btn-accent" style="flex:1;justify-content:center;">Save</button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>

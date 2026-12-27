<div>
    <x-slot name="title">Super Admin — Stores Directory</x-slot>

    <style>
        .store-actions {
            display: inline-flex;
            justify-content: flex-end;
            gap: 0.5rem;
            flex-wrap: nowrap;
            min-width: 21rem;
        }
        .store-action-btn {
            width: 6.5rem;
            height: 30px;
            justify-content: center;
            padding: 0;
            flex: 0 0 6.5rem;
            white-space: nowrap;
        }
        .reset-password-box {
            background: var(--color-surface2);
            border: 1px solid var(--color-border);
            border-radius: 6px;
            padding: 0.875rem;
            margin-bottom: 1rem;
        }
        .reset-password-value {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            background: var(--color-accent-soft);
            border: 1px solid rgba(16, 185, 129, 0.3);
            border-radius: 6px;
            padding: 0.75rem;
            color: var(--color-text);
            font-family: var(--font-mono);
            font-weight: 600;
            word-break: break-all;
        }
        .share-message-box {
            width: 100%;
            min-height: 156px;
            resize: vertical;
            background: var(--color-surface2);
            border: 1px solid var(--color-border);
            border-radius: 6px;
            color: var(--color-text);
            padding: 0.75rem;
            font-family: var(--font-mono);
            font-size: 0.8rem;
            line-height: 1.5;
        }
        .confirm-modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.58);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 100;
        }
        .confirm-modal {
            background: var(--color-surface);
            border: 1px solid var(--color-border-strong);
            border-radius: 8px;
            padding: 1.25rem;
            max-width: 360px;
            width: 90%;
        }
        .confirm-modal-title {
            font-size: 1rem;
            font-weight: 600;
            color: var(--color-text);
            margin-bottom: 0.5rem;
        }
        .confirm-modal-text {
            color: var(--color-muted);
            font-size: 0.8125rem;
            line-height: 1.45;
            margin-bottom: 1.125rem;
        }
    </style>

    {{-- Confirmation Modal --}}
    @if ($showConfirmResetModal)
        <div class="confirm-modal-backdrop">
            <div class="confirm-modal">
                <div class="confirm-modal-title">Reset store password?</div>
                <div class="confirm-modal-text">
                    Reset the admin password for <strong style="color:var(--color-accent-text);font-weight:600;">{{ $confirmResetStoreName }}</strong>? The new password will be shown once.
                </div>

                <div style="display:flex;gap:0.75rem;margin-top:1rem;">
                    <button type="button" wire:click="closeConfirmResetModal" class="btn btn-ghost" style="flex:1;justify-content:center;">
                        Cancel
                    </button>
                    <button type="button" wire:click="confirmResetPassword" class="btn btn-accent" style="flex:1;justify-content:center;">
                        Reset password
                    </button>
                </div>
            </div>
        </div>
    @endif

    <div class="page-header">
        <div>
            <h1 class="page-title">Stores directory</h1>
            <p class="page-subtitle">Provision tenants, manage store status, and rotate admin credentials</p>
        </div>
        <button wire:click="openRegistrationModal" class="btn btn-accent">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Register store
        </button>
    </div>

    {{-- Control Panel --}}
    <div class="card" style="padding:0.75rem 1rem;margin-bottom:1rem;">
        <div style="display:flex;align-items:center;gap:0.75rem;flex-wrap:wrap;">
            <input type="text"
                   wire:model.live.debounce.300ms="search"
                   placeholder="Search store name, owner, or email"
                   class="form-input"
                   style="max-width:400px;min-width:min(100%,220px);flex:1;">

            <select wire:model.live="statusFilter" class="form-input" style="max-width:180px;min-width:min(100%,160px);cursor:pointer;">
                <option value="all">All statuses</option>
                <option value="active">Active only</option>
                <option value="inactive">Deactivated only</option>
            </select>
        </div>
    </div>

    @if (session()->has('status'))
        <div class="alert alert-success">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    {{-- Stores Table --}}
    <div class="card" style="padding:0;overflow:hidden;">
        <div class="table-responsive">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Store details</th>
                        <th>Owner &amp; contact</th>
                        <th style="text-align:right;">Total sales</th>
                        <th>Status</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($stores as $store)
                    <tr>
                        <td class="mono" style="color:var(--color-muted);">#{{ $store->id }}</td>
                        <td>
                            <div style="font-weight:500;color:var(--color-text);">{{ $store->name }}</div>
                            <div style="font-size:0.75rem;color:var(--color-muted);">{{ $store->email }}</div>
                        </td>
                        <td>
                            <div style="font-weight:500;">{{ $store->owner_name }}</div>
                            <div class="mono" style="font-size:0.75rem;color:var(--color-muted);">{{ $store->phone }}</div>
                        </td>
                        <td class="mono tabular text-success" style="text-align:right;font-weight:600;">
                            ₹{{ number_format($store->total_sales, 2) }}
                        </td>
                        <td>
                            @if ($store->is_active)
                                <span class="badge badge-success">Active</span>
                            @else
                                <span class="badge badge-danger">Deactivated</span>
                            @endif
                        </td>
                        <td style="text-align:right;min-width:21rem;">
                            <div class="store-actions">
                                <button wire:click="toggleStoreStatus({{ $store->id }})"
                                        class="btn btn-ghost btn-sm store-action-btn">
                                    {{ $store->is_active ? 'Deactivate' : 'Activate' }}
                                </button>

                                <button wire:click="openViewStoreModal({{ $store->id }})"
                                        class="btn btn-primary btn-sm store-action-btn">
                                    Details
                                </button>

                                <button type="button"
                                        wire:click="openConfirmResetModal({{ $store->id }})"
                                        class="btn btn-ghost btn-sm store-action-btn">
                                    Reset pass
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" style="text-align:center;padding:2rem;color:var(--color-muted);">No stores match these filters</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($stores->hasPages())
        <div style="padding:1rem;border-top:1px solid var(--color-border);">
            {{ $stores->links() }}
        </div>
        @endif
    </div>

    @if ($showPasswordResetModal)
        @php
            $resetShareFallbackLink = 'mailto:?subject=' . rawurlencode('FastPOS password reset') . '&body=' . rawurlencode($resetPasswordMessage);
        @endphp
        <div class="modal-overlay">
            <div class="modal-box" style="max-width:560px;">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:1rem;margin-bottom:1.125rem;">
                    <h2 class="modal-title" style="margin-bottom:0;">Password reset</h2>
                    <button wire:click="closePasswordResetModal" style="background:none;border:none;color:var(--color-muted);cursor:pointer;padding:4px;display:flex;align-items:center;" aria-label="Close">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </button>
                </div>

                <div class="reset-password-box">
                    <div style="font-size:0.75rem;color:var(--color-muted);font-weight:500;margin-bottom:0.5rem;">New password for {{ $resetStoreName }}</div>
                    <div class="reset-password-value">
                        <span>{{ $resetPassword }}</span>
                    </div>
                </div>

                <div style="margin-bottom:1rem;">
                    <label class="form-label">Message to share</label>
                    <textarea id="reset-password-message" class="share-message-box" readonly>{{ $resetPasswordMessage }}</textarea>
                </div>

                <div style="display:flex;gap:0.75rem;flex-wrap:wrap;">
                    <button
                        type="button"
                        class="btn btn-ghost"
                        style="flex:1;justify-content:center;min-width:140px;"
                        data-copy-target="#reset-password-message"
                    >
                        Copy message
                    </button>

                    <button
                        type="button"
                        class="btn btn-accent"
                        style="flex:1;justify-content:center;min-width:140px;"
                        data-native-share
                        data-share-text="{{ $resetPasswordMessage }}"
                        data-fallback-url="{{ $resetShareFallbackLink }}"
                    >
                        Share message
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- View Store Modal --}}
    @if ($showViewStoreModal && $viewStore)
        @php
            $bs = $viewStore->businessSetting;
        @endphp
        <div class="modal-overlay">
            <div class="modal-box" style="max-width:600px;max-height:90vh;overflow-y:auto;">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:1rem;margin-bottom:1.125rem;">
                    <h2 class="modal-title" style="margin-bottom:0;">Store details: {{ $viewStore->name }}</h2>
                    <button wire:click="closeViewStoreModal" style="background:none;border:none;color:var(--color-muted);cursor:pointer;padding:4px;display:flex;align-items:center;" aria-label="Close">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </button>
                </div>

                <div style="display:grid;gap:1rem;">
                    <div class="reset-password-box" style="margin-bottom:0;">
                        <h3 style="margin:0 0 0.75rem;font-size:0.9rem;font-weight:600;color:var(--color-text);">Store information</h3>
                        <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:0.75rem;">
                            <div>
                                <div style="font-size:0.72rem;color:var(--color-muted);">Store ID</div>
                                <div class="mono" style="font-weight:500;">#{{ $viewStore->id }}</div>
                            </div>
                            <div>
                                <div style="font-size:0.72rem;color:var(--color-muted);">Status</div>
                                <div>
                                    @if ($viewStore->is_active)
                                        <span class="badge badge-success">Active</span>
                                    @else
                                        <span class="badge badge-danger">Deactivated</span>
                                    @endif
                                </div>
                            </div>
                            <div>
                                <div style="font-size:0.72rem;color:var(--color-muted);">Store name</div>
                                <div style="font-weight:500;">{{ $viewStore->name }}</div>
                            </div>
                            <div>
                                <div style="font-size:0.72rem;color:var(--color-muted);">Owner name</div>
                                <div style="font-weight:500;">{{ $viewStore->owner_name }}</div>
                            </div>
                            <div>
                                <div style="font-size:0.72rem;color:var(--color-muted);">Phone</div>
                                <div class="mono" style="font-weight:500;">{{ $viewStore->phone }}</div>
                            </div>
                            <div>
                                <div style="font-size:0.72rem;color:var(--color-muted);">Email</div>
                                <div style="font-weight:500;">{{ $viewStore->email }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="reset-password-box" style="margin-bottom:0;">
                        <h3 style="margin:0 0 0.75rem;font-size:0.9rem;font-weight:600;color:var(--color-text);">Business settings</h3>
                        <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:0.75rem;">
                            <div>
                                <div style="font-size:0.72rem;color:var(--color-muted);">Shop name</div>
                                <div style="font-weight:500;">{{ $bs->shop_name ?? 'N/A' }}</div>
                            </div>
                            <div>
                                <div style="font-size:0.72rem;color:var(--color-muted);">Currency</div>
                                <div class="mono" style="font-weight:500;">{{ $bs->currency_code ?? 'INR' }} ({{ $bs->currency_symbol ?? '₹' }})</div>
                            </div>
                            <div>
                                <div style="font-size:0.72rem;color:var(--color-muted);">Business phone</div>
                                <div class="mono" style="font-weight:500;">{{ $bs->phone ?? 'N/A' }}</div>
                            </div>
                            <div>
                                <div style="font-size:0.72rem;color:var(--color-muted);">Business email</div>
                                <div style="font-weight:500;">{{ $bs->email ?? 'N/A' }}</div>
                            </div>
                            <div style="grid-column:span 2;">
                                <div style="font-size:0.72rem;color:var(--color-muted);">Receipt footer</div>
                                <div style="font-weight:500;">{{ $bs->receipt_footer ?? 'N/A' }}</div>
                            </div>
                            <div style="grid-column:span 2;">
                                <div style="font-size:0.72rem;color:var(--color-muted);">GSTIN on receipt</div>
                                <div style="font-weight:500;">{{ $bs->show_gstin_on_receipt ? 'Yes' : 'No' }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="reset-password-box" style="margin-bottom:0;">
                        <h3 style="margin:0 0 0.75rem;font-size:0.9rem;font-weight:600;color:var(--color-text);">Share store details</h3>
                        <div style="margin-bottom:0.875rem;">
                            <label class="form-label">Message to share</label>
                            <textarea id="view-store-share-message" class="share-message-box" readonly>{{ $viewShareMessage ?? '' }}</textarea>
                        </div>
                        <div style="display:flex;gap:0.75rem;flex-wrap:wrap;">
                            <button
                                type="button"
                                class="btn btn-ghost"
                                style="flex:1;justify-content:center;min-width:140px;"
                                data-copy-target="#view-store-share-message"
                            >
                                Copy message
                            </button>

                            <button
                                type="button"
                                class="btn btn-accent"
                                style="flex:1;justify-content:center;min-width:140px;"
                                data-native-share
                                data-share-text="{{ $viewShareMessage ?? '' }}"
                                data-fallback-url="mailto:?subject={{ rawurlencode('FastPOS store details') }}&body={{ rawurlencode($viewShareMessage ?? '') }}"
                            >
                                Share details
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Registration Modal --}}
    @if ($showModal)
        <div class="modal-overlay">
            <div class="modal-box" style="max-width:500px;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.125rem;">
                    <h2 class="modal-title" style="margin-bottom:0;">Register new store</h2>
                    <button wire:click="$set('showModal', false)" style="background:none;border:none;color:var(--color-muted);cursor:pointer;padding:4px;display:flex;align-items:center;" aria-label="Close">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </button>
                </div>

                @if ($successMessage)
                    @php
                        $modalShareFallbackLink = 'mailto:?subject=' . rawurlencode('FastPOS store login details') . '&body=' . rawurlencode($shareText);
                    @endphp
                    <div class="alert alert-success" style="display:block;padding:0.875rem;margin-bottom:1.125rem;">
                        <div style="font-weight:600;margin-bottom:0.35rem;">Store created</div>
                        <div style="font-size:0.8rem;margin-bottom:0.75rem;">{{ $successMessage }}</div>
                        <button
                            type="button"
                            class="btn btn-accent btn-sm w-full"
                            style="justify-content:center;"
                            data-native-share
                            data-share-text="{{ $shareText }}"
                            data-fallback-url="{{ $modalShareFallbackLink }}"
                        >
                            Share credentials
                        </button>
                    </div>
                @endif

                <form wire:submit.prevent="registerStore" style="display:grid;gap:0.875rem;">
                    <div>
                        <label class="form-label">Store name</label>
                        <input type="text" wire:model="storeName" class="form-input" placeholder="Corner Grocery" required>
                        @error('storeName') <div class="form-error">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label class="form-label">Owner name</label>
                        <input type="text" wire:model="ownerName" class="form-input" placeholder="John Doe" required>
                        @error('ownerName') <div class="form-error">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label class="form-label">Phone number</label>
                        <input type="text" wire:model="phone" class="form-input mono" placeholder="+91 99999 88888" required>
                        @error('phone') <div class="form-error">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label class="form-label">Email address (login)</label>
                        <input type="email" wire:model="email" class="form-input" placeholder="owner@store.com" required>
                        @error('email') <div class="form-error">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label class="form-label">Password</label>
                        <input type="password" wire:model="password" class="form-input" placeholder="Password" required>
                        @error('password') <div class="form-error">{{ $message }}</div> @enderror
                    </div>

                    <div style="display:flex;gap:0.75rem;margin-top:0.5rem;">
                        <button type="button" wire:click="$set('showModal', false)" class="btn btn-ghost" style="flex:1;justify-content:center;">
                            Cancel
                        </button>
                        <button type="submit" class="btn btn-accent" style="flex:1;justify-content:center;">
                            Register store
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

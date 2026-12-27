<div x-data="{ selectedShift: null, showModal: false, openDetails(shift) { this.selectedShift = shift; this.showModal = true; } }">
    <x-slot name="title">Shift Audit Directory</x-slot>

    <style>
        .show-mobile-inline { display: none; }
        .show-mobile-block { display: none; }
        @media (max-width: 768px) {
            .hide-mobile { display: none !important; }
            .show-mobile-inline { display: inline-flex !important; }
            .show-mobile-block { display: block !important; }
            .responsive-tbl { min-width: 100% !important; white-space: normal !important; }
        }
    </style>

    {{-- Top Title Header --}}
    <div class="page-header">
        <div>
            <h1 class="page-title">Shift audit log</h1>
            <p class="page-subtitle">Drawer sessions, tender volume, and cash reconciliation history</p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-ghost btn-sm">
            &larr; Dashboard
        </a>
    </div>

    {{-- Filters Card --}}
    <div class="card" style="padding:0.875rem 1rem;margin-bottom:1rem;">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(155px,1fr));gap:0.75rem;align-items:end;">
            <div>
                <label class="form-label" style="font-size:0.75rem;margin-bottom:0.25rem;">Search cashier or note</label>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cashier name or note" class="form-input" style="height:34px;font-size:0.8rem;padding:0.25rem 0.55rem;">
            </div>
            <div>
                <label class="form-label" style="font-size:0.75rem;margin-bottom:0.25rem;">From date</label>
                <input type="date" wire:model.live="dateFrom" class="form-input mono" style="height:34px;font-size:0.8rem;padding:0.25rem 0.55rem;">
            </div>
            <div>
                <label class="form-label" style="font-size:0.75rem;margin-bottom:0.25rem;">To date</label>
                <input type="date" wire:model.live="dateTo" class="form-input mono" style="height:34px;font-size:0.8rem;padding:0.25rem 0.55rem;">
            </div>
            <div>
                <label class="form-label" style="font-size:0.75rem;margin-bottom:0.25rem;">Shift status</label>
                <select wire:model.live="filterStatus" class="form-input" style="height:34px;font-size:0.8rem;padding:0.25rem 0.55rem;">
                    <option value="">All statuses</option>
                    <option value="open">Open</option>
                    <option value="closed">Closed</option>
                </select>
            </div>
            <div>
                <label class="form-label" style="font-size:0.75rem;margin-bottom:0.25rem;">Reconciliation</label>
                <select wire:model.live="filterDiscrepancy" class="form-input" style="height:34px;font-size:0.8rem;padding:0.25rem 0.55rem;">
                    <option value="">All records</option>
                    <option value="yes">Discrepancies only</option>
                    <option value="no">Balanced only</option>
                </select>
            </div>
            <div>
                <button wire:click="resetFilters" class="btn btn-ghost btn-sm" style="width:100%;justify-content:center;height:34px;">
                    Reset filters
                </button>
            </div>
        </div>
    </div>

    {{-- Shift Audit Table Card --}}
    <div class="card" style="padding:0;overflow:hidden;margin-bottom:1rem;">
        <div class="table-responsive">
            <table class="tbl responsive-tbl" style="margin:0;width:100%;min-width:900px;white-space:nowrap;">
                <thead>
                    <tr>
                        <th>Cashier</th>
                        <th class="hide-mobile">Opened at</th>
                        <th class="hide-mobile">Closed at</th>
                        <th style="text-align:right;">Sales</th>
                        <th style="text-align:right;" class="hide-mobile">Discrepancy</th>
                        <th style="text-align:center;" class="hide-mobile">Status</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($shifts as $s)
                        @php
                            $nameParts = explode(' ', $s->user->name ?? 'User');
                            $initials = strtoupper(substr($nameParts[0], 0, 1) . substr($nameParts[count($nameParts)-1] ?? '', 0, 1));
                            $discrepancy = (float) ($s->cash_discrepancy ?? 0);
                            $isBalanced = $s->cash_discrepancy === null || $discrepancy == 0.00;
                            $hasShortage = $discrepancy < 0;
                            $hasExcess = $discrepancy > 0;
                        @endphp
                        <tr>
                            <td>
                                <div style="display:flex;align-items:center;gap:0.625rem;">
                                    <div class="mono" style="width:28px;height:28px;border-radius:4px;background:var(--color-surface2);border:1px solid var(--color-border);display:flex;align-items:center;justify-content:center;font-weight:600;color:var(--color-text);font-size:0.72rem;flex-shrink:0;">
                                        {{ $initials }}
                                    </div>
                                    <div style="display:flex;flex-direction:column;">
                                        <div style="display:flex;align-items:center;gap:0.35rem;flex-wrap:wrap;">
                                            <span style="font-weight:500;color:var(--color-text);">{{ $s->user->name ?? '—' }}</span>
                                            @if($s->status === 'open')
                                            <span class="badge badge-success show-mobile-inline"><span class="till-dot"></span>Open</span>
                                            @else
                                            <span class="badge show-mobile-inline" style="background:var(--color-surface2);color:var(--color-muted);">Closed</span>
                                            @endif
                                        </div>
                                        <span class="mono" style="font-size:0.68rem;color:var(--color-muted);">ID #{{ $s->user_id }}</span>

                                        <div class="show-mobile-block mono" style="font-size:0.7rem;margin-top:0.25rem;color:var(--color-muted);line-height:1.35;">
                                            <div>
                                                {{ $s->opened_at->format('d M h:i A') }} &ndash;
                                                {{ $s->closed_at ? $s->closed_at->format('d M h:i A') : 'Active' }}
                                            </div>
                                            <div>
                                                <span style="color:{{ $isBalanced ? 'var(--color-muted)' : ($hasShortage ? 'var(--color-danger)' : 'var(--color-success)') }};font-weight:500;">
                                                    @if ($isBalanced)
                                                        Balanced
                                                    @elseif ($hasShortage)
                                                        ₹{{ number_format(abs($discrepancy), 2) }} short
                                                    @elseif ($hasExcess)
                                                        +₹{{ number_format($discrepancy, 2) }} excess
                                                    @endif
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="mono hide-mobile" style="font-size:0.75rem;color:var(--color-muted);">
                                {{ $s->opened_at->format('d M Y, h:i A') }}
                            </td>

                            <td class="mono hide-mobile" style="font-size:0.75rem;color:var(--color-muted);">
                                @if ($s->closed_at)
                                    {{ $s->closed_at->format('d M Y, h:i A') }}
                                @else
                                    <span style="color:var(--color-success);font-weight:500;display:inline-flex;align-items:center;gap:0.35rem;">
                                        <span class="till-dot"></span>
                                        Active shift
                                    </span>
                                @endif
                            </td>

                            <td class="mono tabular" style="text-align:right;font-weight:600;color:var(--color-text);">
                                ₹{{ number_format($s->cash_sales + $s->digital_sales, 2) }}
                            </td>

                            <td class="mono tabular hide-mobile" style="text-align:right;font-weight:500;color:{{ $isBalanced ? 'var(--color-muted)' : ($hasShortage ? 'var(--color-danger)' : 'var(--color-success)') }};">
                                @if ($isBalanced)
                                    Balanced
                                @elseif ($hasShortage)
                                    ₹{{ number_format(abs($discrepancy), 2) }} short
                                @elseif ($hasExcess)
                                    +₹{{ number_format($discrepancy, 2) }} excess
                                @endif
                            </td>

                            <td class="hide-mobile" style="text-align:center;">
                                @if($s->status === 'open')
                                <span class="badge badge-success"><span class="till-dot"></span>Open</span>
                                @else
                                <span class="badge" style="background:var(--color-surface2);color:var(--color-muted);">Closed</span>
                                @endif
                            </td>

                            <td style="text-align:right;">
                                <button type="button" @click="openDetails({
                                            cashier_name: {{ json_encode($s->user->name ?? '—') }},
                                            user_id: '{{ $s->user_id }}',
                                            opened_at: '{{ $s->opened_at->format('d M Y, h:i A') }}',
                                            closed_at: '{{ $s->closed_at ? $s->closed_at->format('d M Y, h:i A') : 'Active shift' }}',
                                            cash_sales: {{ (float) $s->cash_sales }},
                                            digital_sales: {{ (float) $s->digital_sales }},
                                            opening_balance: {{ (float) $s->opening_balance }},
                                            expected_closing_balance: {{ (float) ($s->expected_closing_balance ?? ($s->opening_balance + $s->cash_sales)) }},
                                            actual_closing_balance: {{ $s->actual_closing_balance !== null ? (float) $s->actual_closing_balance : 'null' }},
                                            notes: {{ json_encode($s->notes ?? '') }},
                                            status: '{{ $s->status }}',
                                            discrepancy: {{ $s->cash_discrepancy !== null ? (float) $s->cash_discrepancy : 'null' }}
                                        })"
                                        class="btn btn-ghost btn-sm">
                                    Details
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align:center;padding:2rem;color:var(--color-muted);">No shift audit records match these filters</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination links --}}
    @if ($shifts->hasPages())
        <div class="card" style="padding:0.625rem 1rem;margin-top:0.5rem;">
            {{ $shifts->links() }}
        </div>
    @endif

    {{-- Shift Details Modal --}}
    <div x-show="showModal" class="modal-overlay" style="display:none;" x-transition>
        <div class="modal-box" style="max-width:580px;" @click.away="showModal = false">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;border-bottom:1px solid var(--color-border);padding-bottom:0.625rem;">
                <h3 style="font-size:1rem;font-weight:600;margin:0;color:var(--color-text);">
                    Shift audit details
                </h3>
                <button type="button" @click="showModal = false" style="background:none;border:none;color:var(--color-muted);cursor:pointer;padding:4px;display:flex;align-items:center;" aria-label="Close">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>
            </div>

            <template x-if="selectedShift">
                <div>
                    <div style="background:var(--color-surface2);border:1px solid var(--color-border);padding:0.75rem 0.875rem;border-radius:6px;margin-bottom:0.875rem;display:flex;align-items:center;justify-content:space-between;">
                        <div>
                            <div style="font-weight:600;font-size:0.9375rem;color:var(--color-text);" x-text="selectedShift.cashier_name"></div>
                            <div class="mono" style="font-size:0.72rem;color:var(--color-muted);margin-top:2px;">
                                User ID #<span x-text="selectedShift.user_id"></span>
                            </div>
                        </div>
                        <span class="badge"
                              :class="selectedShift.status === 'open' ? 'badge-success' : ''"
                              :style="selectedShift.status !== 'open' ? 'background:var(--color-surface);color:var(--color-muted);border:1px solid var(--color-border);' : ''"
                              x-text="selectedShift.status === 'open' ? 'Open' : 'Closed'">
                        </span>
                    </div>

                    <div class="form-grid-2" style="margin-bottom:0.875rem;font-size:0.8rem;">
                        <div>
                            <span style="color:var(--color-muted);font-size:0.72rem;font-weight:500;">Opened at</span>
                            <div class="mono" style="font-weight:500;margin-top:2px;color:var(--color-text);" x-text="selectedShift.opened_at"></div>
                        </div>
                        <div>
                            <span style="color:var(--color-muted);font-size:0.72rem;font-weight:500;">Closed at</span>
                            <div class="mono" style="font-weight:500;margin-top:2px;color:var(--color-text);" x-text="selectedShift.closed_at"></div>
                        </div>
                    </div>

                    <div class="form-grid-2" style="margin-bottom:0.875rem;">
                        <div style="background:var(--color-surface2);padding:0.75rem;border-radius:6px;border:1px solid var(--color-border);">
                            <div style="font-weight:600;font-size:0.75rem;color:var(--color-muted);margin-bottom:0.45rem;">Sales breakdown</div>
                            <div style="display:flex;flex-direction:column;gap:0.25rem;font-size:0.8rem;">
                                <div style="display:flex;justify-content:space-between;">
                                    <span style="color:var(--color-muted);">Cash sales</span>
                                    <span class="mono tabular text-success" style="font-weight:500;">₹<span x-text="selectedShift.cash_sales.toFixed(2)"></span></span>
                                </div>
                                <div style="display:flex;justify-content:space-between;">
                                    <span style="color:var(--color-muted);">Digital sales</span>
                                    <span class="mono tabular" style="font-weight:500;color:var(--color-accent-text);">₹<span x-text="selectedShift.digital_sales.toFixed(2)"></span></span>
                                </div>
                                <div style="display:flex;justify-content:space-between;border-top:1px solid var(--color-border);padding-top:0.35rem;margin-top:0.2rem;font-weight:600;">
                                    <span style="color:var(--color-text);">Total volume</span>
                                    <span class="mono tabular" style="color:var(--color-text);">₹<span x-text="(selectedShift.cash_sales + selectedShift.digital_sales).toFixed(2)"></span></span>
                                </div>
                            </div>
                        </div>

                        <div style="background:var(--color-surface2);padding:0.75rem;border-radius:6px;border:1px solid var(--color-border);">
                            <div style="font-weight:600;font-size:0.75rem;color:var(--color-muted);margin-bottom:0.45rem;">Drawer reconciliation</div>
                            <div style="display:flex;flex-direction:column;gap:0.25rem;font-size:0.8rem;">
                                <div style="display:flex;justify-content:space-between;">
                                    <span style="color:var(--color-muted);">Opening float</span>
                                    <span class="mono tabular" style="font-weight:500;">₹<span x-text="selectedShift.opening_balance.toFixed(2)"></span></span>
                                </div>
                                <div style="display:flex;justify-content:space-between;">
                                    <span style="color:var(--color-muted);">Expected closing</span>
                                    <span class="mono tabular" style="font-weight:500;">₹<span x-text="selectedShift.expected_closing_balance.toFixed(2)"></span></span>
                                </div>
                                <div style="display:flex;justify-content:space-between;">
                                    <span style="color:var(--color-muted);">Actual closing</span>
                                    <span class="mono tabular" style="font-weight:600;" x-text="selectedShift.actual_closing_balance !== null ? '₹' + selectedShift.actual_closing_balance.toFixed(2) : '—'"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div style="background:var(--color-surface2);padding:0.75rem;border-radius:6px;border:1px solid var(--color-border);margin-bottom:1rem;font-size:0.8rem;">
                        <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid var(--color-border);padding-bottom:0.4rem;margin-bottom:0.4rem;">
                            <span style="color:var(--color-muted);">Drawer discrepancy</span>
                            <strong class="mono tabular" :style="selectedShift.discrepancy === null || selectedShift.discrepancy === 0 ? 'color:var(--color-muted);' : (selectedShift.discrepancy < 0 ? 'color:var(--color-danger);' : 'color:var(--color-success);')">
                                <template x-if="selectedShift.discrepancy === null || selectedShift.discrepancy === 0">
                                    <span>Balanced</span>
                                </template>
                                <template x-if="selectedShift.discrepancy < 0">
                                    <span>₹<span x-text="Math.abs(selectedShift.discrepancy).toFixed(2)"></span> shortage</span>
                                </template>
                                <template x-if="selectedShift.discrepancy > 0">
                                    <span>+₹<span x-text="selectedShift.discrepancy.toFixed(2)"></span> excess</span>
                                </template>
                            </strong>
                        </div>
                        <div>
                            <div style="font-weight:600;font-size:0.75rem;color:var(--color-muted);margin-bottom:0.2rem;">Shift notes</div>
                            <div style="color:var(--color-text-secondary);line-height:1.4;" x-text="selectedShift.notes || 'No notes recorded for this shift'"></div>
                        </div>
                    </div>

                    <div style="display:flex;justify-content:flex-end;">
                        <button type="button" @click="showModal = false" class="btn btn-ghost btn-sm">Close</button>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>

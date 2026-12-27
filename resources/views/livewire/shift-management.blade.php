<div class="shift-container" style="max-width: 720px; margin: 0 auto; padding: 8px 0; display: flex; flex-direction: column; gap: 16px;">
    <h1 style="position:absolute;margin:0"><x-screen-reader-text>Shift management</x-screen-reader-text></h1>

    @if(session('success') || session('error') || session('warning'))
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
            @if(session('warning'))
                <div class="alert alert-warning">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    <span>{{ session('warning') }}</span>
                </div>
            @endif
        </div>
    @endif

    {{-- Shift Open / Active State --}}
    @if(!$activeShift)
        <div class="card" style="padding: 32px 24px; text-align: center;">
            <div style="width: 40px; height: 40px; border-radius: 10px; background: var(--color-surface2); border: 1px solid var(--color-border); color: var(--color-text-secondary); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 12px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="2" y="4" width="20" height="12" rx="2"/><path d="M6 20h12"/><path d="M12 16v4"/>
                </svg>
            </div>
            <h2 style="font-size: 20px; font-weight: 500; letter-spacing: -0.02em; margin: 0 0 6px 0;">Open your shift</h2>
            <p class="text-muted" style="margin: 0 auto 24px; font-size: 13px; max-width: 340px;">Count the starting cash in your drawer and enter it to begin taking sales.</p>

            <form wire:submit.prevent="openShift" style="text-align: left; max-width: 280px; margin: 0 auto;">
                <label class="form-label">Starting drawer cash (₹)</label>
                <input type="number" wire:model="openingBalance" step="0.01" min="0"
                    class="form-input mono" placeholder="0.00" style="font-size: 20px; text-align: center; font-weight: 500; height: 44px;">
                @error('openingBalance') <span class="form-error">{{ $message }}</span> @enderror

                <button type="submit" class="btn btn-accent" style="width: 100%; margin-top: 12px; height: 40px;">
                    Open shift & go to POS
                </button>
            </form>
        </div>
    @else
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                <div>
                    <h2 style="font-size: 18px; font-weight: 500; letter-spacing: -0.01em; margin: 0 0 2px 0;">Active shift</h2>
                    <p class="text-muted mono" style="margin: 0; font-size: 12px;">Opened {{ $activeShift->opened_at->format('d M Y, h:i A') }}</p>
                </div>
                <span class="badge badge-success">
                    <span class="till-dot" aria-hidden="true"></span>
                    Active till
                </span>
            </div>

            <div class="grid-3" style="margin-bottom: 16px;">
                <div style="background: var(--color-bg-deep); border-radius: 8px; padding: 12px 14px; border: 1px solid var(--color-border);">
                    <div class="text-muted" style="font-size: 12px;">Starting drawer</div>
                    <div class="mono" style="font-size: 18px; font-weight: 500; margin-top: 4px; color: var(--color-text);">₹{{ number_format($activeShift->opening_balance, 2) }}</div>
                </div>
                <div style="background: var(--color-bg-deep); border-radius: 8px; padding: 12px 14px; border: 1px solid var(--color-border);">
                    <div class="text-muted" style="font-size: 12px;">Cash sales</div>
                    <div class="mono" style="font-size: 18px; font-weight: 500; color: var(--color-success); margin-top: 4px;">₹{{ number_format($activeShift->cash_sales, 2) }}</div>
                </div>
                <div style="background: var(--color-bg-deep); border-radius: 8px; padding: 12px 14px; border: 1px solid var(--color-border);">
                    <div class="text-muted" style="font-size: 12px;">Digital sales</div>
                    <div class="mono" style="font-size: 18px; font-weight: 500; color: var(--color-accent-text); margin-top: 4px;">₹{{ number_format($activeShift->digital_sales, 2) }}</div>
                </div>
            </div>

            <div style="display: flex; gap: 8px;">
                <a href="{{ route('pos') }}" class="btn btn-accent" style="flex: 1.4; height: 38px;">
                    Go to POS terminal
                </a>
                <button wire:click="$set('showCloseModal', true)" class="btn btn-danger" style="flex: 1; height: 38px;">
                    Close shift
                </button>
            </div>
        </div>
    @endif

    {{-- Z-Report / Last Closed Shift Receipt --}}
    @php $lastClosed = auth()->user()->shifts()->where('status','closed')->latest()->first(); @endphp
    @if($lastClosed && session('success') && str_contains(session('success'), 'Z-Report'))
        <div class="card mono" id="print-receipt" style="padding: 20px; border-style: dashed; border-color: var(--color-border-strong); background: var(--color-bg-deep);">
            <div style="text-align: center; border-bottom: 1px dashed var(--color-border-strong); padding-bottom: 12px; margin-bottom: 12px;">
                <div style="font-size: 16px; font-weight: 600; color: var(--color-text);">FastPOS</div>
                <div class="text-muted" style="font-size: 12px; margin-top: 2px;">Z-Report — Shift summary</div>
                <div style="font-size: 11px; color: var(--color-muted); margin-top: 2px;">{{ now()->format('d M Y, h:i A') }}</div>
            </div>

            <div style="font-size: 12px; display: flex; flex-direction: column; gap: 6px;">
                <div style="display: flex; justify-content: space-between;"><span class="text-muted">Cashier</span><span style="font-weight: 500;">{{ $lastClosed->user->name }}</span></div>
                <div style="display: flex; justify-content: space-between;"><span class="text-muted">Opened at</span><span>{{ $lastClosed->opened_at->format('h:i A') }}</span></div>
                <div style="display: flex; justify-content: space-between;"><span class="text-muted">Closed at</span><span>{{ $lastClosed->closed_at->format('h:i A') }}</span></div>

                <div style="border-top: 1px dashed var(--color-border-strong); margin: 4px 0;"></div>

                <div style="display: flex; justify-content: space-between;"><span class="text-muted">Opening drawer</span><span>₹{{ number_format($lastClosed->opening_balance, 2) }}</span></div>
                <div style="display: flex; justify-content: space-between;"><span class="text-muted">Cash sales</span><span>₹{{ number_format($lastClosed->cash_sales, 2) }}</span></div>
                <div style="display: flex; justify-content: space-between;"><span class="text-muted">Digital sales</span><span>₹{{ number_format($lastClosed->digital_sales, 2) }}</span></div>
                <div style="display: flex; justify-content: space-between;"><span class="text-muted">Expected drawer</span><span>₹{{ number_format($lastClosed->expected_closing_balance, 2) }}</span></div>
                <div style="display: flex; justify-content: space-between;"><span class="text-muted">Actual counted</span><span>₹{{ number_format($lastClosed->actual_closing_balance, 2) }}</span></div>

                <div style="display: flex; justify-content: space-between; border-top: 1px dashed var(--color-border-strong); margin-top: 4px; padding-top: 8px; font-weight: 500;">
                    <span>Discrepancy</span>
                    <span style="color: {{ $lastClosed->cash_discrepancy == 0 ? 'var(--color-success)' : 'var(--color-danger)' }}">
                        ₹{{ number_format($lastClosed->cash_discrepancy, 2) }}
                    </span>
                </div>
            </div>

            <div style="text-align: center; margin-top: 16px;">
                <button onclick="window.print()" class="btn btn-ghost btn-sm">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                    Print Z-Report
                </button>
            </div>
        </div>
    @endif

    {{-- Recent Shifts Log --}}
    @if($recentShifts->count() > 0)
        <div class="card" style="padding: 0; overflow: hidden;">
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 14px 16px; border-bottom: 1px solid var(--color-border);">
                <h3 style="font-weight: 500; font-size: 14px; margin: 0; color: var(--color-text);">Recent drawer shifts</h3>
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin.shifts') }}" class="btn btn-ghost btn-sm">
                        View shift logs
                    </a>
                @endif
            </div>

            <div class="table-responsive">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Timeline</th>
                            <th style="text-align: right;">Sales</th>
                            <th style="text-align: right;">Discrepancy</th>
                            <th style="text-align: center;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentShifts as $s)
                            <tr>
                                <td style="font-weight: 500;">{{ $s->opened_at->format('d M Y') }}</td>
                                <td class="text-muted mono" style="font-size: 12px;">
                                    {{ $s->opened_at->format('h:i A') }} – {{ $s->closed_at ? $s->closed_at->format('h:i A') : 'Active' }}
                                </td>
                                <td class="mono" style="text-align: right; font-weight: 500;">
                                    ₹{{ number_format($s->cash_sales + $s->digital_sales, 2) }}
                                </td>
                                <td class="mono" style="text-align: right; font-weight: 500; color: {{ ($s->cash_discrepancy ?? 0) == 0 ? 'var(--color-muted)' : 'var(--color-danger)' }}">
                                    {{ $s->cash_discrepancy !== null ? '₹'.number_format($s->cash_discrepancy, 2) : '—' }}
                                </td>
                                <td style="text-align: center;">
                                    <span class="badge {{ $s->status === 'open' ? 'badge-success' : '' }}">
                                        {{ ucfirst($s->status) }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Close Shift Modal --}}
    @if($showCloseModal)
        <div class="modal-overlay">
            <div class="modal-box" style="max-width: 440px;">
                <h3 class="modal-title" style="margin-bottom: 6px;">Close shift & generate Z-Report</h3>
                <p class="text-muted" style="font-size: 13px; line-height: 1.45; margin-bottom: 16px;">
                    Count all cash inside the drawer and enter the exact sum. Mismatches are recorded in the shift audit log.
                </p>

                @if($activeShift)
                    <div style="background: var(--color-bg-deep); border-radius: 8px; padding: 12px 14px; margin-bottom: 16px; font-size: 13px; border: 1px solid var(--color-border);">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 6px;">
                            <span class="text-muted">Opening cash</span>
                            <span class="mono">₹{{ number_format($activeShift->opening_balance, 2) }}</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                            <span class="text-muted">Cash sales</span>
                            <span class="mono" style="color: var(--color-success);">+₹{{ number_format($activeShift->cash_sales, 2) }}</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; border-top: 1px solid var(--color-border); padding-top: 8px;">
                            <span style="font-weight: 500;">Expected cash</span>
                            <span class="mono" style="font-weight: 600; color: var(--color-text);">₹{{ number_format($activeShift->computeExpectedClosing(), 2) }}</span>
                        </div>
                    </div>
                @endif

                <form wire:submit.prevent="closeShift">
                    <label class="form-label">Actual counted cash (₹)</label>
                    <input type="number" wire:model="actualClosingBalance" step="0.01" min="0"
                        class="form-input mono" style="font-size: 20px; text-align: center; font-weight: 500; height: 42px; margin-bottom: 12px;"
                        placeholder="0.00">
                    @error('actualClosingBalance') <span class="form-error">{{ $message }}</span> @enderror

                    <label class="form-label">Audit notes (optional)</label>
                    <textarea wire:model="closeNotes" class="form-input" rows="2" placeholder="Note any drawer mismatch or remarks"></textarea>

                    <div style="display: flex; gap: 8px; margin-top: 16px;">
                        <button type="button" wire:click="$set('showCloseModal', false)" class="btn btn-ghost" style="flex: 1; height: 38px;">Cancel</button>
                        <button type="submit" class="btn btn-danger" style="flex: 1.4; height: 38px;">
                            Confirm & close shift
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

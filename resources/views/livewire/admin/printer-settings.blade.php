<div style="max-width:640px;">
    @if(session('success'))
    <div class="alert alert-success">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    <div class="page-header" style="margin-bottom:1.25rem;">
        <div>
            <h1 class="page-title">Printer settings</h1>
            <p class="page-subtitle">Receipt paper width and print dialog preference</p>
        </div>
    </div>

    <div class="card">
        <form wire:submit.prevent="save" style="display:grid;gap:1.25rem;">
            <div>
                <label class="form-label">Printer format</label>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:0.75rem;margin-top:0.5rem;">
                    @foreach(['standard'=>['label'=>'Standard A4','desc'=>'Full invoice on A4 / Letter'],
                               'thermal_80mm'=>['label'=>'Thermal 80mm','desc'=>'80mm roll receipt printer'],
                               'thermal_58mm'=>['label'=>'Thermal 58mm','desc'=>'58mm compact receipt roll']] as $val=>$info)
                    <label style="border:1.5px solid {{ $type===$val ? 'var(--color-accent)' : 'var(--color-border-strong)' }};border-radius:8px;padding:1rem;cursor:pointer;text-align:center;transition:border-color 0.15s var(--ease-out),background-color 0.15s var(--ease-out);background:{{ $type===$val ? 'var(--color-accent-soft)' : 'transparent' }};">
                        <input type="radio" wire:model.live="type" value="{{ $val }}" style="display:none;">
                        <div style="display:flex;justify-content:center;margin-bottom:0.5rem;color:{{ $type===$val ? 'var(--color-accent-text)' : 'var(--color-muted)' }};">
                            @if($val === 'standard')
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                            @else
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1-2-1Z"/><path d="M8 7h8"/><path d="M8 11h8"/><path d="M8 15h5"/></svg>
                            @endif
                        </div>
                        <div style="font-weight:600;font-size:0.875rem;color:var(--color-text);">{{ $info['label'] }}</div>
                        <div style="font-size:0.75rem;color:var(--color-muted);margin-top:0.2rem;">{{ $info['desc'] }}</div>
                    </label>
                    @endforeach
                </div>
            </div>

            <div style="background:var(--color-surface2);border:1px solid var(--color-border);border-radius:6px;padding:1rem;">
                <div style="display:flex;align-items:center;gap:0.875rem;">
                    <div style="flex:1;">
                        <div style="font-weight:600;font-size:0.875rem;color:var(--color-text);">Print preview modal</div>
                        <div style="font-size:0.78rem;color:var(--color-muted);margin-top:0.2rem;line-height:1.4;">
                            @if($type === 'standard')
                            Show a preview modal before opening the system print dialog (recommended for A4)
                            @else
                            When disabled, receipts print straight through a hidden frame for silent thermal output
                            @endif
                        </div>
                    </div>
                    <label style="position:relative;display:inline-block;width:46px;height:26px;cursor:pointer;flex-shrink:0;">
                        <input type="checkbox" wire:model.live="previewMode" style="opacity:0;width:0;height:0;" id="preview-toggle">
                        <span style="position:absolute;inset:0;background:{{ $previewMode ? 'var(--color-accent)' : 'var(--color-surface)' }};border:1px solid {{ $previewMode ? 'var(--color-accent)' : 'var(--color-border-strong)' }};border-radius:13px;transition:background-color 0.2s var(--ease-out),border-color 0.2s var(--ease-out);">
                            <span style="position:absolute;width:20px;height:20px;background:#ffffff;border-radius:50%;top:2px;left:{{ $previewMode ? '22px' : '2px' }};transition:left 0.2s var(--ease-out);"></span>
                        </span>
                    </label>
                </div>
            </div>

            @if($type !== 'standard')
            <div class="alert alert-warning" style="margin-bottom:0;display:block;">
                <strong style="font-weight:600;display:block;margin-bottom:0.25rem;">Direct thermal printing active</strong>
                After checkout, receipts route automatically to your default {{ $type === 'thermal_80mm' ? '80mm' : '58mm' }} printer without a preview prompt.
            </div>
            @endif

            <button type="submit" class="btn btn-accent" style="width:fit-content;">Save printer settings</button>
        </form>
    </div>
</div>

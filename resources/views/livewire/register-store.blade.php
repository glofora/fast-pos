<main class="login-card">
    <div class="brand-row">
        <span class="brand-mark" aria-hidden="true">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="4" width="18" height="12" rx="2"/>
                <path d="M7 20h10M9 16v4M15 16v4"/>
            </svg>
        </span>
        <h1 class="logo">FastPOS<x-screen-reader-text> — Register your store</x-screen-reader-text></h1>
    </div>
    <div class="tagline">Register your retail store with FastPOS</div>

    @if ($successMessage)
        @php
            $detailsCopy = "Store Name: " . ($registrationDetails['store_name'] ?? '') . "\n"
                . "Owner Name: " . ($registrationDetails['owner_name'] ?? '') . "\n"
                . "Phone: " . ($registrationDetails['phone'] ?? '') . "\n"
                . "WhatsApp Number: " . ($registrationDetails['whatsapp_number'] ?? '') . "\n"
                . "Portal URL: " . ($registrationDetails['portal_url'] ?? '') . "\n"
                . "Login Email: " . ($registrationDetails['login_email'] ?? '') . "\n"
                . "Use your chosen password to sign in.";
            $shareFallbackLink = 'mailto:?subject=' . rawurlencode('FastPOS store registration') . '&body=' . rawurlencode($shareText);
        @endphp

        <div class="success-box">
            <div class="success-icon" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"/>
                </svg>
            </div>
            <div class="success-title">{{ $successMessage }}</div>
            <div class="success-copy">
                Your FastPOS account has been created and is waiting for activation. Our team will contact you shortly.
            </div>

            <div class="success-actions">
                <button type="button" wire:click="openDetailsModal" class="btn-secondary">
                    View details
                </button>

                <button
                    type="button"
                    class="btn-primary"
                    data-native-share
                    data-share-text="{{ $shareText }}"
                    data-fallback-url="{{ $shareFallbackLink }}"
                >
                    Share
                </button>
            </div>
        </div>

        @if ($showDetailsModal)
            <div class="details-modal-backdrop">
                <div class="details-modal">
                    <div class="modal-header">
                        <div class="modal-title">Registration details</div>
                        <button type="button" wire:click="closeDetailsModal" class="modal-close" aria-label="Close">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>
                    </div>

                    <div class="details-list">
                        <div class="details-row">
                            <div class="details-label">Store name</div>
                            <div class="details-value">{{ $registrationDetails['store_name'] ?? '' }}</div>
                        </div>
                        <div class="details-row">
                            <div class="details-label">Owner name</div>
                            <div class="details-value">{{ $registrationDetails['owner_name'] ?? '' }}</div>
                        </div>
                        <div class="details-row">
                            <div class="details-label">Phone</div>
                            <div class="details-value">{{ $registrationDetails['phone'] ?? '' }}</div>
                        </div>
                        <div class="details-row">
                            <div class="details-label">WhatsApp number</div>
                            <div class="details-value">{{ $registrationDetails['whatsapp_number'] ?? '' }}</div>
                        </div>
                        <div class="details-row">
                            <div class="details-label">Portal URL</div>
                            <div class="details-value">{{ $registrationDetails['portal_url'] ?? '' }}</div>
                        </div>
                        <div class="details-row">
                            <div class="details-label">Login email</div>
                            <div class="details-value">{{ $registrationDetails['login_email'] ?? '' }}</div>
                        </div>
                    </div>

                    <textarea id="registration-details-copy" class="copy-textarea" readonly>{{ $detailsCopy }}</textarea>
                    <button type="button" class="btn-secondary" data-copy-target="#registration-details-copy">Copy details</button>
                </div>
            </div>
        @endif

        <div class="success-footer">
            <a href="/login" style="color: var(--color-accent-text); text-decoration: none; font-weight: 500;">
                Go to sign in
            </a>
        </div>
    @else
        <form wire:submit.prevent="register">
            <div class="form-group">
                <label class="form-label" for="storeName">Store name</label>
                <input id="storeName" autocomplete="organization" type="text" wire:model="storeName" class="form-input" placeholder="Corner Mart" required autofocus>
                @error('storeName') <div class="form-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="ownerName">Owner name</label>
                <input id="ownerName" autocomplete="name" type="text" wire:model="ownerName" class="form-input" placeholder="Rahul Sharma" required>
                @error('ownerName') <div class="form-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="phone">Phone number</label>
                <input id="phone" autocomplete="tel" type="text" wire:model="phone" class="form-input" placeholder="+91 98765 43210" required>
                @error('phone') <div class="form-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="whatsappNumber">WhatsApp number</label>
                <input id="whatsappNumber" type="text" wire:model="whatsappNumber" class="form-input" placeholder="+91 98765 43210" required>
                @error('whatsappNumber') <div class="form-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="email">Email address (login)</label>
                <input id="email" autocomplete="username" type="email" wire:model="email" class="form-input" placeholder="owner@cornermart.com" required>
                @error('email') <div class="form-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input id="password" autocomplete="new-password" type="password" wire:model="password" class="form-input" placeholder="Password" required>
                @error('password') <div class="form-error">{{ $message }}</div> @enderror
            </div>

            <!-- Honeypot -->
            <div style="display: none !important; opacity: 0; position: absolute; width: 0; height: 0; z-index: -1;">
                <input type="text" wire:model="honeypot" tabindex="-1" autocomplete="off" placeholder="If you see this, do not fill it">
            </div>

            <!-- Math Captcha -->
            <div class="form-group" style="margin-bottom: 20px;">
                <label class="form-label" for="userCaptchaInput">Security check: {{ $captchaQuestion }}</label>
                <input id="userCaptchaInput" type="text" wire:model="userCaptchaInput" class="form-input" placeholder="Answer" required>
                @error('userCaptchaInput') <div class="form-error">{{ $message }}</div> @enderror
            </div>

            <button type="submit" class="btn-submit">Register store</button>
        </form>

        <div style="margin-top: 20px; text-align: center; font-size: 13px; color: var(--color-muted);">
            <span>Already have a store?</span>
            <a href="/login" style="color: var(--color-accent-text); text-decoration: none; font-weight: 500; margin-left: 4px;">
                Sign in
            </a>
        </div>
    @endif
</main>

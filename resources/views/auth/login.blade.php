<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <x-public-info title="FastPOS | Open-Source Retail POS Software for Stores" :canonical="url('/')" :description="App\Support\FastPosInfo::DESCRIPTION" />
    @include('auth.login-styles')
</head>
<body>
    <main class="login-card">
        @include('auth.login-brand')
        <h1>Sign in to your store register</h1>

        @if (session('status'))
            <div class="status-alert">{{ session('status') }}</div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf
            <div class="form-group">
                <label class="form-label" for="email">Email address</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-input" required autofocus autocomplete="username">
                @error('email') <div class="form-error">{{ $message }}</div> @enderror
            </div>
            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input id="password" type="password" name="password" class="form-input" required autocomplete="current-password">
                @error('password') <div class="form-error">{{ $message }}</div> @enderror
            </div>
            <div class="form-group">
                <label class="form-label" for="captcha">Security check: {{ session('login_captcha_question') }}</label>
                <input id="captcha" type="text" name="captcha" class="form-input" placeholder="Answer" required>
                @error('captcha') <div class="form-error">{{ $message }}</div> @enderror
            </div>
            <button type="submit" class="btn-submit">Sign in</button>
        </form>

        <div class="register-row">
            <span>New store?</span>
            <a href="/register-store">Register your store</a>
            <span aria-hidden="true"> · </span><a href="{{ url('/demo') }}">Try Demo</a>
        </div>

    </main>
    <x-public-links />
</body>
</html>

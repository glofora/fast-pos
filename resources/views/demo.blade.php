<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>FastPOS | Live demo</title>
    @include('auth.login-styles')
</head>
<body>
    <main class="login-card">
        @include('auth.login-brand')
        <h1>Try FastPOS</h1>
        <p class="demo-note">Explore a private demo store for 30 minutes. Choose a role to fill in the demo credentials.</p>
        <div class="role-picker" role="group" aria-label="Demo role">
            @foreach($roles as $email => $role)
                <button type="button" data-email="{{ $email }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $role }}</button>
            @endforeach
        </div>
        @if($errors->any())
            <p class="status-alert" role="alert">{{ $errors->first() }}</p>
        @endif
        <form method="post" autocomplete="off">
            @csrf
            <div class="form-group">
                <label class="form-label" for="email">Demo email</label>
                <input class="form-input" id="email" type="email" name="email" required value="{{ array_key_first($roles) }}">
            </div>
            <div class="form-group">
                <label class="form-label" for="password">Demo password</label>
                <input class="form-input" id="password" name="password" type="password" autocomplete="new-password" required value="{{ $password }}">
            </div>
            <button type="submit" class="btn-submit">Sign in to demo</button>
        </form>
        <div class="register-row"><a href="{{ url('/login') }}">Return to store sign in</a></div>
    </main>
    <script>
        // Logout and expiry both return here. Also clear earlier demo-only keys.
        try {
            for (const storage of [sessionStorage, localStorage]) {
                for (const key of Object.keys(storage)) {
                    if (/^demo_bills_[a-f0-9]{32}$/.test(key)) storage.removeItem(key);
                }
            }
        } catch {}
        const roles = document.querySelectorAll('[data-email]');
        roles.forEach(button => {
            button.onclick = () => {
                roles.forEach(role => role.setAttribute('aria-pressed', String(role === button)));
                document.getElementById('email').value = button.dataset.email;
                document.getElementById('password').value = @js($password);
            };
        });
    </script>
</body>
</html>

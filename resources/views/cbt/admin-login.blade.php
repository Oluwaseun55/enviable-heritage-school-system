<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>CBT Administrator Login</title>
    @vite(['resources/css/app.css','resources/js/app.jsx'])
</head>
<body class="cbt-admin-login">
<main class="cbt-login-card" aria-labelledby="admin-login-title">
    <div class="cbt-brand">
        <img src="{{ $settings['logo'] ?? '/images/enviable-heritage-logo.jfif' }}" alt="{{ $settings['school_name'] ?? 'Enviable Heritage' }} crest">
        <div><strong>{{ $settings['school_name'] ?? 'Enviable Heritage College' }}</strong><small>Secure CBT Administration</small></div>
    </div>
    <h1 id="admin-login-title">Administrator login</h1>
    <p>Authorized school administrators only.</p>
    @if(session('status'))<div class="success" role="status">{{ session('status') }}</div>@endif
    <form method="post" action="{{ route('cbt.admin.authenticate') }}">
        @csrf
        <label>Administrator username
            <input name="username" value="{{ old('username') }}" autocomplete="username" required autofocus>
        </label>
        <label>Password
            <input type="password" name="password" autocomplete="current-password" required>
        </label>
        @if($errors->any())<div class="form-error" role="alert">{{ $errors->first() }}</div>@endif
        <button type="submit">Open CBT Administration</button>
    </form>
    <a class="manager-back-link" href="{{ route('home') }}">Back to school website</a>
</main>
</body>
</html>

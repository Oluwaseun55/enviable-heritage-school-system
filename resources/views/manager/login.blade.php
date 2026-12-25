<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Website Manager Login</title>
    @vite(['resources/css/app.css', 'resources/js/app.jsx'])
</head>
<body class="manager-body manager-login-body">
    <main class="login-card" aria-labelledby="manager-title">
        <div class="manager-login-brand">
            @if(!empty($settings['logo']))
                <img src="{{ $settings['logo'] }}" alt="Enviable Heritage school crest">
            @else
                <span>EH</span>
            @endif
            <div>
                <strong>{{ $settings['school_name'] ?? 'Enviable Heritage' }}</strong>
                <small>Website Management</small>
            </div>
        </div>
        <h1 id="manager-title">Manager sign in</h1>
        <p>Use your administrator account to update the school website.</p>
        @if(session('status'))<div class="success" role="status">{{ session('status') }}</div>@endif
        <form method="post" action="{{ route('manager.authenticate') }}">
            @csrf
            <label>Username or email
                <input type="text" name="username" value="{{ old('username') }}" autocomplete="username" required autofocus>
            </label>
            <label>Password
                <input type="password" name="password" autocomplete="current-password" required>
            </label>
            @if($errors->any())
                <div class="form-error" role="alert">{{ $errors->first() }}</div>
            @endif
            <button type="submit">Open Website Manager</button>
        </form>
        <a class="manager-back-link" href="{{ route('home') }}">Back to public website</a>
    </main>
</body>
</html>

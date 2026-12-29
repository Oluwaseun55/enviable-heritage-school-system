<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Staff Login</title>@vite(['resources/css/app.css','resources/js/app.jsx'])</head>
<body class="cbt-body portal-login-body">
<main class="cbt-login-card portal-login-card">
    <div class="cbt-brand"><img src="/images/enviable-heritage-logo.jfif" alt="Enviable Heritage College crest"><div><strong>Enviable Heritage College</strong><small>Staff CBT and Marks Portal</small></div></div>
    <div class="portal-login-heading"><p>Staff workspace</p><h1>Welcome back</h1><span>Manage your assigned classes, subjects, and student marks securely.</span></div>
    @if(session('status'))<div class="success" role="status">{{ session('status') }}</div>@endif
    <form method="post" action="{{ route('staff.authenticate') }}">
        @csrf
        <label>Staff username<input name="username" value="{{ old('username') }}" autocomplete="username" required autofocus></label>
        <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
        @if($errors->any())<div class="form-error" role="alert">{{ $errors->first() }}</div>@endif
        <button type="submit">Open staff dashboard <span aria-hidden="true">→</span></button>
    </form>
    <a class="manager-back-link" href="{{ route('home') }}">← Back to school website</a>
</main>
</body>
</html>

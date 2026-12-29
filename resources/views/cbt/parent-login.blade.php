<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Parent Login</title>@vite(['resources/css/app.css','resources/js/app.jsx'])</head>
<body class="cbt-body portal-login-body">
<main class="cbt-login-card portal-login-card">
    <div class="cbt-brand"><img src="/images/enviable-heritage-logo.jfif" alt="Enviable Heritage College crest"><div><strong>Enviable Heritage College</strong><small>Parent and Guardian Portal</small></div></div>
    <div class="portal-login-heading"><p>Family access</p><h1>Welcome back</h1><span>Follow your children's progress and view released report cards.</span></div>
    @if(session('status'))<div class="success" role="status">{{ session('status') }}</div>@endif
    <form method="post" action="{{ route('parent.authenticate') }}">
        @csrf
        <label>Phone number<input name="phone" value="{{ old('phone') }}" autocomplete="tel" required></label>
        <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
        @if($errors->any())<div class="form-error" role="alert">{{ $errors->first() }}</div>@endif
        <button type="submit">Open parent dashboard <span aria-hidden="true">→</span></button>
    </form>
    <div class="portal-login-links"><a class="manager-back-link" href="{{ route('parent.signup') }}">Create a parent account</a><a class="manager-back-link" href="{{ route('home') }}">← Back to website</a></div>
</main>
</body>
</html>

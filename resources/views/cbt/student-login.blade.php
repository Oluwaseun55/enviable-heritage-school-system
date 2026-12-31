<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Student Login</title>@vite(['resources/css/app.css','resources/js/app.jsx'])</head>
<body class="cbt-body portal-login-body student-login-page">
<main class="cbt-login-card portal-login-card">
    <div class="cbt-brand"><img src="/images/enviable-heritage-logo.jfif" alt="Enviable Heritage College crest"><div><strong>Enviable Heritage College</strong><small>Student CBT Portal</small></div></div>
    <div class="portal-login-heading"><p>Student workspace</p><h1>Ready to learn?</h1><span>Use your Student ID and password. CBT assessments require the school LAN.</span></div>
    @if(session('status'))<div class="success" role="status">{{ session('status') }}</div>@endif
    <form method="post" action="{{ route('student.authenticate') }}">
        @csrf
        <label>Student ID<input name="student_id" value="{{ old('student_id') }}" autocomplete="username" required autofocus></label>
        <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
        @if($errors->any())<div class="form-error" role="alert">{{ $errors->first() }}</div>@endif
        <button type="submit">Sign in and take test <span aria-hidden="true">→</span></button>
    </form>
    <a class="manager-back-link" href="{{ route('home') }}">← Back to school website</a>
</main>
</body>
</html>

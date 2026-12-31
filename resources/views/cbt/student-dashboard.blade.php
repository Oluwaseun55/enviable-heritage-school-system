<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Student Dashboard</title>
    @vite(['resources/css/app.css','resources/js/app.jsx'])
</head>
<body class="cbt-app role-app student-dashboard-page">
<main class="role-shell">
    <aside class="role-sidebar">
        <div class="role-brand"><img src="/images/enviable-heritage-logo.jfif" alt="School crest"><div><strong>Enviable Heritage</strong><small>Student Portal</small></div></div>
        <nav aria-label="Student navigation">
            <a class="active" href="#tests"><span>◉</span> My assessments</a>
            <a href="#account"><span>⚿</span> Account security</a>
        </nav>
        <a class="role-side-link" href="{{ route('home') }}" target="_blank">View school website</a>
        <form method="post" action="{{ route('student.logout') }}">@csrf<button type="submit" class="role-logout">Sign out</button></form>
    </aside>
    <section class="role-main">
        <header class="role-header">
            <div><p>Student workspace</p><h1>Welcome, {{ $student->name }}</h1></div>
            <div class="role-identity"><strong>{{ $student->student_id }}</strong><small>{{ $student->schoolClass?->name }} {{ $student->schoolClass?->wing }}</small></div>
        </header>
        <section class="portal-overview" aria-label="Student overview">
            <div><span>Assessments</span><strong>{{ $exams->count() }}</strong><small>Available now</small></div>
            <div><span>Class</span><strong>{{ $student->schoolClass?->name ?: '—' }}</strong><small>{{ $student->schoolClass?->wing ? 'Wing '.$student->schoolClass->wing : 'Active student' }}</small></div>
            <div><span>Student ID</span><strong>{{ $student->student_id }}</strong><small>Identity verified</small></div>
        </section>
        @if(session('success'))<div class="success" role="status">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="form-error" role="alert">{{ $errors->first() }}</div>@endif

        <section id="tests" class="role-section">
            <div class="role-section-heading"><div><p>Assessments</p><h2>Available tests and exams</h2></div><span class="count-badge">{{ $exams->count() }} available</span></div>
            <div class="assessment-grid">
                @forelse($exams as $exam)
                    <article class="assessment-card">
                        <div class="assessment-card-top"><span class="type-pill">{{ strtoupper($exam->kind) }}</span><span>{{ $exam->duration_minutes }} min</span></div>
                        <h2>{{ $exam->title }}</h2>
                        <p>{{ $exam->subject?->name }}</p>
                        @if($exam->starts_at || $exam->ends_at)
                            <p class="assessment-schedule">
                                @if($exam->starts_at) Opens {{ $exam->starts_at->format('d M Y, h:i A') }} @endif
                                @if($exam->ends_at)<br>Closes {{ $exam->ends_at->format('d M Y, h:i A') }}@endif
                            </p>
                        @endif
                        @php $attempt=$exam->attempts->first(); @endphp
                        @if($attempt && $attempt->status==='submitted')
                            <a class="result-action" href="{{ route('student.cbt.result',$attempt) }}">View submitted result <span aria-hidden="true">→</span></a>
                        @else
                            <form method="post" action="{{ route('student.cbt.start',$exam) }}">@csrf<button type="submit">{{ $attempt?'Continue assessment':'Start assessment' }} <span aria-hidden="true">→</span></button></form>
                        @endif
                    </article>
                @empty
                    <div class="role-empty"><strong>No assessments available</strong><p>Your teacher or administrator has not published a test for your class yet.</p></div>
                @endforelse
            </div>
        </section>

        <section id="account" class="role-section">
            <div class="role-section-heading"><div><p>Security</p><h2>Change my password</h2></div></div>
            <form method="post" action="{{ route('student.cbt.password') }}" class="role-form">
                @csrf
                <label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
                <label>New password<input type="password" name="password" minlength="8" autocomplete="new-password" required></label>
                <label>Confirm new password<input type="password" name="password_confirmation" minlength="8" autocomplete="new-password" required></label>
                <button type="submit">Update password</button>
            </form>
        </section>
    </section>
</main>
</body>
</html>

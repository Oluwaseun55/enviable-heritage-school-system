<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Parent Dashboard</title>
    @vite(['resources/css/app.css','resources/js/app.jsx'])
</head>
<body class="cbt-app role-app">
<main class="role-shell">
    <aside class="role-sidebar">
        <div class="role-brand"><img src="/images/enviable-heritage-logo.jfif" alt="School crest"><div><strong>Enviable Heritage</strong><small>Parent Portal</small></div></div>
        <nav aria-label="Parent navigation">
            <a class="active" href="#children"><span>♙</span> My children</a>
            <a href="#cards"><span>▤</span> Report cards</a>
            <a href="#account"><span>⚿</span> Account security</a>
        </nav>
        <a class="role-side-link" href="{{ route('home') }}" target="_blank">View school website</a>
        <form method="post" action="{{ route('parent.logout') }}">@csrf<button type="submit" class="role-logout">Sign out</button></form>
    </aside>
    <section class="role-main">
        <header class="role-header">
            <div><p>Parent workspace</p><h1>Welcome, {{ $parent->name }}</h1></div>
            <div class="role-identity"><strong>{{ $students->count() }} {{ $students->count() === 1 ? 'child' : 'children' }}</strong><small>Linked accounts</small></div>
        </header>
        <section class="portal-overview" aria-label="Parent overview">
            <div><span>Linked children</span><strong>{{ $students->count() }}</strong><small>Active accounts</small></div>
            <div><span>Report cards</span><strong>{{ $cards->count() }}</strong><small>Released records</small></div>
            <div><span>Portal access</span><strong>Secure</strong><small>Account protected</small></div>
        </section>
        @if(session('success'))<div class="success" role="status">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="form-error" role="alert">{{ $errors->first() }}</div>@endif

        <section id="children" class="role-section">
            <div class="role-section-heading"><div><p>Family overview</p><h2>My children</h2></div></div>
            <div class="child-grid">
                @forelse($students as $student)
                    <article class="child-card"><div class="child-avatar">{{ strtoupper(substr($student->name,0,1)) }}</div><div><span>{{ $student->schoolClass?->name }} {{ $student->schoolClass?->wing }}</span><h2>{{ $student->name }}</h2><p>Student ID: {{ $student->student_id }}</p></div></article>
                @empty
                    <div class="role-empty"><strong>No linked students</strong><p>Add your child's details using the parent signup page.</p></div>
                @endforelse
            </div>
        </section>

        <section id="cards" class="role-section">
            <div class="role-section-heading"><div><p>Academic records</p><h2>Released report cards</h2></div><span class="count-badge">{{ $cards->count() }} released</span></div>
            <div class="card-record-grid">
                @forelse($cards as $card)
                    <article class="report-card-link"><div class="report-card-icon">▤</div><div><span>{{ strtoupper($card->kind) }}</span><h2>{{ $card->student->name }}</h2><p>{{ $card->term->session }} · {{ $card->term->term }}</p></div><a href="{{ route('parent.card',$card) }}">View card <span aria-hidden="true">→</span></a></article>
                @empty
                    <div class="role-empty"><strong>No report cards released</strong><p>Released report cards will appear here.</p></div>
                @endforelse
            </div>
        </section>

        <section id="account" class="role-section">
            <div class="role-section-heading"><div><p>Security</p><h2>Change my password</h2></div></div>
            <form method="post" action="{{ route('parent.password') }}" class="role-form">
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

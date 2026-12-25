<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Staff Dashboard</title>@vite(['resources/css/app.css','resources/js/app.jsx'])</head>
<body class="cbt-app staff-app">
<main class="cbt-shell">
    <aside class="cbt-sidebar staff-sidebar">
        <div class="cbt-brand cbt-sidebar-brand"><img src="/images/enviable-heritage-logo.jfif" alt="School crest"><div><strong>Enviable Heritage</strong><small>Staff Workspace</small></div></div>
        <nav><a href="#mark-sheets">Mark Sheets</a><a href="#account">Account Settings</a></nav>
        <a class="cbt-side-link" href="{{ route('home') }}" target="_blank">View Website</a>
        <form method="post" action="{{ route('staff.logout') }}">@csrf<button type="submit" class="cbt-logout">Sign out</button></form>
    </aside>
    <section class="cbt-main">
        <header class="cbt-header"><div><p>{{ $staff->title ?? ucfirst(str_replace('_',' ',$staff->role)) }}</p><h1>{{ $staff->name }}</h1></div></header>
        @if(session('success'))<div class="success">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="form-error">{{ $errors->first() }}</div>@endif
        <section id="mark-sheets" class="cbt-panel">
            <div class="panel-heading"><p>Academic work</p><h2>Subject mark sheets</h2></div>
            <form id="sheet-filter" class="cbt-filter">
                <label>Class level<select id="sheet-class">@foreach($classes->unique(fn($class)=>$class->stage.'|'.$class->name) as $class)<option value="{{ $class->id }}">{{ $class->name }} — all wings</option>@endforeach</select></label>
                <label>Subject<select id="sheet-subject">@foreach($subjects as $subject)<option value="{{ $subject->id }}">{{ $subject->name }}</option>@endforeach</select></label>
                <label>Term<select id="sheet-term">@foreach($terms as $term)<option value="{{ $term->id }}">{{ $term->session }} {{ $term->term }}</option>@endforeach</select></label>
                <button type="button" id="open-sheet">Open mark sheet</button>
            </form>
        </section>
        <section id="account" class="cbt-panel">
            <div class="panel-heading"><p>Security</p><h2>Change my password</h2></div>
            <form method="post" action="{{ route('staff.cbt.password') }}" class="cbt-form-grid">
                @csrf
                <label>Current password<input type="password" name="current_password" required></label>
                <label>New password<input type="password" name="password" minlength="8" required></label>
                <label>Confirm new password<input type="password" name="password_confirmation" minlength="8" required></label>
                <button type="submit">Change password</button>
            </form>
        </section>
    </section>
</main>
<script>document.getElementById('open-sheet').addEventListener('click',function(){var c=document.getElementById('sheet-class').value,s=document.getElementById('sheet-subject').value,t=document.getElementById('sheet-term').value;location.href='/staff/cbt/sheet/'+c+'/'+s+'?term_id='+t;});</script>
</body>
</html>

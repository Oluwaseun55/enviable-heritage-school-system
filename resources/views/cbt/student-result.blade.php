<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>CBT Result</title>@vite(['resources/css/app.css','resources/js/app.jsx'])</head>
<body class="cbt-app">
<main class="cbt-result">
    <a class="result-back" href="{{ route('student.cbt.dashboard') }}">← Back to student dashboard</a>
    <div class="result-circle"><strong>{{ $attempt->scaled_score }}</strong><span>marks</span></div>
    <p class="result-kicker">Assessment complete</p>
    <h1>{{ $attempt->exam->title }}</h1>
    <p class="result-subtitle">{{ $attempt->exam->subject?->name }} · {{ $attempt->exam->term?->session }}</p>
    <div class="result-meta"><div><span>Raw score</span><strong>{{ $attempt->raw_score }}</strong></div><div><span>Status</span><strong>{{ ucfirst($attempt->status) }}</strong></div></div>
    <a class="result-action" href="{{ route('student.cbt.dashboard') }}">View more assessments <span aria-hidden="true">→</span></a>
</main>
</body>
</html>

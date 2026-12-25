@extends('public.layout')
@section('title','Report Card Verification')
@section('content')
<section class="page-hero"><div><p>Authenticity check</p><h1>Report Card Verified</h1></div></section>
<section class="content-section"><article class="content-card verification-card"><div class="verified-badge">✓ Genuine</div><p><strong>Student:</strong> {{ $card->student->name }}</p><p><strong>Class:</strong> {{ $card->student->schoolClass?->name }} {{ $card->student->schoolClass?->wing }}</p><p><strong>Term:</strong> {{ $card->term->term }}</p><p><strong>Session:</strong> {{ $card->term->session }}</p><p><strong>Card type:</strong> {{ $card->kind==='mid-term'?'Mid-Term Report':'Terminal Report Card' }}</p></article></section>
@endsection

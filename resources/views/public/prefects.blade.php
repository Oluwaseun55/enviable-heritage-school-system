@extends('public.layout')
@section('title', 'Our Prefects')
@section('content')
<section class="page-hero"><div><p>Student leadership</p><h1>Our Prefects</h1></div></section>
<section class="content-section"><div class="card-grid">@forelse($prefects as $prefect)<article class="person-card">@if($prefect->photo)<img class="prefect-photo" src="{{ $prefect->photo }}" alt="{{ $prefect->name }}">@endif<h3>{{ $prefect->name }}</h3><strong>{{ $prefect->post }}</strong><p>{{ $prefect->session }}</p>@if($prefect->interests)<p><b>Interests:</b> {{ $prefect->interests }}</p>@endif</article>@empty<div class="content-card">Prefect profiles will appear here once added.</div>@endforelse</div></section>
@endsection

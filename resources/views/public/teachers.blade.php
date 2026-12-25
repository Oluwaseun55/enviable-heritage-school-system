@extends('public.layout')
@section('title', 'Our Teachers')
@section('content')
<section class="page-hero"><div><p>Meet our educators</p><h1>Our Teachers</h1></div></section>
<section class="content-section"><div class="card-grid">@forelse($teachers as $teacher)<article class="person-card"><div class="person-avatar">@if($teacher->photo)<img src="{{ $teacher->photo }}" alt="{{ $teacher->name }}">@else{{ collect(explode(' ', $teacher->name))->map(fn($p)=>substr($p,0,1))->take(2)->join('') }}@endif</div><h3>{{ $teacher->name }}</h3>@if($teacher->title)<strong class="staff-title">{{ $teacher->title }}</strong>@endif<p>{{ $teacher->subjects }}</p><small>{{ $teacher->qualification }}</small></article>@empty<div class="content-card">Teacher profiles will appear here once added.</div>@endforelse</div></section>
@endsection

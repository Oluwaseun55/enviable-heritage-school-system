@extends('public.layout')
@section('title', 'Gallery')
@section('content')
<section class="page-hero"><div><p>School memories</p><h1>Gallery</h1></div></section>
<section class="content-section"><div class="card-grid">@forelse($albums as $album)<article class="info-card">@if($album->cover_image)<img class="gallery-cover" src="{{ $album->cover_image }}" alt="{{ $album->title }}">@endif<h3>{{ $album->title }}</h3><p>{{ $album->session }}</p><p>{{ $album->description }}</p></article>@empty<div class="content-card">Photo and video albums will appear here.</div>@endforelse</div></section>
@endsection

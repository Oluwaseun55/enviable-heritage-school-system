@extends('public.layout')
@section('title', 'News and Events')
@section('content')
<section class="page-hero"><div><p>Stay informed</p><h1>News and Events</h1></div></section>
<section class="content-section"><div class="two-column"><div><h2>Latest news</h2>@forelse($news as $post)<article class="info-card"><h3><a href="{{ route('news.post',$post) }}">{{ $post->title }}</a></h3><p>{{ $post->summary }}</p></article>@empty<div class="content-card">No news has been published.</div>@endforelse</div><div><h2>Upcoming events</h2>@forelse($events as $event)<article class="info-card"><h3>{{ $event->title }}</h3><p>{{ $event->starts_at->format('D, j M Y - g:i a') }}</p><p>{{ $event->venue }}</p></article>@empty<div class="content-card">No upcoming events.</div>@endforelse</div></div></section>
@endsection

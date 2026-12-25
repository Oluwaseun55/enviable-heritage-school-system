@extends('public.layout')
@section('title', $post->title)
@section('content')
<section class="page-hero"><div><p>{{ $post->published_at?->format('j M Y') }}</p><h1>{{ $post->title }}</h1></div></section>
<section class="content-section"><article class="content-card"><p>{{ $post->body }}</p></article></section>
@endsection

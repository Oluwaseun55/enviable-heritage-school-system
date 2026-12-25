@extends('public.layout')
@section('title', $title)
@section('content')
<section class="page-hero"><div><p>Enviable Heritage College</p><h1>{{ $title }}</h1></div></section>
<section class="content-section"><div class="content-card">{!! $body !!}</div></section>
@endsection

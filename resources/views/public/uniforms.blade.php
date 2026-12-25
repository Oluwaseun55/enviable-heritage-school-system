@extends('public.layout')
@section('title', 'Uniforms')
@section('content')
<section class="page-hero"><div><p>School identity</p><h1>Uniforms</h1></div></section>
<section class="content-section"><div class="content-card"><p>{{ $settings['uniforms'] ?? 'Official uniform information and photographs can be managed from the Website Manager.' }}</p></div></section>
@endsection

@extends('public.layout')
@section('title', 'Admissions')
@section('content')
<section class="page-hero"><div><p>Join our community</p><h1>Admissions</h1></div></section>
<section class="content-section"><article class="content-card"><h2>How to apply</h2><p>{{ $settings['admissions_requirements'] ?? 'Contact the admissions office for entry requirements, available classes and application instructions.' }}</p><p><strong>Admissions contact:</strong> {{ $settings['admissions_contact'] ?? $settings['phone'] ?? '' }}</p><a class="button" href="{{ route('contact') }}">Contact Admissions</a></article></section>
@endsection

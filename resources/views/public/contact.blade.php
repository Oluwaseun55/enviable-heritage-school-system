@extends('public.layout')
@section('title', 'Contact')
@section('content')
<section class="page-hero"><div><p>Get in touch</p><h1>Contact Us</h1></div></section>
<section class="content-section"><div class="content-card"><p><strong>Address:</strong> {{ $settings['address'] ?? '' }}</p><p><strong>Phone:</strong> {{ $settings['phone'] ?? '' }}</p><p><strong>Email:</strong> {{ $settings['email'] ?? '' }}</p></div></section>
@endsection

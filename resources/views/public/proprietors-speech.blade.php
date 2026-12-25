@extends('public.layout')
@section('title', "Proprietor's Speech")
@section('content')
<section class="page-hero"><div><p>Leadership message</p><h1>Proprietor's Speech</h1></div></section>
<section class="content-section"><article class="content-card proprietor-speech"><div>@if(!empty($settings['proprietor_photo']))<img src="{{ $settings['proprietor_photo'] }}" alt="Proprietor of Enviable Heritage College">@else<span class="speech-placeholder">EH</span>@endif</div><p>{{ $settings['proprietors_speech'] ?? 'Welcome to Enviable Heritage College.' }}</p></article></section>
@endsection

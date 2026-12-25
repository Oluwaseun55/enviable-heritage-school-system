@extends('public.layout')
@section('title', 'About the School')
@section('content')
<section class="page-hero"><div><p>Who we are</p><h1>About Enviable Heritage College</h1></div></section>
<section class="content-section"><article class="content-card">
<h2>About Us</h2><p>{{ $settings['about_us'] ?? 'We provide a balanced education that develops knowledge, character, discipline and confidence.' }}</p>
<h2>Vision</h2><p>{{ $settings['vision'] ?? 'To nurture learners who are academically excellent, morally upright and ready to serve society.' }}</p>
<h2>Mission</h2><p>{{ $settings['mission'] ?? 'To deliver effective teaching and a safe, stimulating environment supported by responsible leadership and strong family partnerships.' }}</p>
<h2>Core Values</h2><p>{{ $settings['core_values'] ?? 'Knowledge, Character, Discipline and Excellence.' }}</p>
</article></section>
@endsection

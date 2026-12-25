@extends('public.layout')
@section('title', 'Academics')
@section('content')
<section class="page-hero"><div><p>Learning</p><h1>Academics</h1></div></section>
<section class="content-section"><div class="content-card"><p>{{ $settings['academics'] ?? '' }}</p></div><div class="academic-grid">
<article class="info-card"><h2>Creche</h2><p>A safe, caring beginning that supports early discovery and social development.</p></article>
<article class="info-card"><h2>Nursery</h2><p>Play-based learning that develops language, early numeracy, creativity and confidence.</p></article>
<article class="info-card"><h2>Primary School</h2><p>A strong foundation in literacy, numeracy, science, technology, values and creativity.</p></article>
<article class="info-card"><h2>Secondary School</h2><p>Junior and senior secondary education: JSS 1–3 and SS 1–3, preparing learners for examinations and future study.</p></article>
</div></section>
@endsection

@extends('public.layout')
@section('title', 'Student Life')
@section('content')
<section class="page-hero"><div><p>Beyond the classroom</p><h1>Student Life</h1></div></section>
<section class="content-section"><div class="content-card"><h2>A Week at Enviable Heritage</h2><p>{{ $settings['student_life'] ?? 'Our students participate in assemblies, clubs, sports, leadership activities, practical learning and community service.' }}</p></div></section>
@endsection

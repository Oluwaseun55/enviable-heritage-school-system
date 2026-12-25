@extends('public.layout')
@section('title', $settings['school_name'] ?? 'Enviable Heritage College')
@section('content')
<div id="home-react"></div>
<script>
window.EH_PUBLIC_DATA = {!! json_encode([
    'schoolName' => $settings['school_name'] ?? 'Enviable Heritage College',
    'motto' => $settings['motto'] ?? 'Knowledge, Character and Excellence',
    'speech' => $settings['proprietors_speech'] ?? '',
    'proprietorPhoto' => $settings['proprietor_photo'] ?? null,
    'primaryColor' => $settings['primary_color'] ?? '#87CEEB',
    'secondaryColor' => $settings['secondary_color'] ?? '#1D77B7',
    'logo' => $settings['logo'] ?? '/images/enviable-heritage-logo.jfif',
    'week' => json_decode($settings['week_at_enviable'] ?? '[]', true),
    'news' => $latestNews,
    'events' => $upcomingEvents,
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
</script>
@endsection

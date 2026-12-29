<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $settings['school_name'] ?? 'Enviable Heritage College')</title>
    <meta name="description" content="Enviable Heritage College - smart education, character and excellence">
    @vite(['resources/css/app.css', 'resources/js/app.jsx'])
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to main content</a>
    <header class="school-header">
        <a class="brand" href="{{ route('home') }}">
            @if(!empty($settings['logo']))
                <img class="brand-mark" src="{{ $settings['logo'] }}" alt="{{ $settings['school_name'] ?? 'Enviable Heritage College' }} logo">
            @else
                <span class="brand-mark">EH</span>
            @endif
            <span>
                <strong>{{ $settings['school_name'] ?? 'Enviable Heritage College' }}</strong>
                <small>{{ $settings['motto'] ?? 'Knowledge, Character and Excellence' }}</small>
            </span>
        </a>
        <button class="menu-toggle" type="button" aria-label="Open navigation" aria-controls="main-nav" aria-expanded="false">Menu</button>
        <nav class="main-nav" id="main-nav" aria-label="Main navigation">
            <a href="{{ route('about') }}">About</a>
            <a href="{{ route('academics') }}">Academics</a>
            <a href="{{ route('student-life') }}">Student Life</a>
            <a href="{{ route('teachers') }}">Teachers</a>
            <a href="{{ route('news') }}">News</a>
            <a href="{{ route('gallery') }}">Gallery</a>
            <a href="{{ route('admissions') }}">Admissions</a>
            <a href="{{ route('student.login') }}">Student Login</a>
            <a class="nav-login" href="{{ route('staff.login') }}">Staff Login</a>
        </nav>
        <div class="accessibility-tools" aria-label="Accessibility settings">
            <button type="button" data-text-size="decrease" aria-label="Decrease text size">A-</button>
            <button type="button" data-text-size="increase" aria-label="Increase text size">A+</button>
            <button type="button" data-high-contrast aria-label="Toggle high contrast">Contrast</button>
        </div>
    </header>
    <main id="main-content">@yield('content')</main>
    <footer>
        <div>
            <strong>{{ $settings['school_name'] ?? 'Enviable Heritage College' }}</strong>
            <p>{{ $settings['address'] ?? '' }}</p>
            @if(!empty($settings['phone']))<p>Phone: {{ $settings['phone'] }}</p>@endif
            @if(!empty($settings['email']))<p>Email: {{ $settings['email'] }}</p>@endif
        </div>
        <div>
            <strong>Quick links</strong>
            <a href="{{ route('contact') }}">Contact</a>
            <a href="{{ route('proprietor-speech') }}">Proprietor's Speech</a>
            <a href="{{ route('prefects') }}">Our Prefects</a>
            <a href="{{ route('uniforms') }}">School Uniform</a>
        </div>
        <div class="footer-social">
            <strong>Follow Enviable Heritage</strong>
            @if(!empty($settings['facebook_url']))<a href="{{ $settings['facebook_url'] }}" target="_blank" rel="noopener">Facebook</a>@endif
            @if(!empty($settings['instagram_url']))<a href="{{ $settings['instagram_url'] }}" target="_blank" rel="noopener">Instagram</a>@endif
            @if(!empty($settings['twitter_url']))<a href="{{ $settings['twitter_url'] }}" target="_blank" rel="noopener">Twitter / X</a>@endif
            @if(!empty($settings['youtube_url']))<a href="{{ $settings['youtube_url'] }}" target="_blank" rel="noopener">YouTube</a>@endif
        </div>
    </footer>
    <script>
    (function () {
        var menu = document.querySelector('.menu-toggle');
        var nav = document.querySelector('.main-nav');
        if (menu && nav) {
            menu.addEventListener('click', function () {
                var open = nav.classList.toggle('is-open');
                menu.setAttribute('aria-expanded', open ? 'true' : 'false');
                menu.textContent = open ? 'Close' : 'Menu';
            });
        }

        var size = Number(localStorage.getItem('eh-text-size') || 100);
        var applySize = function () {
            document.documentElement.style.fontSize = size + '%';
            localStorage.setItem('eh-text-size', String(size));
        };
        document.querySelectorAll('[data-text-size]').forEach(function (button) {
            button.addEventListener('click', function () {
                size = Math.max(90, Math.min(130, size + (button.dataset.textSize === 'increase' ? 10 : -10)));
                applySize();
            });
        });
        applySize();

        var contrast = document.querySelector('[data-high-contrast]');
        if (contrast) {
            contrast.addEventListener('click', function () {
                var active = document.body.classList.toggle('high-contrast');
                contrast.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
        }
    })();
    </script>
</body>
</html>

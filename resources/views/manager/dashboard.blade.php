<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Website Manager - {{ $settings['school_name'] ?? 'Enviable Heritage' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.jsx'])
</head>
<body class="manager-body">
<main class="manager-shell">
    <aside class="manager-sidebar">
        <div class="manager-brand">
            @if(!empty($settings['logo']))
                <img src="{{ $settings['logo'] }}" alt="Enviable Heritage school crest">
            @else
                <span>EH</span>
            @endif
            <div>
                <strong>{{ $settings['school_name'] ?? 'Enviable Heritage' }}</strong>
                <small>Website Manager</small>
            </div>
        </div>
        <nav aria-label="Manager sections">
            <a href="#settings">School Settings</a>
            <a href="#week">A Week</a>
            <a href="#news">News</a>
            <a href="#events">Events</a>
            <a href="#teachers">Staff Profiles</a>
            <a href="#prefects">Prefects</a>
            <a href="#gallery">Gallery</a>
            <a href="{{ route('cbt.admin.dashboard') }}">CBT and Marks</a>
        </nav>
        <form method="post" action="{{ route('manager.logout') }}">
            @csrf
            <button type="submit">Sign out</button>
        </form>
    </aside>

    <section class="manager-content">
        <header class="manager-page-header">
            <div>
                <p>School website control</p>
                <h1>Content Dashboard</h1>
            </div>
            <a href="{{ route('home') }}" target="_blank">View website</a>
        </header>

        @if(session('success'))
            <div class="success" role="status">{{ session('success') }}</div>
        @endif

        <div class="stats" aria-label="Website content totals">
            <div><strong>{{ $newsCount }}</strong><span>News posts</span></div>
            <div><strong>{{ $eventCount }}</strong><span>Events</span></div>
            <div><strong>{{ $teacherCount }}</strong><span>Staff profiles</span></div>
            <div><strong>{{ $albumCount }}</strong><span>Gallery albums</span></div>
        </div>

        <section id="settings" class="manager-panel">
            <div class="panel-heading"><p>Brand and identity</p><h2>School settings</h2></div>
            <form method="post" action="{{ route('manager.settings.save') }}" enctype="multipart/form-data">
                @csrf
                <div class="form-grid">
                    <label>School name<input name="school_name" value="{{ $settings['school_name'] ?? '' }}" required></label>
                    <label>Motto<input name="motto" value="{{ $settings['motto'] ?? '' }}"></label>
                    <label>Address<input name="address" value="{{ $settings['address'] ?? '' }}"></label>
                    <label>Phone<input name="phone" value="{{ $settings['phone'] ?? '' }}"></label>
                    <label>Email<input type="email" name="email" value="{{ $settings['email'] ?? '' }}"></label>
                    <label>Primary colour<input name="primary_color" value="{{ $settings['primary_color'] ?? '#87CEEB' }}"></label>
                    <label>Secondary colour<input name="secondary_color" value="{{ $settings['secondary_color'] ?? '#1D77B7' }}"></label>
                    <label>Admissions contact<input name="admissions_contact" value="{{ $settings['admissions_contact'] ?? '' }}"></label>
                    <label>Facebook page URL<input type="url" name="facebook_url" value="{{ $settings['facebook_url'] ?? '' }}" placeholder="https://facebook.com/yourpage"></label>
                    <label>Instagram page URL<input type="url" name="instagram_url" value="{{ $settings['instagram_url'] ?? '' }}" placeholder="https://instagram.com/yourpage"></label>
                    <label>Twitter/X page URL<input type="url" name="twitter_url" value="{{ $settings['twitter_url'] ?? '' }}" placeholder="https://x.com/yourpage"></label>
                    <label>YouTube channel URL<input type="url" name="youtube_url" value="{{ $settings['youtube_url'] ?? '' }}" placeholder="https://youtube.com/@yourpage"></label>
                </div>
                <label>Proprietor's speech<textarea name="proprietors_speech" rows="5">{{ $settings['proprietors_speech'] ?? '' }}</textarea></label>
                <label>Proprietor's photograph<input type="file" name="proprietor_photo" accept="image/png,image/jpeg,image/webp"></label>
                <label>About Us<textarea name="about_us" rows="5">{{ $settings['about_us'] ?? '' }}</textarea></label>
                <label>Vision<textarea name="vision" rows="4">{{ $settings['vision'] ?? '' }}</textarea></label>
                <label>Mission<textarea name="mission" rows="4">{{ $settings['mission'] ?? '' }}</textarea></label>
                <label>Core Values<textarea name="core_values" rows="3">{{ $settings['core_values'] ?? '' }}</textarea></label>
                <label>Student Life content<textarea name="student_life" rows="5">{{ $settings['student_life'] ?? '' }}</textarea></label>
                <label>Uniform information<textarea name="uniforms" rows="5">{{ $settings['uniforms'] ?? '' }}</textarea></label>
                <label>Academics introduction<textarea name="academics" rows="5">{{ $settings['academics'] ?? '' }}</textarea></label>
                <label>Admissions requirements<textarea name="admissions_requirements" rows="5">{{ $settings['admissions_requirements'] ?? '' }}</textarea></label>
                <button type="submit">Save all website settings</button>
            </form>
        </section>

        <section id="week" class="manager-panel">
            <div class="panel-heading"><p>Homepage highlight</p><h2>A Week at Enviable Heritage</h2></div>
            <form method="post" action="{{ route('manager.settings.save') }}">
                @csrf
                <div class="form-grid">
                    @foreach(['mon'=>'Monday','tue'=>'Tuesday','wed'=>'Wednesday','thu'=>'Thursday','fri'=>'Friday'] as $key=>$label)
                        @php $dayActivity = collect(json_decode($settings['week_at_enviable'] ?? '[]', true))->get($key); @endphp
                        <label>{{ $label }}<input name="week_{{ $key }}" value="{{ old('week_'.$key, $dayActivity['activity'] ?? '') }}" placeholder="Activity for {{ $label }}"></label>
                    @endforeach
                </div>
                @foreach(['school_name','motto','address','phone','email','primary_color','secondary_color','proprietors_speech','logo'] as $key)
                    <input type="hidden" name="{{ $key }}" value="{{ $settings[$key] ?? '' }}">
                @endforeach
                <button type="submit">Save weekly activities</button>
            </form>
        </section>

        <section id="news" class="manager-panel">
            <div class="panel-heading"><p>Announcements</p><h2>Add news</h2></div>
            <form method="post" action="{{ route('manager.news.store') }}">
                @csrf
                <label>Title<input name="title" required></label>
                <label>Summary<textarea name="summary" rows="3"></textarea></label>
                <label>Story<textarea name="body" rows="6" required></textarea></label>
                <label>Publish date<input type="datetime-local" name="published_at"></label>
                <button type="submit">Publish news</button>
            </form>
        </section>

        <section id="events" class="manager-panel">
            <div class="panel-heading"><p>School calendar</p><h2>Add event</h2></div>
            <form method="post" action="{{ route('manager.events.store') }}">
                @csrf
                <div class="form-grid">
                    <label>Title<input name="title" required></label>
                    <label>Date and time<input type="datetime-local" name="starts_at" required></label>
                    <label>Venue<input name="venue"></label>
                </div>
                <label>Description<textarea name="description" rows="4"></textarea></label>
                <button type="submit">Add event</button>
            </form>
        </section>

        <section id="teachers" class="manager-panel">
            <div class="panel-heading"><p>People and leadership</p><h2>Add staff or teacher</h2></div>
            <form method="post" action="{{ route('manager.teachers.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="form-grid">
                    <label>Name<input name="name" required></label>
                    <label>Title or post<select name="staff_title"><option value="">Select a title</option><option>Proprietor</option><option>Principal</option><option>Vice Principal</option><option>Headmistress</option><option>Headmaster</option><option>HOD</option><option>Supervisor</option><option>Coordinator</option><option>Class Teacher</option><option>Subject Teacher</option><option>School Administrator</option><option>ICT Officer</option><option>Bursar</option></select></label>
                    <label>Custom title (if not listed)<input name="custom_title" placeholder="e.g. Head of Primary"></label>
                    <label>Subjects / Department<input name="subjects"></label>
                    <label>Discipline<input name="discipline"></label>
                    <label>Qualification<input name="qualification"></label>
                    <label>Profile photograph<input type="file" name="photo" accept="image/png,image/jpeg,image/webp"></label>
                </div>
                <label>Short message<textarea name="message" rows="3"></textarea></label>
                <button type="submit">Add staff profile</button>
            </form>
        </section>

        <section id="prefects" class="manager-panel">
            <div class="panel-heading"><p>Student leadership</p><h2>Add prefect</h2></div>
            <form method="post" action="{{ route('manager.prefects.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="form-grid">
                    <label>Session<input name="session" placeholder="2026/2027" required></label>
                    <label>Prefect name<input name="name" required></label>
                    <label>Post<input name="post" required></label>
                    <label>Interests<input name="interests"></label>
                </div>
                <label>Ambition<textarea name="ambition" rows="3"></textarea></label>
                <label>Story<textarea name="story" rows="3"></textarea></label>
                <label>Profile photograph<input type="file" name="photo" accept="image/png,image/jpeg,image/webp"></label>
                <button type="submit">Add prefect</button>
            </form>
        </section>

        <section id="gallery" class="manager-panel">
            <div class="panel-heading"><p>Photos and videos</p><h2>Add gallery album</h2></div>
            <form method="post" action="{{ route('manager.gallery.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="form-grid">
                    <label>Album title<input name="title" required></label>
                    <label>Session<input name="session" placeholder="2026/2027"></label>
                    <label>Video URL (optional)<input type="url" name="video_url"></label>
                </div>
                <label>Description<textarea name="description" rows="4"></textarea></label>
                <label>Cover photograph<input type="file" name="cover_image" accept="image/png,image/jpeg,image/webp"></label>
                <button type="submit">Add album</button>
            </form>
        </section>
    </section>
</main>
</body>
</html>

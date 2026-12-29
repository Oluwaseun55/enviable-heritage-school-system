<?php

namespace App\Http\Controllers;

use App\Models\GalleryAlbum;
use App\Models\NewsPost;
use App\Models\Prefect;
use App\Models\SchoolSetting;
use App\Models\SchoolEvent;
use App\Models\TeacherProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class WebsiteManagerController extends Controller
{
    public function loginForm()
    {
        $settings = SchoolSetting::query()->pluck('value', 'key');
        return view('manager.login', ['settings' => $settings]);
    }

    public function login(Request $request)
    {
        $request->validate(['username' => 'required', 'password' => 'required']);
        $admin = \App\Models\User::where('email', $request->username)
            ->orWhere('name', $request->username)
            ->first();
        if (!$admin || !Hash::check($request->password, $admin->password)) {
            return back()->withErrors(['username' => 'Invalid manager login.']);
        }
        $request->session()->put('website_manager_id', $admin->id);
        return redirect()->route('manager.dashboard');
    }

    public function logout(Request $request)
    {
        $request->session()->forget('website_manager_id');
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('manager.login')->with('status', 'You have been logged out.');
    }

    public function dashboard()
    {
        return view('manager.dashboard', [
            'settings' => SchoolSetting::pluck('value', 'key'),
            'newsCount' => NewsPost::count(),
            'eventCount' => SchoolEvent::count(),
            'teacherCount' => TeacherProfile::count(),
            'prefectCount' => Prefect::count(),
            'albumCount' => GalleryAlbum::count(),
        ]);
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'school_name' => 'required|string|max:150',
            'motto' => 'nullable|string|max:200',
            'address' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:100',
            'email' => 'nullable|email|max:150',
            'proprietors_speech' => 'nullable|string',
            'primary_color' => 'nullable|string|max:20',
            'secondary_color' => 'nullable|string|max:20',
            'logo' => 'nullable|string|max:255',
            'proprietor_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'about_us' => 'nullable|string',
            'vision' => 'nullable|string',
            'mission' => 'nullable|string',
            'core_values' => 'nullable|string',
            'student_life' => 'nullable|string',
            'uniforms' => 'nullable|string',
            'academics' => 'nullable|string',
            'admissions_requirements' => 'nullable|string',
            'admissions_contact' => 'nullable|string',
            'facebook_url' => 'nullable|url|max:255',
            'instagram_url' => 'nullable|url|max:255',
            'twitter_url' => 'nullable|url|max:255',
            'youtube_url' => 'nullable|url|max:255',
            'week_mon' => 'nullable|string|max:100',
            'week_tue' => 'nullable|string|max:100',
            'week_wed' => 'nullable|string|max:100',
            'week_thu' => 'nullable|string|max:100',
            'week_fri' => 'nullable|string|max:100',
        ]);
        unset($data['proprietor_photo']);
        if ($request->hasFile('proprietor_photo')) {
            $directory = public_path('uploads');
            if (!is_dir($directory)) {
                mkdir($directory, 0755, true);
            }
            $filename = 'proprietor-' . time() . '.' . $request->file('proprietor_photo')->getClientOriginalExtension();
            $request->file('proprietor_photo')->move($directory, $filename);
            $data['proprietor_photo'] = '/uploads/' . $filename;
        }
        $week = [];
        foreach (['mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday', 'fri' => 'Friday'] as $key => $label) {
            $week[$key] = [
                'day' => $label,
                'activity' => $data['week_' . $key] ?? '',
            ];
            unset($data['week_' . $key]);
        }
        $data['week_at_enviable'] = json_encode($week);
        foreach ($data as $key => $value) {
            SchoolSetting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        return back()->with('success', 'Website settings saved.');
    }

    public function newsStore(Request $request)
    {
        $data = $request->validate(['title' => 'required|max:180', 'summary' => 'nullable|max:500', 'body' => 'required', 'published_at' => 'nullable|date']);
        NewsPost::create($data + ['slug' => Str::slug($data['title']) . '-' . Str::lower(Str::random(5)), 'is_published' => true]);
        return back()->with('success', 'News published.');
    }

    public function newsDestroy(NewsPost $newsPost)
    {
        $newsPost->delete();
        return back()->with('success', 'News removed.');
    }

    public function eventStore(Request $request)
    {
        $data = $request->validate(['title' => 'required|max:180', 'description' => 'nullable', 'starts_at' => 'required|date', 'venue' => 'nullable|max:180']);
        SchoolEvent::create($data + ['is_published' => true]);
        return back()->with('success', 'Event added.');
    }

    public function teacherStore(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|max:150',
            'staff_title' => 'nullable|max:150',
            'custom_title' => 'nullable|max:150',
            'subjects' => 'nullable|max:255',
            'discipline' => 'nullable|max:150',
            'qualification' => 'nullable|max:150',
            'message' => 'nullable',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);
        $data['title'] = trim($data['custom_title'] ?? '') !== '' ? $data['custom_title'] : ($data['staff_title'] ?? null);
        unset($data['staff_title'], $data['custom_title'], $data['photo']);
        unset($data['photo']);
        if ($request->hasFile('photo')) {
            $directory = public_path('uploads');
            if (!is_dir($directory)) {
                mkdir($directory, 0755, true);
            }
            $filename = 'teacher-' . time() . '-' . Str::slug($data['name']) . '.' . $request->file('photo')->getClientOriginalExtension();
            $request->file('photo')->move($directory, $filename);
            $data['photo'] = '/uploads/' . $filename;
        }
        TeacherProfile::create($data + ['is_active' => true]);
        return back()->with('success', 'Teacher profile added.');
    }

    public function prefectStore(Request $request)
    {
        $data = $request->validate([
            'session' => 'required|max:30',
            'name' => 'required|max:150',
            'post' => 'required|max:150',
            'interests' => 'nullable|string',
            'ambition' => 'nullable|string',
            'story' => 'nullable|string',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);
        unset($data['photo']);
        if ($request->hasFile('photo')) {
            $directory = public_path('uploads');
            if (!is_dir($directory)) {
                mkdir($directory, 0755, true);
            }
            $filename = 'prefect-' . time() . '-' . Str::slug($data['name']) . '.' . $request->file('photo')->getClientOriginalExtension();
            $request->file('photo')->move($directory, $filename);
            $data['photo'] = '/uploads/' . $filename;
        }
        Prefect::create($data + ['is_current' => true]);
        return back()->with('success', 'Prefect profile added.');
    }

    public function galleryStore(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|max:180',
            'session' => 'nullable|max:30',
            'description' => 'nullable|string',
            'video_url' => 'nullable|url|max:255',
            'cover_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);
        unset($data['cover_image']);
        if ($request->hasFile('cover_image')) {
            $directory = public_path('uploads');
            if (!is_dir($directory)) {
                mkdir($directory, 0755, true);
            }
            $filename = 'gallery-' . time() . '-' . Str::slug($data['title']) . '.' . $request->file('cover_image')->getClientOriginalExtension();
            $request->file('cover_image')->move($directory, $filename);
            $data['cover_image'] = '/uploads/' . $filename;
        }
        GalleryAlbum::create($data + ['is_published' => true]);
        return back()->with('success', 'Gallery album added.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\GalleryAlbum;
use App\Models\NewsPost;
use App\Models\Prefect;
use App\Models\SchoolSetting;
use App\Models\SchoolEvent;
use App\Models\TeacherProfile;
use App\Models\ReportCard;
use Illuminate\Http\Request;

class PublicWebsiteController extends Controller
{
    public function home() { return view('public.home', $this->websiteData()); }
    public function about() { return view('public.about', $this->websiteData()); }
    public function proprietorsSpeech() { return view('public.proprietors-speech', $this->websiteData()); }
    public function teachers(Request $request)
    {
        $query = TeacherProfile::where('is_active', true);
        if ($request->filled('subject')) {
            $query->where('subjects', 'like', '%' . $request->string('subject') . '%');
        }
        return view('public.teachers', array_merge($this->websiteData(), ['teachers' => $query->latest()->get()]));
    }
    public function academics() { return view('public.academics', $this->websiteData()); }
    public function studentLife() { return view('public.student-life', $this->websiteData()); }
    public function uniforms() { return view('public.uniforms', $this->websiteData()); }
    public function prefects() { return view('public.prefects', array_merge($this->websiteData(), ['prefects' => Prefect::latest()->get()])); }
    public function gallery() { return view('public.gallery', array_merge($this->websiteData(), ['albums' => GalleryAlbum::where('is_published', true)->latest()->get()])); }
    public function news()
    {
        return view('public.news', array_merge($this->websiteData(), [
            'news' => NewsPost::where('is_published', true)->whereNotNull('published_at')->latest('published_at')->get(),
            'events' => SchoolEvent::where('is_published', true)->where('starts_at', '>=', now())->orderBy('starts_at')->get(),
        ]));
    }
    public function newsPost(NewsPost $newsPost)
    {
        abort_unless($newsPost->is_published, 404);
        return view('public.news-post', array_merge($this->websiteData(), ['post' => $newsPost]));
    }
    public function admissions() { return view('public.admissions', $this->websiteData()); }
    public function contact() { return view('public.contact', $this->websiteData()); }

    public function verifyReportCard(string $code)
    {
        $card=ReportCard::where('verification_code',$code)->where('status','released')->with(['student','term'])->first();
        abort_unless($card,404);
        $data=$this->websiteData();
        return view('public.verify-report-card',array_merge($data,['card'=>$card]));
    }

    private function websiteData(): array
    {
        $settings = SchoolSetting::query()->pluck('value', 'key');
        return [
            'settings' => $settings,
            'latestNews' => NewsPost::where('is_published', true)->whereNotNull('published_at')->latest('published_at')->take(3)->get(),
            'upcomingEvents' => SchoolEvent::where('is_published', true)->where('starts_at', '>=', now())->orderBy('starts_at')->take(4)->get(),
        ];
    }
}

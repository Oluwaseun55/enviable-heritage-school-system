<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ParentAccount;
use App\Models\Student;
use App\Models\ReportCard;
use App\Models\SubjectMark;
use App\Models\SchoolSetting;
use App\Support\ReportCardCalculator;
use Illuminate\Support\Facades\Hash;

class ParentController extends Controller
{
    public function loginForm(){ return view('cbt.parent-login'); }
    public function login(Request $request)
    {
        $data=$request->validate(['phone'=>'required','password'=>'required']);
        $parent=ParentAccount::where('phone',$data['phone'])->where('is_active',true)->first();
        if(!$parent || !Hash::check($data['password'],$parent->password)) return back()->withErrors(['phone'=>'Invalid phone number or password.']);
        $request->session()->put('cbt_parent_id',$parent->id);
        return redirect()->route('parent.dashboard');
    }
    public function signupForm(){ return view('cbt.parent-signup'); }
    public function signup(Request $request)
    {
        $data=$request->validate(['name'=>'required|max:150','phone'=>'required|max:30','email'=>'nullable|email','password'=>'required|min:6|confirmed','student_id'=>'required','parent_code'=>'required']);
        $student=Student::where('student_id',$data['student_id'])->where('parent_code',$data['parent_code'])->where('is_active',true)->first();
        if(!$student) return back()->withErrors(['student_id'=>'Student ID and Parent Code do not match.']);
        $parent=ParentAccount::firstOrCreate(['phone'=>$data['phone']],['name'=>$data['name'],'email'=>$data['email']??null,'password'=>Hash::make($data['password']),'is_active'=>true]);
        $parent->students()->syncWithoutDetaching([$student->id]);
        $request->session()->put('cbt_parent_id',$parent->id);
        return redirect()->route('parent.dashboard');
    }
    public function logout(Request $request)
    {
        $request->session()->forget('cbt_parent_id');
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('parent.login')->with('status', 'You have been logged out.');
    }
    public function changePassword(Request $request)
    {
        $data=$request->validate(['current_password'=>'required','password'=>'required|min:8|confirmed']);
        $parent=ParentAccount::findOrFail(session('cbt_parent_id'));
        if(!Hash::check($data['current_password'],$parent->password)){
            return back()->withErrors(['current_password'=>'The current password is incorrect.']);
        }
        $parent->update(['password'=>Hash::make($data['password'])]);
        return back()->with('success','Your password has been changed.');
    }
    public function dashboard()
    {
        $parent=ParentAccount::findOrFail(session('cbt_parent_id'));
        $students=$parent->students()->with('schoolClass')->get();
        $cards=ReportCard::whereIn('student_id',$students->pluck('id'))->with(['student','term'])->where('status','released')->latest('released_at')->get();
        return view('cbt.parent-dashboard',compact('parent','students','cards'));
    }
    public function card(ReportCard $card)
    {
        $parent=ParentAccount::findOrFail(session('cbt_parent_id'));
        abort_unless($card->status==='released' && $parent->students()->where('students.id',$card->student_id)->exists(),403);
        $student=$card->student()->with('schoolClass','subjects')->first();
        $marks=SubjectMark::where('student_id',$card->student_id)->where('term_id',$card->term_id)->with('subject')->get();
        $settings=SchoolSetting::query()->pluck('value','key');
        $summary=(new ReportCardCalculator())->studentSummary($student,$card->term,$card->kind);
        return view('cbt.report-card',compact('card','student','marks','settings','summary'));
    }
}

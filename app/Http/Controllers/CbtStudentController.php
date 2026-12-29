<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CbtAttempt;
use App\Models\CbtExam;
use App\Models\ObjectiveQuestion;
use App\Models\Student;
use App\Models\SubjectMark;
use Illuminate\Support\Facades\Hash;
use App\Support\ReportCardCalculator;
use Illuminate\Support\Facades\DB;

class CbtStudentController extends Controller
{
    public function loginForm(){ return view('cbt.student-login'); }
    public function login(Request $request)
    {
        $data=$request->validate(['student_id'=>'required','password'=>'required']);
        $student=Student::where('student_id',$data['student_id'])->where('is_active',true)->first();
        if(!$student || !Hash::check($data['password'],$student->password)) return back()->withErrors(['student_id'=>'Invalid student ID or password.']);
        $request->session()->put('cbt_student_id',$student->id);
        return redirect()->route('student.cbt.dashboard');
    }
    public function logout(Request $request)
    {
        $request->session()->forget('cbt_student_id');
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('student.login')->with('status', 'You have been logged out.');
    }
    public function changePassword(Request $request)
    {
        $data=$request->validate(['current_password'=>'required','password'=>'required|min:8|confirmed']);
        $student=Student::findOrFail(session('cbt_student_id'));
        if(!Hash::check($data['current_password'],$student->password)){
            return back()->withErrors(['current_password'=>'The current password is incorrect.']);
        }
        $student->update(['password'=>Hash::make($data['password']),'must_change_password'=>false]);
        return back()->with('success','Your password has been changed.');
    }
    public function dashboard()
    {
        $student=Student::findOrFail(session('cbt_student_id'));
        $now=now();
        $exams=CbtExam::where('is_published',true)
            ->where('school_class_id',$student->school_class_id)
            ->whereHas('term',fn($query)=>$query->where('is_locked',false))
            ->where(function($query)use($now){
                $query->whereNull('starts_at')->orWhere('starts_at','<=',$now);
            })
            ->where(function($query)use($now){
                $query->whereNull('ends_at')->orWhere('ends_at','>=',$now);
            })
            ->with(['subject','term','attempts'=>fn($query)=>$query->where('student_id',$student->id)])
            ->get()
            ->filter(function($exam)use($student){
                $department=$student->department ?: null;
                $configured=DB::table('class_term_subject')
                    ->where('term_id',$exam->term_id)
                    ->where('school_class_id',$student->school_class_id)
                    ->where('subject_id',$exam->subject_id)
                    ->when($department,fn($query)=>$query->where(fn($q)=>$q->whereNull('department')->orWhere('department',$department)),fn($query)=>$query->whereNull('department'))
                    ->exists();
                if(!$configured){
                    $configured=DB::table('class_subject')
                        ->where('school_class_id',$student->school_class_id)
                        ->where('subject_id',$exam->subject_id)
                        ->exists();
                }
                return $configured;
            })
            ->values();
        return view('cbt.student-dashboard',compact('student','exams'));
    }
    public function start(CbtExam $exam)
    {
        $student=Student::findOrFail(session('cbt_student_id'));
        if($exam->school_class_id!==$student->school_class_id || !$exam->is_published) abort(403);
        if($exam->term->is_locked) abort(403,'This assessment term is locked.');
        $now=now();
        if($exam->starts_at && $now->lt($exam->starts_at)) abort(403,'This assessment has not started.');
        if($exam->ends_at && $now->gt($exam->ends_at)) abort(403,'This assessment has closed.');
        $department=$student->department ?: null;
        $configured=DB::table('class_term_subject')
            ->where('term_id',$exam->term_id)
            ->where('school_class_id',$student->school_class_id)
            ->where('subject_id',$exam->subject_id)
            ->when($department,fn($query)=>$query->where(fn($q)=>$q->whereNull('department')->orWhere('department',$department)),fn($query)=>$query->whereNull('department'))
            ->exists();
        if(!$configured){
            $configured=DB::table('class_subject')
                ->where('school_class_id',$student->school_class_id)
                ->where('subject_id',$exam->subject_id)
                ->exists();
        }
        abort_unless($configured,403,'This subject is not assigned to you for the current term.');
        $attempt=CbtAttempt::firstOrCreate(['student_id'=>$student->id,'cbt_exam_id'=>$exam->id],[
            'status'=>'in_progress','started_at'=>now(),'expires_at'=>null,'answers'=>[],
        ]);
        if($attempt->status==='in_progress' || $attempt->status==='reopened'){
            $attemptExpires=$attempt->expires_at ?: now()->addMinutes($exam->duration_minutes);
            if($exam->ends_at && $exam->ends_at->lt($attemptExpires)) $attemptExpires=$exam->ends_at;
            if(!$attempt->expires_at) $attempt->update(['status'=>'in_progress','expires_at'=>$attemptExpires]);
            if(now()->gt($attemptExpires)){
                $this->gradeAttempt($attempt);
                return redirect()->route('student.cbt.result',$attempt);
            }
        }
        if(!$attempt->question_ids){
            $ids=$exam->questions()->where('is_active',true)->inRandomOrder()->take($exam->objective_count)->pluck('id')->all();
            $attempt->update(['question_ids'=>$ids]);
        }
        if($attempt->status==='submitted') return redirect()->route('student.cbt.result',$attempt);
        $questions=ObjectiveQuestion::whereIn('id',$attempt->question_ids)->get()->sortBy(fn($q)=>array_search($q->id,$attempt->question_ids));
        return view('cbt.take-exam',compact('attempt','exam','student','questions'));
    }
    public function autosave(Request $request,CbtAttempt $attempt)
    {
        abort_unless($attempt->student_id===session('cbt_student_id'),403);
        if($attempt->status==='submitted') return response()->json(['saved'=>false,'message'=>'This attempt is already submitted.'],409);
        if($attempt->expires_at && now()->gt($attempt->expires_at)) return response()->json(['saved'=>false,'message'=>'This attempt time has expired.'],409);
        $attempt->update(['answers'=>$request->input('answers',[])]);
        return response()->json(['saved'=>true]);
    }
    public function submit(Request $request,CbtAttempt $attempt)
    {
        abort_unless($attempt->student_id===session('cbt_student_id'),403);
        if($attempt->status==='submitted') return redirect()->route('student.cbt.result',$attempt);
        $exam=$attempt->exam;
        if(!$exam->is_published) abort(403,'This assessment is no longer published.');
        if($exam->term->is_locked) abort(403,'This assessment term is locked.');
        $answers=$request->input('answers',[]);
        $this->gradeAttempt($attempt,$answers);
        return redirect()->route('student.cbt.result',$attempt);
    }
    private function gradeAttempt(CbtAttempt $attempt,array $answers=[]): void
    {
        if($attempt->status==='submitted') return;
        $exam=$attempt->exam;
        $questions=ObjectiveQuestion::whereIn('id',$attempt->question_ids?:[])->get();
        $answers=$answers ?: ($attempt->answers ?: []);
        $raw=0.0;
        foreach($questions as $question){
            $answer=strtoupper((string)($answers[(string)$question->id]??''));
            if($answer===strtoupper((string)$question->correct_option)) $raw+=(float)$question->mark;
        }
        $totalQuestions=(float)$questions->sum('mark');
        $scaled=$totalQuestions>0 ? round($raw/$totalQuestions*(float)$exam->objective_max,2) : 0;
        $attempt->update(['answers'=>$answers,'raw_score'=>$raw,'scaled_score'=>$scaled,'status'=>'submitted','submitted_at'=>now()]);
        $field=$exam->kind==='test'?'ca1':'cbt_objective';
        SubjectMark::updateOrCreate(['student_id'=>$attempt->student_id,'subject_id'=>$exam->subject_id,'term_id'=>$exam->term_id],[$field=>$scaled]);
        $mark=SubjectMark::where('student_id',$attempt->student_id)->where('subject_id',$exam->subject_id)->where('term_id',$exam->term_id)->first();
        $student=Student::with('schoolClass')->findOrFail($attempt->student_id);
        if($mark && $student->schoolClass){
            $audit=$mark->audit ?: [];
            $audit[]=['source'=>'cbt','student_id'=>$attempt->student_id,'exam_id'=>$exam->id,'field'=>$field,'value'=>$scaled,'at'=>now()->toIso8601String()];
            $mark->update(['audit'=>$audit]);
            (new ReportCardCalculator())->recalculateSubjectMark($mark,$student->schoolClass);
            (new ReportCardCalculator())->syncLiveReportCards($student->schoolClass,$exam->term);
        }
    }
    public function result(CbtAttempt $attempt)
    {
        abort_unless($attempt->student_id===session('cbt_student_id'),403);
        $attempt->load('exam.subject','exam.term');
        return view('cbt.student-result',compact('attempt'));
    }
}

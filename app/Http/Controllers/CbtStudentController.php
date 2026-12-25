<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CbtAttempt;
use App\Models\CbtExam;
use App\Models\ObjectiveQuestion;
use App\Models\Student;
use App\Models\SubjectMark;
use Illuminate\Support\Facades\Hash;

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
    public function dashboard()
    {
        $student=Student::findOrFail(session('cbt_student_id'));
        $exams=CbtExam::where('is_published',true)->where('school_class_id',$student->school_class_id)->with(['subject','term'])->get();
        return view('cbt.student-dashboard',compact('student','exams'));
    }
    public function start(CbtExam $exam)
    {
        $student=Student::findOrFail(session('cbt_student_id'));
        if($exam->school_class_id!==$student->school_class_id || !$exam->is_published) abort(403);
        $attempt=CbtAttempt::firstOrCreate(['student_id'=>$student->id,'cbt_exam_id'=>$exam->id],[
            'status'=>'in_progress','started_at'=>now(),'expires_at'=>now()->addMinutes($exam->duration_minutes),'answers'=>[],
        ]);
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
        $attempt->update(['answers'=>$request->input('answers',[])]);
        return response()->json(['saved'=>true]);
    }
    public function submit(Request $request,CbtAttempt $attempt)
    {
        abort_unless($attempt->student_id===session('cbt_student_id'),403);
        $answers=$request->input('answers',[]);
        $questions=ObjectiveQuestion::whereIn('id',$attempt->question_ids?:[])->get();
        $raw=0;
        foreach($questions as $question){
            $answer=$answers[(string)$question->id]??null;
            $answer=strtoupper((string)$answer);
            if($answer===strtoupper($question->correct_option)) $raw+=(float)$question->mark;
        }
        $exam=$attempt->exam;
        $totalQuestions=$questions->sum('mark');
        $scaled=$totalQuestions>0 ? round($raw/$totalQuestions*(float)$exam->objective_max,2) : 0;
        $attempt->update(['answers'=>$answers,'raw_score'=>$raw,'scaled_score'=>$scaled,'status'=>'submitted','submitted_at'=>now()]);
        $field=$exam->kind==='test'?'ca1':'cbt_objective';
        SubjectMark::updateOrCreate(['student_id'=>$attempt->student_id,'subject_id'=>$exam->subject_id,'term_id'=>$exam->term_id],[$field=>$scaled]);
        return redirect()->route('student.cbt.result',$attempt);
    }
    public function result(CbtAttempt $attempt)
    {
        abort_unless($attempt->student_id===session('cbt_student_id'),403);
        $attempt->load('exam.subject','exam.term');
        return view('cbt.student-result',compact('attempt'));
    }
}

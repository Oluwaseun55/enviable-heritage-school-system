<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\StaffUser;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectMark;
use App\Models\Term;
use App\Models\SchoolClass;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class CbtTeacherController extends Controller
{
    public function loginForm(){ return view('cbt.staff-login'); }
    public function login(Request $request)
    {
        $data=$request->validate(['username'=>'required','password'=>'required']);
        $staff=StaffUser::where('username',$data['username'])->where('is_active',true)->first();
        if(!$staff || !Hash::check($data['password'],$staff->password)) return back()->withErrors(['username'=>'Invalid staff username or password.']);
        $request->session()->put('cbt_staff_id',$staff->id);
        return redirect()->route('staff.cbt.dashboard');
    }
    public function logout(Request $request)
    {
        $request->session()->forget('cbt_staff_id');
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('staff.login')->with('status', 'You have been logged out.');
    }
    public function changePassword(Request $request)
    {
        $data=$request->validate([
            'password'=>'required|min:8|confirmed',
            'current_password'=>'required',
        ]);
        $staff=StaffUser::findOrFail(session('cbt_staff_id'));
        if(!Hash::check($data['current_password'],$staff->password)){
            return back()->withErrors(['current_password'=>'The current password is incorrect.']);
        }
        $staff->update(['password'=>Hash::make($data['password']),'must_change_password'=>false]);
        return back()->with('success','Your password has been changed.');
    }
    public function dashboard()
    {
        $staff=StaffUser::findOrFail(session('cbt_staff_id'));
        if(in_array($staff->role,['subject_teacher','class_teacher'],true)){
            $classIds=DB::table('staff_subject_assignment')->where('staff_user_id',$staff->id)->pluck('school_class_id')->unique();
            $subjectIds=DB::table('staff_subject_assignment')->where('staff_user_id',$staff->id)->pluck('subject_id')->unique();
            $classes=SchoolClass::withCount('students')->whereIn('id',$classIds)->where('is_active',true)->get();
            $subjects=Subject::whereIn('id',$subjectIds)->where('is_active',true)->get();
        }else{
            $classes=SchoolClass::withCount('students')->where('is_active',true)->get();
            $subjects=Subject::where('is_active',true)->get();
        }
        return view('cbt.staff-dashboard',[
            'staff'=>$staff,
            'classes'=>$classes,
            'subjects'=>$subjects,
            'terms'=>Term::latest()->get(),
        ]);
    }
    public function sheet(Request $request,SchoolClass $schoolClass,Subject $subject)
    {
        $staff=StaffUser::findOrFail(session('cbt_staff_id'));
        if($staff->role==='subject_teacher'){
            $assigned=DB::table('staff_subject_assignment')
                ->join('school_classes','school_classes.id','=','staff_subject_assignment.school_class_id')
                ->where('staff_subject_assignment.staff_user_id',$staff->id)
                ->where('staff_subject_assignment.subject_id',$subject->id)
                ->where('school_classes.stage',$schoolClass->stage)
                ->where('school_classes.name',$schoolClass->name)
                ->exists();
            abort_unless($assigned,403);
        }
        $term=Term::findOrFail($request->query('term_id'));
        $levelClassIds=SchoolClass::where('stage',$schoolClass->stage)->where('name',$schoolClass->name)->where('is_active',true)->pluck('id');
        $students=Student::whereIn('school_class_id',$levelClassIds)->orderBy('name')->get();
        $marks=SubjectMark::where('subject_id',$subject->id)->where('term_id',$term->id)->get()->keyBy('student_id');
        return view('cbt.teacher-sheet',compact('schoolClass','subject','term','students','marks'));
    }
    public function saveSheet(Request $request,SchoolClass $schoolClass,Subject $subject)
    {
        $term=Term::findOrFail($request->input('term_id'));
        if($term->is_locked) return back()->withErrors(['marks'=>'This term is locked.']);
        $staff=StaffUser::findOrFail(session('cbt_staff_id'));
        if($staff->role==='subject_teacher'){
            $assigned=DB::table('staff_subject_assignment')
                ->join('school_classes','school_classes.id','=','staff_subject_assignment.school_class_id')
                ->where('staff_subject_assignment.staff_user_id',$staff->id)
                ->where('staff_subject_assignment.subject_id',$subject->id)
                ->where('school_classes.stage',$schoolClass->stage)
                ->where('school_classes.name',$schoolClass->name)
                ->exists();
            abort_unless($assigned,403);
        }
        $scores=$request->validate(['scores'=>'required|array','scores.*.ca1'=>'nullable|numeric|min:0|max:20','scores.*.ca2'=>'nullable|numeric|min:0|max:15','scores.*.note'=>'nullable|numeric|min:0|max:5','scores.*.theory'=>'nullable|numeric|min:0|max:30']);
        $levelClassIds=SchoolClass::where('stage',$schoolClass->stage)->where('name',$schoolClass->name)->where('is_active',true)->pluck('id');
        foreach($scores['scores'] as $studentId=>$values){
            if(!Student::where('id',$studentId)->whereIn('school_class_id',$levelClassIds)->exists()) abort(403);
            $old=SubjectMark::where('student_id',$studentId)->where('subject_id',$subject->id)->where('term_id',$term->id)->first();
            $ca1=$values['ca1']!==null&&$values['ca1']!==''?(float)$values['ca1']:($old?->ca1);
            $ca2=$values['ca2']!==null&&$values['ca2']!==''?(float)$values['ca2']:($old?->ca2);
            $note=$values['note']!==null&&$values['note']!==''?(float)$values['note']:($old?->note);
            $theory=$values['theory']!==null&&$values['theory']!==''?(float)$values['theory']:($old?->theory);
            $cbt=$old?->cbt_objective;
            $exam=($cbt!==null?$cbt:0)+($theory!==null?$theory:0);
            $total=($ca1!==null?$ca1:0)+($ca2!==null?$ca2:0)+($note!==null?$note:0)+$exam;
            $grade=$this->grade($total);
            SubjectMark::updateOrCreate(['student_id'=>$studentId,'subject_id'=>$subject->id,'term_id'=>$term->id],[
                'ca1'=>$ca1,'ca2'=>$ca2,'note'=>$note,'theory'=>$theory,'cbt_objective'=>$cbt,'exam'=>$exam,'total'=>round($total),'grade'=>$grade['grade'],'remark'=>$grade['remark'],
            ]);
        }
        $this->calculatePositions($schoolClass,$subject,$term);
        return back()->with('success','Marks saved and positions calculated.');
    }
    private function grade(float $score): array
    {
        if($score>=75) return ['grade'=>'A1','remark'=>'Excellent'];
        if($score>=70) return ['grade'=>'B2','remark'=>'Very Good'];
        if($score>=65) return ['grade'=>'B3','remark'=>'Good'];
        if($score>=60) return ['grade'=>'C4','remark'=>'Good'];
        if($score>=55) return ['grade'=>'C5','remark'=>'Fairly Good'];
        if($score>=50) return ['grade'=>'C6','remark'=>'Average'];
        if($score>=45) return ['grade'=>'D7','remark'=>'Below Average'];
        if($score>=40) return ['grade'=>'E8','remark'=>'Poor'];
        return ['grade'=>'F9','remark'=>'Very Poor'];
    }
    private function calculatePositions(SchoolClass $schoolClass,Subject $subject,Term $term): void
    {
        $classIds=SchoolClass::where('stage',$schoolClass->stage)->where('name',$schoolClass->name)->pluck('id');
        $studentIds=Student::whereIn('school_class_id',$classIds)->pluck('id');
        $marks=SubjectMark::whereIn('student_id',$studentIds)->where('subject_id',$subject->id)->where('term_id',$term->id)->whereNotNull('total')->orderByDesc('total')->get();
        $position=0;$last=null;
        foreach($marks->values() as $index=>$mark){
            if($last===null||(float)$mark->total !== (float)$last){ $position=$index+1; }
            $mark->update(['subject_position'=>$position]);
            $last=$mark->total;
        }
    }
}

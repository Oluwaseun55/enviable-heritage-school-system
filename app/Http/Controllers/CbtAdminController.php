<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CbtExam;
use App\Models\ObjectiveQuestion;
use App\Models\SchoolClass;
use App\Models\StaffUser;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Models\ReportCard;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\SchoolSetting;
use Illuminate\Support\Facades\DB;
use App\Support\ReportCardCalculator;
use App\Models\Student as StudentModel;

class CbtAdminController extends Controller
{
    public function loginForm(){ return view('cbt.admin-login',['settings'=>SchoolSetting::query()->pluck('value','key')]); }

    public function login(Request $request)
    {
        $data=$request->validate(['username'=>'required','password'=>'required']);
        $admin=StaffUser::where('username',$data['username'])->whereIn('role',['admin','principal'])->where('is_active',true)->first();
        if(!$admin || !Hash::check($data['password'],$admin->password)){
            return back()->withErrors(['username'=>'Invalid administrator username or password.']);
        }
        $request->session()->put('cbt_admin_id',$admin->id);
        $request->session()->regenerate();
        return redirect()->route('cbt.admin.dashboard');
    }

    public function logout(Request $request)
    {
        $request->session()->forget('cbt_admin_id');
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('cbt.admin.login')->with('status', 'You have been logged out.');
    }

    public function dashboard()
    {
        $assignments=DB::table('staff_subject_assignment')
            ->join('staff_users','staff_users.id','=','staff_subject_assignment.staff_user_id')
            ->join('school_classes','school_classes.id','=','staff_subject_assignment.school_class_id')
            ->join('subjects','subjects.id','=','staff_subject_assignment.subject_id')
            ->select('staff_subject_assignment.id','staff_users.name as staff_name','staff_users.username','school_classes.name as class_name','school_classes.wing','subjects.name as subject_name')
            ->orderBy('staff_users.name')->orderBy('school_classes.name')->orderBy('subjects.name')->get();
        return view('cbt.admin-dashboard', [
            'settings' => SchoolSetting::query()->pluck('value','key'),
            'classes' => SchoolClass::withCount('students')->where('is_active', true)->get(),
            'subjects' => Subject::where('is_active', true)->get(),
            'terms' => Term::latest()->get(),
            'students' => Student::with('schoolClass')->latest()->take(20)->get(),
            'staff' => StaffUser::latest()->take(20)->get(),
            'exams' => CbtExam::with(['schoolClass','subject','term'])->latest()->get(),
            'assignments' => $assignments,
        ]);
    }

    public function storeClass(Request $request)
    {
        $data=$request->validate(['name'=>'required|max:100','wing'=>'nullable|max:30','stage'=>'required|in:Creche,Nursery,Primary,Junior Secondary,Senior Secondary','department'=>'nullable|max:100']);
        SchoolClass::create($data+['is_active'=>true]);
        return back()->with('success','Class or wing added.');
    }

    public function updateClass(Request $request,SchoolClass $schoolClass)
    {
        $data=$request->validate(['name'=>'required|max:100','wing'=>'nullable|max:30','stage'=>'required|in:Creche,Nursery,Primary,Junior Secondary,Senior Secondary','department'=>'nullable|max:100']);
        $schoolClass->update($data);
        return back()->with('success','Class or wing updated.');
    }

    public function deleteClass(SchoolClass $schoolClass)
    {
        $schoolClass->delete();
        return back()->with('success','Class or wing deleted.');
    }

    public function storeSubject(Request $request)
    {
        $data=$request->validate([
            'name'=>'nullable|max:150',
            'custom_name'=>'nullable|max:150',
            'stage'=>'required|max:40',
        ]);
        $subjectName=trim((string)($data['custom_name'] ?: $data['name']));
        if($subjectName===''){
            return back()->withErrors(['name'=>'Please select a subject or enter a custom subject name.']);
        }
        Subject::firstOrCreate(
            ['name'=>$subjectName,'stage'=>$data['stage']],
            ['is_active'=>true]
        );
        return back()->with('success','Subject added.');
    }

    public function updateSubject(Request $request,Subject $subject)
    {
        $data=$request->validate(['name'=>'required|max:150','stage'=>'required|max:40']);
        $subject->update($data);
        return back()->with('success','Subject updated.');
    }

    public function deleteSubject(Subject $subject)
    {
        $subject->delete();
        return back()->with('success','Subject deleted.');
    }

    public function storeTerm(Request $request)
    {
        $data=$request->validate(['session'=>'required|max:20','term'=>'required|in:First Term,Second Term,Third Term','starts_on'=>'nullable|date','ends_on'=>'nullable|date','next_term_begins'=>'nullable|date','next_term_ends'=>'nullable|date','times_school_opened'=>'nullable|integer|min:0']);
        if ($request->boolean('is_current')) Term::where('is_current',true)->update(['is_current'=>false]);
        Term::create($data+[
            'times_school_opened'=>$data['times_school_opened'] ?? 0,
            'is_current'=>$request->boolean('is_current'),
            'is_locked'=>false,
        ]);
        return back()->with('success','Term added.');
    }

    public function updateTerm(Request $request,Term $term)
    {
        $data=$request->validate(['session'=>'required|max:20','term'=>'required|in:First Term,Second Term,Third Term','times_school_opened'=>'required|integer|min:0','is_current'=>'nullable']);
        if($request->boolean('is_current')) Term::where('id','!=',$term->id)->update(['is_current'=>false]);
        $term->update($data+['is_current'=>$request->boolean('is_current')]);
        return back()->with('success','Term updated.');
    }

    public function deleteTerm(Term $term)
    {
        $term->delete();
        return back()->with('success','Term deleted.');
    }

    public function storeStudent(Request $request)
    {
        $data=$request->validate(['name'=>'required|max:150','school_class_id'=>'required|exists:school_classes,id','gender'=>'nullable|in:Male,Female','date_of_birth'=>'nullable|date','passport_photo'=>'nullable|image|max:4096']);
        $password=Str::upper(Str::random(8));
        $studentId='EHC'.str_pad((string)(Student::max('id')+1),5,'0',STR_PAD_LEFT);
        $parentCode='P'.str_pad((string)(Student::max('id')+1),6,'0',STR_PAD_LEFT);
        if ($request->hasFile('passport_photo')) {
            $dir=public_path('uploads/students'); if(!is_dir($dir)) mkdir($dir,0755,true);
            $file=$request->file('passport_photo');
            $name='student-'.$studentId.'.'.$file->getClientOriginalExtension(); $file->move($dir,$name); $data['passport_photo']='/uploads/students/'.$name;
        }
        Student::create($data+['student_id'=>$studentId,'parent_code'=>$parentCode,'password'=>Hash::make($password),'must_change_password'=>true]);
        return back()->with('success',"$studentId created. Starting password: $password");
    }

    public function updateStudent(Request $request,Student $student)
    {
        $data=$request->validate(['name'=>'required|max:150','school_class_id'=>'required|exists:school_classes,id','gender'=>'nullable|in:Male,Female','date_of_birth'=>'nullable|date','is_active'=>'nullable']);
        $student->update($data+['is_active'=>$request->boolean('is_active')]);
        return back()->with('success','Student details updated.');
    }

    public function deleteStudent(Student $student)
    {
        $student->delete();
        return back()->with('success','Student deleted.');
    }

    public function storeStaff(Request $request)
    {
        $data=$request->validate(['name'=>'required|max:150','username'=>'required|max:100|unique:staff_users,username','role'=>'required|in:subject_teacher,class_teacher,principal,vice_principal,ict,bursar,admin','title'=>'nullable|max:150']);
        $password=Str::upper(Str::random(8));
        StaffUser::create($data+['password'=>Hash::make($password),'must_change_password'=>true,'is_active'=>true]);
        return back()->with('success',"Staff account created. Starting password: $password");
    }

    public function resetStaffPassword(StaffUser $staff)
    {
        $password=Str::upper(Str::random(8));
        $staff->update(['password'=>Hash::make($password),'must_change_password'=>true]);
        return back()->with('success',"Password reset for {$staff->name}. Starting password: $password");
    }

    public function toggleStaff(StaffUser $staff)
    {
        $staff->update(['is_active'=>!$staff->is_active]);
        return back()->with('success',$staff->is_active?'Staff account activated.':'Staff account deactivated.');
    }

    public function updateStaff(Request $request,StaffUser $staff)
    {
        $data=$request->validate(['name'=>'required|max:150','role'=>'required|in:subject_teacher,class_teacher,principal,vice_principal,ict,bursar,admin','title'=>'nullable|max:150']);
        $staff->update($data);
        return back()->with('success','Staff details updated.');
    }

    public function deleteStaff(StaffUser $staff)
    {
        $staff->delete();
        return back()->with('success','Staff account deleted.');
    }

    public function storeExam(Request $request)
    {
        $data=$request->validate(['title'=>'required|max:180','kind'=>'required|in:test,exam','school_class_id'=>'required|exists:school_classes,id','subject_id'=>'required|exists:subjects,id','term_id'=>'required|exists:terms,id','objective_count'=>'required|integer|min:1','duration_minutes'=>'required|integer|min:5','objective_max'=>'required|numeric|min:1','starts_at'=>'nullable|date','ends_at'=>'nullable|date']);
        CbtExam::create($data+['is_published'=>false]);
        return back()->with('success','CBT test or exam created.');
    }

    public function storeQuestion(Request $request,CbtExam $exam)
    {
        $data=$request->validate(['question'=>'required','option_a'=>'required|max:255','option_b'=>'required|max:255','option_c'=>'required|max:255','option_d'=>'required|max:255','correct_option'=>'required|in:A,B,C,D','mark'=>'required|integer|min:1']);
        ObjectiveQuestion::create($data+['cbt_exam_id'=>$exam->id,'is_active'=>true]);
        return back()->with('success','Objective question added.');
    }

    public function toggleExam(CbtExam $exam)
    {
        $exam->update(['is_published'=>!$exam->is_published]);
        return back()->with('success',$exam->is_published?'Exam published.':'Exam hidden.');
    }

    public function updateExam(Request $request,CbtExam $exam)
    {
        $data=$request->validate(['title'=>'required|max:180','kind'=>'required|in:test,exam','school_class_id'=>'required|exists:school_classes,id','subject_id'=>'required|exists:subjects,id','term_id'=>'required|exists:terms,id','objective_count'=>'required|integer|min:1','duration_minutes'=>'required|integer|min:5','objective_max'=>'required|numeric|min:1']);
        $exam->update($data);
        return back()->with('success','CBT test or exam updated.');
    }

    public function deleteExam(CbtExam $exam)
    {
        $exam->delete();
        return back()->with('success','CBT test or exam deleted.');
    }

    public function assignSubject(Request $request)
    {
        $data=$request->validate([
            'staff_user_id'=>'required|exists:staff_users,id',
            'school_class_id'=>'required|exists:school_classes,id',
            'subject_id'=>'required|exists:subjects,id',
        ]);
        $level=SchoolClass::findOrFail($data['school_class_id']);
        $wingIds=SchoolClass::where('stage',$level->stage)->where('name',$level->name)->where('is_active',true)->pluck('id');
        foreach($wingIds as $wingId){
            DB::table('staff_subject_assignment')->updateOrInsert([
                'staff_user_id'=>$data['staff_user_id'],
                'school_class_id'=>$wingId,
                'subject_id'=>$data['subject_id'],
            ],['created_at'=>now(),'updated_at'=>now()]);
        }
        return back()->with('success','Subject teacher assigned to all wings of '.$level->name.'.');
    }

    public function removeAssignment(int $assignment)
    {
        $record=DB::table('staff_subject_assignment')->where('id',$assignment)->first();
        if(!$record) return back()->with('success','Subject assignment already removed.');
        $class=SchoolClass::find($record->school_class_id);
        if(!$class) {
            DB::table('staff_subject_assignment')->where('id',$assignment)->delete();
            return back()->with('success','Subject assignment removed.');
        }
        $wingIds=SchoolClass::where('stage',$class->stage)->where('name',$class->name)->pluck('id');
        DB::table('staff_subject_assignment')
            ->where('staff_user_id',$record->staff_user_id)
            ->where('subject_id',$record->subject_id)
            ->whereIn('school_class_id',$wingIds)
            ->delete();
        return back()->with('success','Subject assignment removed from all wings.');
    }

    public function releaseCard(Request $request,Student $student,Term $term)
    {
        $kind=$request->input('kind','mid-term');
        if(!in_array($kind,['mid-term','junior','senior'],true)) abort(422);
        ReportCard::updateOrCreate(
            ['student_id'=>$student->id,'term_id'=>$term->id,'kind'=>$kind],
            [
                'status'=>'released',
                'released_at'=>now(),
                'form_master_comment'=>$request->input('form_master_comment'),
                'principal_comment'=>$request->input('principal_comment'),
                'attendance'=>$request->input('attendance'),
                'ratings'=>$request->input('ratings'),
                'promoted_to'=>$request->input('promoted_to'),
                'teacher_observation'=>$request->input('teacher_observation'),
                'verification_code'=>$request->input('verification_code') ?: strtoupper('EHC-'.$student->student_id.'-'.$term->id.'-'.substr(bin2hex(random_bytes(4)),0,8)),
            ]
        );
        return back()->with('success','Report card released to the parent dashboard.');
    }

    public function generateCards(Request $request,SchoolClass $schoolClass,Term $term)
    {
        $kind=$request->input('kind','mid-term');
        if(!in_array($kind,['mid-term','junior','senior'],true)) abort(422);
        $levelClassIds=SchoolClass::where('stage',$schoolClass->stage)->where('name',$schoolClass->name)->where('is_active',true)->pluck('id');
        $students=Student::whereIn('school_class_id',$levelClassIds)->get();
        $calculator=new ReportCardCalculator();
        foreach($students as $student){
            $summary=$calculator->studentSummary($student,$term);
            $attendance=$request->input('attendance',[]);
            $formComment=$request->input('form_master_comment');
            $principalComment=$request->input('principal_comment');
            if(!$formComment){
                $formComment=$summary['percentage']>=75
                    ? $student->name.' has had an excellent term and should keep up this standard.'
                    : ($summary['percentage']>=50
                        ? $student->name.' has done fairly well and can achieve more with regular practice.'
                        : $student->name.' needs regular attendance and extra practice to improve.');
            }
            if(!$principalComment){
                $principalComment=$summary['percentage']>=75
                    ? 'An outstanding result. Keep it up and aim even higher next term.'
                    : ($summary['percentage']>=50
                        ? 'A fair result. There is room for improvement; more effort is expected.'
                        : 'More effort is required. The school and parents will support improvement.');
            }
            ReportCard::updateOrCreate(
                ['student_id'=>$student->id,'term_id'=>$term->id,'kind'=>$kind],
                [
                    'status'=>'draft',
                    'form_master_comment'=>$formComment,
                    'principal_comment'=>$principalComment,
                    'attendance'=>$attendance,
                    'verification_code'=>strtoupper('EHC-'.$student->student_id.'-'.$term->id.'-'.substr(bin2hex(random_bytes(4)),0,8)),
                ]
            );
        }
        $calculator->recalculateLevelPositions($schoolClass,$term);
        return back()->with('success',count($students).' report cards generated for '.$schoolClass->name.'.');
    }
}

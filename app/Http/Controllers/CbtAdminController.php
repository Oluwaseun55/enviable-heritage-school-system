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
use App\Models\CbtAttempt;
use App\Models\SubjectMark;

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
        $assignmentRows=DB::table('staff_subject_assignment')
            ->join('staff_users','staff_users.id','=','staff_subject_assignment.staff_user_id')
            ->join('school_classes','school_classes.id','=','staff_subject_assignment.school_class_id')
            ->join('subjects','subjects.id','=','staff_subject_assignment.subject_id')
            ->select('staff_subject_assignment.id','staff_subject_assignment.staff_user_id','staff_subject_assignment.subject_id','staff_users.name as staff_name','staff_users.username','school_classes.stage','school_classes.name as class_name','school_classes.wing','subjects.name as subject_name')
            ->orderBy('staff_users.name')->orderBy('school_classes.stage')->orderBy('school_classes.name')->orderBy('subjects.name')->get();
        $assignments=$assignmentRows
            ->groupBy(fn($row)=>$row->staff_user_id.'|'.$row->subject_id.'|'.$row->stage.'|'.$row->class_name)
            ->map(function($rows){
                $first=$rows->first();
                return (object)[
                    'id'=>$first->id,
                    'staff_name'=>$first->staff_name,
                    'subject_name'=>$first->subject_name,
                    'class_name'=>$first->class_name,
                    'wing'=>implode(', ', $rows->pluck('wing')->filter()->unique()->sort()->values()->all()),
                ];
            })
            ->values();
        $classTeacherAssignments=SchoolClass::with('students')
            ->where('is_active',true)
            ->whereNotNull('class_teacher_id')
            ->get()
            ->unique(fn($class)=>$class->stage.'|'.$class->name.'|'.$class->wing)
            ->map(function($class){
                $teacher=StaffUser::find($class->class_teacher_id);
                return (object)[
                    'class'=>$class,
                    'class_name'=>$class->name,
                    'stage'=>$class->stage,
                    'wing'=>$class->wing ?: 'No wing',
                    'teacher_name'=>$teacher?->name ?: 'Unknown staff',
                ];
            })
            ->values();
        return view('cbt.admin-dashboard', [
            'settings' => SchoolSetting::query()->pluck('value','key'),
            'classes' => SchoolClass::withCount('students')->where('is_active', true)->get(),
            'subjects' => Subject::where('is_active', true)->get(),
            'terms' => Term::latest()->get(),
            'students' => Student::with('schoolClass')->latest()->take(20)->get(),
            'staff' => StaffUser::latest()->take(20)->get(),
            'exams' => CbtExam::with(['schoolClass','subject','term','questions'])->latest()->get(),
            'assignments' => $assignments,
            'attempts' => CbtAttempt::with(['student','exam.subject','exam.term'])->latest()->take(25)->get(),
            'activeStaff' => StaffUser::where('is_active',true)->count(),
            'releasedCards' => ReportCard::where('status','released')->count(),
            'publishedExams' => CbtExam::where('is_published',true)->count(),
            'classTeachers' => StaffUser::whereIn('role',['class_teacher','subject_teacher'])->where('is_active',true)->orderBy('name')->get(),
            'classTeacherAssignments'=>$classTeacherAssignments,
            'reportCards' => ReportCard::with(['student.schoolClass','term'])->latest()->take(100)->get(),
        ]);
    }

    public function storeClass(Request $request)
    {
        $data=$request->validate(['name'=>'required|max:100','wing'=>'nullable|max:30','stage'=>'required|in:Creche,Nursery,Primary,Junior Secondary,Senior Secondary','department'=>'nullable|max:100','class_teacher_id'=>'nullable|exists:staff_users,id']);
        $schoolClass=SchoolClass::create($data+['is_active'=>true]);
        return back()->with('success','Class or wing added.');
    }

    public function updateClass(Request $request,SchoolClass $schoolClass)
    {
        $data=$request->validate(['name'=>'required|max:100','wing'=>'nullable|max:30','stage'=>'required|in:Creche,Nursery,Primary,Junior Secondary,Senior Secondary','department'=>'nullable|max:100','class_teacher_id'=>'nullable|exists:staff_users,id']);
        $schoolClass->update($data);
        return back()->with('success','Class or wing updated.');
    }

    public function deleteClass(SchoolClass $schoolClass)
    {
        $label=trim($schoolClass->name.' '.($schoolClass->wing ?: ''));
        $schoolClass->delete();
        return back()->with('success',$label.' was deleted successfully.');
    }

    public function assignClassTeacher(Request $request)
    {
        $data=$request->validate([
            'school_class_id'=>'required|exists:school_classes,id',
            'staff_user_id'=>'required|exists:staff_users,id',
        ]);
        $level=SchoolClass::findOrFail($data['school_class_id']);
        $teacher=StaffUser::findOrFail($data['staff_user_id']);
        if(!in_array($teacher->role,['class_teacher','subject_teacher'],true)){
            return back()->withErrors(['staff_user_id'=>'Select a subject teacher or class teacher account.']);
        }
        $level->update(['class_teacher_id'=>$teacher->id]);
        return back()->with('success',"{$teacher->name} assigned to {$level->name}".($level->wing?' '.$level->wing:'').'.');
    }

    public function removeClassTeacher(SchoolClass $schoolClass)
    {
        $schoolClass->update(['class_teacher_id'=>null]);
        return back()->with('success',"Class-teacher assignment removed from {$schoolClass->name}".($schoolClass->wing?' '.$schoolClass->wing:'').'.');
    }

    public function updateClassTeacher(Request $request,SchoolClass $schoolClass)
    {
        $data=$request->validate([
            'staff_user_id'=>'required|exists:staff_users,id',
        ]);
        $teacher=StaffUser::findOrFail($data['staff_user_id']);
        if(!in_array($teacher->role,['class_teacher','subject_teacher'],true)){
            return back()->withErrors(['staff_user_id'=>'Select a subject teacher or class teacher account.']);
        }
        $schoolClass->update(['class_teacher_id'=>$teacher->id]);
        return back()->with('success',"Class teacher updated for {$schoolClass->name}".($schoolClass->wing?' '.$schoolClass->wing:'').'.');
    }

    public function storeSubject(Request $request)
    {
        $data=$request->validate([
            'name'=>'nullable|max:150',
            'custom_name'=>'nullable|max:150',
            'stage'=>'required|in:Creche,Nursery,Primary,Junior Secondary,Senior Secondary',
        ]);
        $subjectName=trim((string)(($data['custom_name'] ?? '') ?: ($data['name'] ?? '')));
        if($subjectName===''){
            return back()->withErrors(['name'=>'Please select a subject or enter a custom subject name.']);
        }
        if(Subject::whereRaw('LOWER(name)=?',[strtolower($subjectName)])->where('stage',$data['stage'])->exists()){
            return back()->withErrors(['name'=>'This subject already exists for the selected stage.']);
        }
        Subject::firstOrCreate(
            ['name'=>$subjectName,'stage'=>$data['stage']],
            ['is_active'=>true]
        );
        return back()->with('success','Subject added.');
    }

    public function updateSubject(Request $request,Subject $subject)
    {
        $data=$request->validate(['name'=>'required|max:150','stage'=>'required|in:Creche,Nursery,Primary,Junior Secondary,Senior Secondary']);
        if(Subject::whereKeyNot($subject->id)->whereRaw('LOWER(name)=?',[strtolower(trim($data['name']))])->where('stage',$data['stage'])->exists()){
            return back()->withErrors(['name'=>'This subject already exists for the selected stage.']);
        }
        $subject->update($data);
        return back()->with('success','Subject updated.');
    }

    public function deleteSubject(Subject $subject)
    {
        $name=$subject->name;
        $subject->delete();
        return back()->with('success',$name.' was deleted successfully.');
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
        $label=$term->session.' '.$term->term;
        $term->delete();
        return back()->with('success',$label.' was deleted successfully.');
    }

    public function storeStudent(Request $request)
    {
        $data=$request->validate(['name'=>'required|max:150','school_class_id'=>'required|exists:school_classes,id','gender'=>'nullable|in:Male,Female','department'=>'nullable|in:General,Science,Art,Commercial','date_of_birth'=>'nullable|date','passport_photo'=>'nullable|image|max:4096']);
        $password=Str::upper(Str::random(8));
        $studentId='EHC'.str_pad((string)(Student::max('id')+1),5,'0',STR_PAD_LEFT);
        $parentCode='P'.str_pad((string)(Student::max('id')+1),6,'0',STR_PAD_LEFT);
        if ($request->hasFile('passport_photo')) {
            $dir=public_path('uploads/students'); if(!is_dir($dir)) mkdir($dir,0755,true);
            $file=$request->file('passport_photo');
            $name='student-'.$studentId.'.'.$file->getClientOriginalExtension(); $file->move($dir,$name); $data['passport_photo']='/uploads/students/'.$name;
        }
        $student=Student::create($data+['student_id'=>$studentId,'parent_code'=>$parentCode,'password'=>Hash::make($password),'must_change_password'=>true]);
        return back()->with('success',"$studentId created. Starting password: $password");
    }

    public function updateStudent(Request $request,Student $student)
    {
        $data=$request->validate([
            'name'=>'required|max:150',
            'school_class_id'=>'required|exists:school_classes,id',
            'gender'=>'nullable|in:Male,Female',
            'department'=>'nullable|in:General,Science,Art,Commercial',
            'date_of_birth'=>'nullable|date',
            'is_active'=>'nullable',
            'passport_photo'=>'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);
        if($request->hasFile('passport_photo')){
            $directory=public_path('uploads');
            if(!is_dir($directory)) mkdir($directory,0755,true);
            $filename='student-'.time().'-'.Str::slug($data['name']).'.'.$request->file('passport_photo')->getClientOriginalExtension();
            $request->file('passport_photo')->move($directory,$filename);
            $data['passport_photo']='/uploads/'.$filename;
        }else{
            unset($data['passport_photo']);
        }
        $student->update($data+['is_active'=>$request->boolean('is_active')]);
        return back()->with('success','Student details updated.');
    }

    public function deleteStudent(Student $student)
    {
        $name=$student->name;
        $student->delete();
        return back()->with('success',$name.' was deleted successfully.');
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
        $name=$staff->name;
        $staff->delete();
        return back()->with('success',$name.' staff account was deleted successfully.');
    }

    public function storeExam(Request $request)
    {
        $data=$request->validate(['title'=>'required|max:180','kind'=>'required|in:test,exam','school_class_id'=>'required|exists:school_classes,id','subject_id'=>'required|exists:subjects,id','term_id'=>'required|exists:terms,id','objective_count'=>'required|integer|min:1','duration_minutes'=>'required|integer|min:5','objective_max'=>'nullable|numeric','starts_at'=>'nullable|date','ends_at'=>'nullable|date']);
        if(!empty($data['starts_at']) && !empty($data['ends_at']) && strtotime($data['ends_at'])<strtotime($data['starts_at'])){
            return back()->withErrors(['starts_at'=>'The exam end time must be after the start time.']);
        }
        $data['objective_max']=$data['kind']==='test'?20:30;
        CbtExam::create($data+['is_published'=>false]);
        return back()->with('success','CBT test or exam created.');
    }

    public function storeQuestion(Request $request,CbtExam $exam)
    {
        abort_unless(!$exam->is_published,422,'Unpublish the CBT before changing its questions.');
        $data=$request->validate(['question'=>'required','option_a'=>'required|max:255','option_b'=>'required|max:255','option_c'=>'required|max:255','option_d'=>'required|max:255','correct_option'=>'required|in:A,B,C,D','mark'=>'required|integer|min:1']);
        ObjectiveQuestion::create($data+['cbt_exam_id'=>$exam->id,'is_active'=>true]);
        return back()->with('success','Objective question added.');
    }

    public function updateQuestion(Request $request,CbtExam $exam,ObjectiveQuestion $question)
    {
        abort_unless(!$exam->is_published,422,'Unpublish the CBT before changing its questions.');
        abort_unless($question->cbt_exam_id==$exam->id,404);
        $data=$request->validate(['question'=>'required','option_a'=>'required|max:255','option_b'=>'required|max:255','option_c'=>'required|max:255','option_d'=>'required|max:255','correct_option'=>'required|in:A,B,C,D','mark'=>'required|integer|min:1','is_active'=>'nullable']);
        $question->update($data+['is_active'=>$request->boolean('is_active',true)]);
        return back()->with('success','CBT question updated.');
    }

    public function deleteQuestion(CbtExam $exam,ObjectiveQuestion $question)
    {
        abort_unless(!$exam->is_published,422,'Unpublish the CBT before changing its questions.');
        abort_unless($question->cbt_exam_id==$exam->id,404);
        $label=\Illuminate\Support\Str::limit($question->question,70);
        $question->delete();
        return back()->with('success','CBT question deleted: '.$label);
    }

    public function toggleExam(CbtExam $exam)
    {
        if(!$exam->is_published){
            $activeQuestionCount=$exam->questions()->where('is_active',true)->count();
            if($activeQuestionCount<$exam->objective_count){
                return back()->withErrors(['exam'=>'Add at least '.$exam->objective_count.' active questions before publishing this CBT.']);
            }
            if($exam->term->is_locked){
                return back()->withErrors(['exam'=>'This term is locked. Unpublish or unlock the term before publishing CBT.']);
            }
            $class=SchoolClass::find($exam->school_class_id);
            if($class){
                $configured=DB::table('class_term_subject')
                    ->where('term_id',$exam->term_id)
                    ->where('school_class_id',$class->id)
                    ->where('subject_id',$exam->subject_id)
                    ->exists();
                if(!$configured){
                    $configured=DB::table('class_subject')
                        ->where('school_class_id',$class->id)
                        ->where('subject_id',$exam->subject_id)
                        ->exists();
                }
                if(!$configured){
                    return back()->withErrors(['exam'=>'Configure this subject in Term Subjects for the class level and term before publishing.']);
                }
            }
        }
        $exam->update(['is_published'=>!$exam->is_published]);
        return back()->with('success',$exam->is_published?'Exam published.':'Exam hidden.');
    }

    public function updateExam(Request $request,CbtExam $exam)
    {
        $data=$request->validate(['title'=>'required|max:180','kind'=>'required|in:test,exam','school_class_id'=>'required|exists:school_classes,id','subject_id'=>'required|exists:subjects,id','term_id'=>'required|exists:terms,id','objective_count'=>'required|integer|min:1','duration_minutes'=>'required|integer|min:5','objective_max'=>'nullable|numeric','starts_at'=>'nullable|date','ends_at'=>'nullable|date']);
        if(!empty($data['starts_at']) && !empty($data['ends_at']) && strtotime($data['ends_at'])<strtotime($data['starts_at'])){
            return back()->withErrors(['starts_at'=>'The exam end time must be after the start time.']);
        }
        if($exam->attempts()->exists()){
            $criticalChanged=$exam->kind!==$data['kind']
                || $exam->school_class_id!=(int)$data['school_class_id']
                || $exam->subject_id!=(int)$data['subject_id']
                || $exam->term_id!=(int)$data['term_id']
                || $exam->objective_count!=(int)$data['objective_count'];
            if($criticalChanged){
                return back()->withErrors(['exam'=>'Critical CBT settings cannot change after an attempt has started. Hide or reopen only with valid corrections.']);
            }
        }
        $data['objective_max']=$data['kind']==='test'?20:30;
        $exam->update($data);
        return back()->with('success','CBT test or exam updated.');
    }

    public function deleteExam(CbtExam $exam)
    {
        $title=$exam->title;
        $exam->delete();
        return back()->with('success',$title.' was deleted successfully.');
    }

    public function assignSubject(Request $request)
    {
        $data=$request->validate([
            'staff_user_id'=>'required|exists:staff_users,id',
            'school_class_id'=>'required|exists:school_classes,id',
            'subject_id'=>'required|exists:subjects,id',
        ]);
        $level=SchoolClass::findOrFail($data['school_class_id']);
        DB::table('staff_subject_assignment')->updateOrInsert([
            'staff_user_id'=>$data['staff_user_id'],
            'school_class_id'=>$level->id,
            'subject_id'=>$data['subject_id'],
        ],['created_at'=>now(),'updated_at'=>now()]);
        DB::table('class_subject')->updateOrInsert([
            'school_class_id'=>$level->id,
            'subject_id'=>$data['subject_id'],
        ],['created_at'=>now(),'updated_at'=>now()]);
        return back()->with('success','Subject assigned to '.$level->name.' '.($level->wing ?: '').' Wing only.');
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
            ->where('id',$record->id)
            ->delete();
        DB::table('class_subject')
            ->where('school_class_id',$class->id)
            ->where('subject_id',$record->subject_id)
            ->delete();
        return back()->with('success','Subject assignment removed from '.$class->name.' '.($class->wing ?: '').'.');
    }

    public function changePassword(Request $request)
    {
        $data=$request->validate([
            'current_password'=>'required',
            'password'=>'required|min:8|confirmed',
        ]);
        $admin=StaffUser::findOrFail(session('cbt_admin_id'));
        if(!Hash::check($data['current_password'],$admin->password)){
            return back()->withErrors(['current_password'=>'The current password is incorrect.']);
        }
        $admin->update(['password'=>Hash::make($data['password']),'must_change_password'=>false]);
        return back()->with('success','Administrator password changed.');
    }

    public function reopenAttempt(CbtAttempt $attempt)
    {
        $exam=$attempt->exam;
        $field=$exam->kind==='test'?'ca1':'cbt_objective';
        $mark=SubjectMark::where('student_id',$attempt->student_id)->where('subject_id',$exam->subject_id)->where('term_id',$exam->term_id)->first();
        if($mark){
            $mark->update([$field=>null]);
            $student=Student::find($attempt->student_id);
            if($student && $student->schoolClass){
                (new ReportCardCalculator())->recalculateSubjectMark($mark,$student->schoolClass);
            }
        }
        $attempt->update([
            'status'=>'in_progress',
            'started_at'=>now(),
            'submitted_at'=>null,
            'expires_at'=>now()->addMinutes($attempt->exam->duration_minutes),
            'answers'=>[],
            'raw_score'=>null,
            'scaled_score'=>null,
            'question_ids'=>null,
        ]);
        return back()->with('success','The CBT attempt was reopened for the student.');
    }

    public function previewCard(ReportCard $card)
    {
        $student=$card->student()->with('schoolClass','subjects')->first();
        $marks=SubjectMark::where('student_id',$card->student_id)->where('term_id',$card->term_id)->with('subject')->get();
        $settings=SchoolSetting::query()->pluck('value','key');
        $summary=(new ReportCardCalculator())->studentSummary($student,$card->term,$card->kind);
        $backUrl=route('cbt.admin.dashboard').'#cards';
        return view('cbt.report-card',compact('card','student','marks','settings','summary','backUrl'));
    }

    public function releaseGeneratedCard(ReportCard $card)
    {
        abort_unless($card->review_status==='principal_reviewed',422);
        $card->update([
            'status'=>'released',
            'released_at'=>now(),
            'reprinted_at'=>null,
            'released_by'=>'Administrator',
        ]);
        return back()->with('success','Report card released to the linked parent.');
    }

    public function retractGeneratedCard(ReportCard $card)
    {
        $card->update([
            'status'=>'draft',
            'released_at'=>null,
            'released_by'=>null,
        ]);
        return back()->with('success','Report card withdrawn from parent view.');
    }

    public function updateCardDetails(Request $request,ReportCard $card)
    {
        $data=$request->validate([
            'times_present'=>'nullable|integer|min:0',
            'times_school_opened'=>'nullable|integer|min:0',
            'form_master_comment'=>'nullable|max:2000',
            'principal_comment'=>'nullable|max:2000',
            'promoted_to'=>'nullable|max:150',
            'teacher_observation'=>'nullable|max:2000',
            'affective_ratings'=>'nullable|array',
            'affective_ratings.*'=>'nullable|integer|min:1|max:5',
        ]);
        $timesPresent=(int)($data['times_present'] ?? 0);
        $timesOpened=(int)($data['times_school_opened'] ?? ($card->term->times_school_opened ?? 0));
        if($timesOpened>0 && $timesPresent>$timesOpened){
            return back()->withErrors(['attendance'=>'Days present cannot be greater than days school opened.']);
        }
        $attendance=[
            'times_present'=>$timesPresent,
            'times_school_opened'=>$timesOpened,
        ];
        $card->update([
            'attendance'=>$attendance,
            'ratings'=>$data['affective_ratings'] ?? null,
            'promoted_to'=>$data['promoted_to'] ?? null,
            'teacher_observation'=>$data['teacher_observation'] ?? null,
            'form_master_comment'=>$data['form_master_comment'] ?? null,
            'principal_comment'=>$data['principal_comment'] ?? null,
            'status'=>'draft',
            'released_at'=>null,
            'released_by'=>null,
            'review_status'=>'draft',
            'class_teacher_saved_at'=>null,
            'class_teacher_saved_by'=>null,
            'principal_reviewed_at'=>null,
            'reviewed_by'=>null,
        ]);
        return back()->with('success','Report-card details updated.');
    }

    public function principalReviewCard(ReportCard $card)
    {
        abort_unless($card->review_status==='class_teacher_saved',422);
        $card->update([
            'review_status'=>'principal_reviewed',
            'principal_reviewed_at'=>now(),
            'reviewed_by'=>'Administrator',
        ]);
        return back()->with('success','Report card reviewed and ready for release.');
    }

    public function releaseCard(Request $request,Student $student,Term $term)
    {
        $kind=$request->input('kind','mid-term');
        if(!in_array($kind,['mid-term','junior','senior'],true)) abort(422);
        $card=ReportCard::updateOrCreate(
            ['student_id'=>$student->id,'term_id'=>$term->id,'kind'=>$kind],
            [
                'form_master_comment'=>$request->input('form_master_comment'),
                'principal_comment'=>$request->input('principal_comment'),
                'attendance'=>$request->input('attendance'),
                'ratings'=>$request->input('ratings'),
                'promoted_to'=>$request->input('promoted_to'),
                'teacher_observation'=>$request->input('teacher_observation'),
                'verification_code'=>$request->input('verification_code') ?: strtoupper('EHC-'.$student->student_id.'-'.$term->id.'-'.substr(bin2hex(random_bytes(4)),0,8)),
            ]
        );
        abort_unless($card->review_status==='principal_reviewed',422);
        $card->update(['status'=>'released','released_at'=>now(),'released_by'=>'Administrator']);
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
            $summary=$calculator->studentSummary($student,$term,$kind);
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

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
use Illuminate\Support\Str;
use App\Support\ReportCardCalculator;
use App\Models\ReportCard;
use App\Models\SchoolSetting;
use App\Models\CbtExam;
use App\Models\ObjectiveQuestion;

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
    public function changeSignature(Request $request)
    {
        $data=$request->validate([
            'signature'=>'required|image|mimes:png,jpg,jpeg,webp|max:2048',
        ]);
        $staff=StaffUser::findOrFail(session('cbt_staff_id'));
        $directory=public_path('uploads/signatures');
        if(!is_dir($directory)) mkdir($directory,0755,true);
        $filename='signature-'.$staff->id.'-'.time().'.'.$request->file('signature')->getClientOriginalExtension();
        $request->file('signature')->move($directory,$filename);
        $staff->update(['photo'=>'/uploads/signatures/'.$filename]);
        return back()->with('success','Your signature has been uploaded for report cards.');
    }
    public function storeCbtQuestion(Request $request,CbtExam $exam)
    {
        $staff=StaffUser::findOrFail(session('cbt_staff_id'));
        abort_unless(in_array($staff->role,['ict','principal','vice_principal','admin'],true),403);
        abort_unless(!$exam->is_published,422,'Unpublish the CBT before changing its questions.');
        $data=$request->validate([
            'question'=>'required',
            'option_a'=>'required|max:255',
            'option_b'=>'required|max:255',
            'option_c'=>'required|max:255',
            'option_d'=>'required|max:255',
            'correct_option'=>'required|in:A,B,C,D',
            'mark'=>'required|integer|min:1|max:5',
        ]);
        ObjectiveQuestion::create($data+['cbt_exam_id'=>$exam->id,'is_active'=>true]);
        return back()->with('success','CBT question added.');
    }
    public function deleteCbtQuestion(CbtExam $exam,ObjectiveQuestion $question)
    {
        $staff=StaffUser::findOrFail(session('cbt_staff_id'));
        abort_unless(in_array($staff->role,['ict','principal','vice_principal','admin'],true),403);
        abort_unless(!$exam->is_published,422,'Unpublish the CBT before changing its questions.');
        abort_unless($question->cbt_exam_id==$exam->id,404);
        $label=\Illuminate\Support\Str::limit($question->question,70);
        $question->delete();
        return back()->with('success','CBT question deleted: '.$label);
    }
    public function storeCbtExam(Request $request)
    {
        $staff=StaffUser::findOrFail(session('cbt_staff_id'));
        abort_unless(in_array($staff->role,['ict','principal','vice_principal','admin'],true),403);
        $data=$request->validate([
            'title'=>'required|max:180',
            'kind'=>'required|in:test,exam',
            'school_class_id'=>'required|exists:school_classes,id',
            'subject_id'=>'required|exists:subjects,id',
            'term_id'=>'required|exists:terms,id',
            'objective_count'=>'required|integer|min:1',
            'duration_minutes'=>'required|integer|min:5',
            'starts_at'=>'nullable|date',
            'ends_at'=>'nullable|date',
        ]);
        if(!empty($data['starts_at']) && !empty($data['ends_at']) && strtotime($data['ends_at'])<strtotime($data['starts_at'])){
            return back()->withErrors(['starts_at'=>'The exam end time must be after the start time.']);
        }
        $data['objective_max']=$data['kind']==='test'?20:30;
        CbtExam::create($data+['is_published'=>false]);
        return back()->with('success','CBT assessment created.');
    }
    public function toggleCbtExam(CbtExam $exam)
    {
        $staff=StaffUser::findOrFail(session('cbt_staff_id'));
        abort_unless(in_array($staff->role,['ict','principal','vice_principal','admin'],true),403);
        if(!$exam->is_published){
            $activeCount=$exam->questions()->where('is_active',true)->count();
            if($activeCount<$exam->objective_count) return back()->withErrors(['exam'=>'Add at least '.$exam->objective_count.' active questions before publishing.']);
            if($exam->term->is_locked) return back()->withErrors(['exam'=>'This term is locked.']);
        }
        $exam->update(['is_published'=>!$exam->is_published]);
        return back()->with('success',$exam->is_published?'CBT published.':'CBT hidden.');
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
        $assignedStudentCount=null;
        $subjectAssignmentRows=DB::table('staff_subject_assignment')
            ->join('school_classes','school_classes.id','=','staff_subject_assignment.school_class_id')
            ->join('subjects','subjects.id','=','staff_subject_assignment.subject_id')
            ->where('staff_subject_assignment.staff_user_id',$staff->id)
            ->where('school_classes.is_active',true)
            ->where('subjects.is_active',true)
            ->select('school_classes.stage','school_classes.name as class_name','school_classes.id as class_id','subjects.id','subjects.name as subject_name')
            ->distinct()
            ->get();
        $isSubjectTeacher=$staff->role==='subject_teacher' || $subjectAssignmentRows->isNotEmpty();
        $classTeacherClasses=SchoolClass::withCount('students')
            ->where('class_teacher_id',$staff->id)
            ->where('is_active',true)
            ->get();
        $isClassTeacher=$staff->role==='class_teacher' || $classTeacherClasses->isNotEmpty();
        $subjectClassIds=$subjectAssignmentRows->pluck('class_id')->unique();
        $classLevelClassIds=$classTeacherClasses->pluck('id');

        $classIds=$subjectClassIds->merge($classLevelClassIds)->unique();
        $classes=SchoolClass::withCount('students')->whereIn('id',$classIds)->where('is_active',true)->get();
        $levelSubjectAssignments=$subjectAssignmentRows
            ->groupBy(fn($row)=>$row->stage.'|'.$row->class_name)
            ->map(fn($rows)=>$rows->map(fn($row)=>['id'=>$row->id,'name'=>$row->subject_name,'stage'=>$row->stage])->unique('id')->values()->all())
            ->all();

        if($isClassTeacher){
            foreach($classTeacherClasses as $class){
                $level=$class->stage.'|'.$class->name.'|'.$class->wing;
                $exactSubjectIds=DB::table('class_subject')->where('school_class_id',$class->id)->pluck('subject_id');
                $levelSubjects=Subject::whereIn('id',$exactSubjectIds)->where('is_active',true)->get();
                $levelSubjectAssignments[$level]=collect($levelSubjectAssignments[$level] ?? [])
                    ->merge($levelSubjects->map(fn($subject)=>['id'=>$subject->id,'name'=>$subject->name,'stage'=>$subject->stage]))
                    ->unique('id')->values()->all();
            }
            $assignedStudentCount=Student::whereIn('school_class_id',$classLevelClassIds)->where('is_active',true)->count();
        }
        $subjects=collect($levelSubjectAssignments)->flatten(1)->unique('id')->map(fn($item)=>(object)$item)->values();
        if(!$isSubjectTeacher && !$isClassTeacher){
            $classes=SchoolClass::withCount('students')->where('is_active',true)->get();
            $subjects=Subject::where('is_active',true)->get();
            $levelSubjectAssignments=DB::table('school_classes')
                ->join('class_subject','class_subject.school_class_id','=','school_classes.id')
                ->join('subjects','subjects.id','=','class_subject.subject_id')
                ->where('school_classes.is_active',true)
                ->where('subjects.is_active',true)
                ->select('school_classes.stage','school_classes.name','subjects.id','subjects.name')
                ->distinct()
                ->get()
                ->groupBy(fn($row)=>$row->stage.'|'.$row->name)
                ->map(fn($rows)=>$rows->map(fn($row)=>['id'=>$row->id,'name'=>$row->name])->values()->all())
                ->all();
        }
        $managedStudents=$isClassTeacher
            ? Student::with('schoolClass')->whereIn('school_class_id',$classLevelClassIds)->latest()->get()
            : collect();
        $reportCards=collect();
        if($isClassTeacher){
            $reportCards=ReportCard::with(['student.schoolClass','term'])
                ->whereHas('student',fn($query)=>$query->whereIn('school_class_id',$classLevelClassIds))
                ->latest()->get();
        }elseif(in_array($staff->role,['ict','principal','vice_principal','admin'],true)){
            $reportCards=ReportCard::with(['student.schoolClass','term'])->latest()->get();
        }
        $cbtExams=in_array($staff->role,['ict','principal','vice_principal','admin'],true)
            ? CbtExam::with(['schoolClass','subject','term','questions'])->latest()->get()
            : collect();
        $reportCardProgress=[];
        foreach($reportCards as $card){
            $student=$card->student;
            $subjects=$this->participatingSubjects($student,$card->term);
            $marks=SubjectMark::where('student_id',$card->student_id)
                ->where('term_id',$card->term_id)
                ->get()
                ->keyBy('subject_id');
            $completed=0;
            $missing=[];
            foreach($subjects as $subject){
                $mark=$marks->get($subject->id);
                $done=$card->kind==='mid-term'
                    ? $mark && $mark->ca1!==null
                    : $mark && $mark->ca1!==null && $mark->ca2!==null && $mark->note!==null && ($mark->theory!==null || $mark->cbt_objective!==null);
                if($done) $completed++;
                else $missing[]=$subject->name;
            }
            $total=$subjects->count();
            $reportCardProgress[$card->id]=[
                'completed'=>$completed,
                'total'=>$total,
                'percent'=>$total>0?round(($completed/$total)*100):100,
                'missing'=>$missing,
            ];
        }
        $subjectAssignmentSubjects=collect($subjectAssignmentRows)
            ->map(fn($row)=>(object)['id'=>$row->id,'name'=>$row->subject_name,'stage'=>$row->stage])
            ->unique('id')->values();
        $subjectAssignmentClasses=$subjectAssignmentRows
            ->map(fn($row)=>SchoolClass::find($row->class_id))
            ->filter()
            ->unique(fn($class)=>$class->stage.'|'.$class->name)
            ->values();
        $classTermSubjects=[];
        if($isClassTeacher){
            foreach($classTeacherClasses as $class){
                foreach(Term::latest()->get() as $term){
                    foreach([null,'General','Science','Art','Commercial'] as $department){
                        $subjectIds=DB::table('class_term_subject')
                            ->where('school_class_id',$class->id)
                            ->where('term_id',$term->id)
                            ->when($department===null,fn($query)=>$query->whereNull('department'),fn($query)=>$query->where('department',$department))
                            ->pluck('subject_id');
                        $classTermSubjects[$class->id.'|'.$term->id.'|'.($department ?: 'General')]=
                            $subjectIds->map(fn($id)=>(int)$id)->values()->all();
                    }
                }
            }
        }
        $subjectAssignmentMap=$subjectAssignmentRows
            ->groupBy(fn($row)=>$row->stage.'|'.$row->class_name)
            ->map(fn($rows)=>$rows->map(fn($row)=>['id'=>$row->id,'name'=>$row->subject_name,'stage'=>$row->stage])->unique('id')->values()->all())
            ->all();
        $classViewSubjectMap=[];
        if($isClassTeacher){
            foreach($classTeacherClasses as $class){
                $level=$class->stage.'|'.$class->name.'|'.$class->wing;
                $exactSubjectIds=DB::table('class_subject')->where('school_class_id',$class->id)->pluck('subject_id');
                $classViewSubjectMap[$level]=Subject::whereIn('id',$exactSubjectIds)->where('is_active',true)->get()
                    ->map(fn($subject)=>['id'=>$subject->id,'name'=>$subject->name,'stage'=>$subject->stage])->values()->all();
            }
        }
        return view('cbt.staff-dashboard',[
            'staff'=>$staff,
            'classes'=>$classes,
            'subjects'=>$subjects,
            'terms'=>Term::latest()->get(),
            'levelSubjectAssignments'=>$levelSubjectAssignments,
            'assignedStudentCount'=>$assignedStudentCount,
            'isClassTeacher'=>$isClassTeacher,
            'isSubjectTeacher'=>$isSubjectTeacher,
            'managedStudents'=>$managedStudents,
            'subjectAssignmentSubjects'=>$subjectAssignmentSubjects,
            'subjectAssignmentClasses'=>$subjectAssignmentClasses,
            'subjectAssignmentMap'=>$subjectAssignmentMap,
            'classViewSubjectMap'=>$classViewSubjectMap,
            'classTeacherClasses'=>$classTeacherClasses,
            'reportCards'=>$reportCards,
            'reportCardProgress'=>$reportCardProgress,
            'cbtExams'=>$cbtExams,
            'classTermSubjects'=>$classTermSubjects,
        ]);
    }
    public function downloadTemplate(Request $request,SchoolClass $schoolClass,Subject $subject)
    {
        $staff=StaffUser::findOrFail(session('cbt_staff_id'));
        $assigned=DB::table('staff_subject_assignment')
            ->join('school_classes','school_classes.id','=','staff_subject_assignment.school_class_id')
            ->where('staff_subject_assignment.staff_user_id',$staff->id)
            ->where('staff_subject_assignment.subject_id',$subject->id)
            ->where('school_classes.id',$schoolClass->id)
            ->exists();
        abort_unless($assigned,403);
        $term=Term::findOrFail($request->query('term_id'));
        $levelClassIds=DB::table('staff_subject_assignment')
            ->where('staff_user_id',$staff->id)
            ->where('subject_id',$subject->id)
            ->pluck('school_class_id');
        $students=Student::whereIn('school_class_id',$levelClassIds)->where('is_active',true)->orderBy('name')->get();
        $marks=SubjectMark::where('subject_id',$subject->id)->where('term_id',$term->id)->get()->keyBy('student_id');
        $filename=Str::slug($schoolClass->name.'-'.$schoolClass->wing.'-'.$subject->name.'-'.$term->term).'-marks.csv';
        return response()->streamDownload(function() use($students,$marks){
            $output=fopen('php://output','w');
            fputcsv($output,['student_id','student_name','wing','first_test_cbt_20','ca2_15','note_5','theory_30','end_term_cbt_30']);
            foreach($students as $student){
                $mark=$marks->get($student->id);
                fputcsv($output,[
                    $student->student_id,
                    $student->name,
                    $student->schoolClass?->wing ?: '',
                    $mark?->ca1,
                    $mark?->ca2,
                    $mark?->note,
                    $mark?->theory,
                    $mark?->cbt_objective,
                ]);
            }
            fclose($output);
        },$filename,['Content-Type'=>'text/csv']);
    }

    public function importMarks(Request $request,SchoolClass $schoolClass,Subject $subject)
    {
        $staff=StaffUser::findOrFail(session('cbt_staff_id'));
        $assigned=DB::table('staff_subject_assignment')
            ->join('school_classes','school_classes.id','=','staff_subject_assignment.school_class_id')
            ->where('staff_subject_assignment.staff_user_id',$staff->id)
            ->where('staff_subject_assignment.subject_id',$subject->id)
            ->where('school_classes.id',$schoolClass->id)
            ->exists();
        abort_unless($assigned,403);
        $data=$request->validate([
            'term_id'=>'required|exists:terms,id',
            'marks_file'=>'required|file|mimes:csv,txt|max:5120',
        ]);
        $term=Term::findOrFail($data['term_id']);
        if($term->is_locked) return back()->withErrors(['marks'=>'This term is locked.']);
        $levelClassIds=DB::table('staff_subject_assignment')
            ->where('staff_user_id',$staff->id)
            ->where('subject_id',$subject->id)
            ->pluck('school_class_id');
        $handle=fopen($request->file('marks_file')->getRealPath(),'r');
        if(!$handle) return back()->withErrors(['marks'=>'The uploaded file could not be read.']);
        $header=fgetcsv($handle);
        if(!$header) return back()->withErrors(['marks'=>'The uploaded file is empty.']);
        $header=array_map(fn($item)=>str_replace([' ','-'],['_','_'],strtolower(trim((string)$item))),$header);
        $header=array_map(fn($item)=>trim($item,"\xEF\xBB\xBF"),$header);
        $required=['student_id'];
        foreach($required as $column){
            if(!in_array($column,$header,true)) return back()->withErrors(['marks'=>'Missing required column: '.$column]);
        }
        $index=array_flip($header);
        $count=0;
        $skipped=0;
        $issues=[];
        while(($row=fgetcsv($handle))!==false){
            if(count(array_filter($row,fn($value)=>trim((string)$value)!==''))===0) continue;
            $studentId=trim((string)($row[$index['student_id']]??''));
            if($studentId==='') continue;
            $student=Student::where('student_id',$studentId)->whereIn('school_class_id',$levelClassIds)->where('is_active',true)->first();
            if(!$student){ $skipped++; continue; }
            $old=SubjectMark::where('student_id',$student->id)->where('subject_id',$subject->id)->where('term_id',$term->id)->first();
            $ca1=$this->csvOptionalScore($row[$index['first_test_cbt_20']]??null,20,$old?->ca1);
            $ca2=$this->csvOptionalScore($row[$index['ca2_15']]??null,15,$old?->ca2);
            $note=$this->csvOptionalScore($row[$index['note_5']]??null,5,$old?->note);
            $theory=$this->csvOptionalScore($row[$index['theory_30']]??null,30,$old?->theory);
            $cbt=$this->csvOptionalScore($row[$index['end_term_cbt_30']]??null,30,$old?->cbt_objective);
            if($ca1['issue'] || $ca2['issue'] || $note['issue'] || $theory['issue'] || $cbt['issue']){
                $issues[]=$studentId.': '.implode(', ',array_filter([$ca1['issue'],$ca2['issue'],$note['issue'],$theory['issue'],$cbt['issue']]));
            }
            $ca1=$ca1['value']; $ca2=$ca2['value']; $note=$note['value']; $theory=$theory['value']; $cbt=$cbt['value'];
            $old=SubjectMark::where('student_id',$student->id)->where('subject_id',$subject->id)->where('term_id',$term->id)->first();
            $exam=(float)($cbt??0)+(float)$theory;
            $total=(float)($ca1??0)+(float)$ca2+(float)$note+$exam;
            $mark=SubjectMark::updateOrCreate(['student_id'=>$student->id,'subject_id'=>$subject->id,'term_id'=>$term->id],[
                'ca1'=>$ca1,'ca2'=>$ca2,'note'=>$note,'theory'=>$theory,'cbt_objective'=>$cbt,'exam'=>$exam,'total'=>round($total,2),
            ]);
            (new ReportCardCalculator())->recalculateSubjectMark($mark,$schoolClass);
            $audit=$mark->audit ?: [];
            $audit[]=['source'=>'manual_subject_teacher','staff_id'=>$staff->id,'subject_id'=>$subject->id,'term_id'=>$term->id,'at'=>now()->toIso8601String()];
            $mark->update(['audit'=>$audit]);
            $audit=$mark->audit ?: [];
            $audit[]=['source'=>'manual','staff_id'=>$staff->id,'subject_id'=>$subject->id,'term_id'=>$term->id,'at'=>now()->toIso8601String()];
            $mark->update(['audit'=>$audit]);
            $audit=$mark->audit ?: [];
            $audit[]=['source'=>'import','staff_id'=>$staff->id,'subject_id'=>$subject->id,'term_id'=>$term->id,'at'=>now()->toIso8601String()];
            $mark->update(['audit'=>$audit]);
            $count++;
        }
        fclose($handle);
        $this->calculatePositions($schoolClass,$subject,$term);
        (new ReportCardCalculator())->syncLiveReportCards($schoolClass,$term);
        $studentIds=Student::whereIn('school_class_id',$levelClassIds)->pluck('id');
        ReportCard::whereIn('student_id',$studentIds)
            ->where('term_id',$term->id)
            ->update([
                'status'=>'draft',
                'released_at'=>null,
                'review_status'=>'draft',
                'class_teacher_saved_at'=>null,
                'class_teacher_saved_by'=>null,
                'principal_reviewed_at'=>null,
                'reviewed_by'=>null,
                'released_by'=>null,
            ]);
        $message=$count.' student mark rows imported and report cards updated.';
        if($skipped>0) $message.=' '.$skipped.' unknown or inactive student rows were skipped.';
        if($issues) $message.=' Invalid values were left unchanged: '.implode('; ',array_slice($issues,0,5));
        return back()->with('success',$message);
    }

    private function csvScore($value,float $maximum): ?float
    {
        if($value===null || trim((string)$value)==='') return null;
        if(!is_numeric($value)) return null;
        $score=(float)$value;
        return $score>=0 && $score<=($maximum+0.001) ? $score : null;
    }

    private function csvOptionalScore($value,float $maximum,$existing): array
    {
        if($value===null || trim((string)$value)===''){
            return ['value'=>$existing,'issue'=>null];
        }
        $text=strtolower(trim((string)$value));
        if(in_array($text,['absent','na','n/a','none','false'],true)){
            return ['value'=>$existing,'issue'=>'Boolean or absence marker ignored; existing value kept'];
        }
        if(!is_numeric($text)){
            return ['value'=>$existing,'issue'=>'non-numeric value ignored'];
        }
        $score=(float)$text;
        if(!is_finite($score)){
            return ['value'=>$existing,'issue'=>'invalid numeric value ignored'];
        }
        if($score<0 || $score>$maximum){
            return ['value'=>$existing,'issue'=>'value outside 0-'.$maximum.' ignored'];
        }
        return ['value'=>$score,'issue'=>null];
    }

    public function sheet(Request $request,SchoolClass $schoolClass,Subject $subject)
    {
        $staff=StaffUser::findOrFail(session('cbt_staff_id'));
        $classAssigned=false;
        $subjectAssigned=false;
        if(in_array($staff->role,['subject_teacher','class_teacher'],true)){
            $classAssigned=SchoolClass::where('stage',$schoolClass->stage)
                ->where('name',$schoolClass->name)
                ->where('wing',$schoolClass->wing)
                ->where('class_teacher_id',$staff->id)
                ->where('is_active',true)
                ->exists();
            $subjectAssigned=DB::table('staff_subject_assignment')
                ->join('school_classes','school_classes.id','=','staff_subject_assignment.school_class_id')
                ->where('staff_subject_assignment.staff_user_id',$staff->id)
                ->where('staff_subject_assignment.subject_id',$subject->id)
                ->where('school_classes.id',$schoolClass->id)
                ->exists();
            abort_unless($classAssigned || $subjectAssigned,403);
        }
        $term=Term::findOrFail($request->query('term_id'));
        $levelClassIds=$classAssigned
            ? collect([$schoolClass->id])
            : DB::table('staff_subject_assignment')
                ->where('staff_user_id',$staff->id)
                ->where('subject_id',$subject->id)
                ->pluck('school_class_id');
        $students=Student::whereIn('school_class_id',$levelClassIds)->where('is_active',true)->orderBy('name')->get();
        $marks=SubjectMark::where('subject_id',$subject->id)->where('term_id',$term->id)->get()->keyBy('student_id');
        $canEditMarks=$subjectAssigned || $classAssigned;
        return view('cbt.teacher-sheet',compact('schoolClass','subject','term','students','marks','canEditMarks'));
    }
    public function saveSheet(Request $request,SchoolClass $schoolClass,Subject $subject)
    {
        $term=Term::findOrFail($request->input('term_id'));
        if($term->is_locked) return back()->withErrors(['marks'=>'This term is locked.']);
        $staff=StaffUser::findOrFail(session('cbt_staff_id'));
        $subjectAssigned=DB::table('staff_subject_assignment')
            ->join('school_classes','school_classes.id','=','staff_subject_assignment.school_class_id')
            ->where('staff_subject_assignment.staff_user_id',$staff->id)
            ->where('staff_subject_assignment.subject_id',$subject->id)
            ->where('school_classes.id',$schoolClass->id)
            ->exists();
        $classAssigned=SchoolClass::where('stage',$schoolClass->stage)
            ->where('name',$schoolClass->name)
            ->where('wing',$schoolClass->wing)
            ->where('class_teacher_id',$staff->id)
            ->where('is_active',true)
            ->exists();
        if(!$subjectAssigned && !$classAssigned){
            return back()->withErrors(['marks'=>'This mark sheet is outside your assigned subject or exact wing.']);
        }
        $scores=$request->validate(['scores'=>'required|array','scores.*.ca1'=>'nullable|numeric|min:0|max:20','scores.*.ca2'=>'nullable|numeric|min:0|max:15','scores.*.note'=>'nullable|numeric|min:0|max:5','scores.*.theory'=>'nullable|numeric|min:0|max:30']);
        $levelClassIds=$classAssigned
            ? collect([$schoolClass->id])
            : DB::table('staff_subject_assignment')
                ->where('staff_user_id',$staff->id)
                ->where('subject_id',$subject->id)
                ->pluck('school_class_id');
        foreach($scores['scores'] as $studentId=>$values){
            if(!Student::where('id',$studentId)->where('is_active',true)->whereIn('school_class_id',$levelClassIds)->exists()) abort(403);
            $old=SubjectMark::where('student_id',$studentId)->where('subject_id',$subject->id)->where('term_id',$term->id)->first();
            $ca1=$values['ca1']!==null&&$values['ca1']!==''?(float)$values['ca1']:($old?->ca1);
            $ca2=$values['ca2']!==null&&$values['ca2']!==''?(float)$values['ca2']:($old?->ca2);
            $note=$values['note']!==null&&$values['note']!==''?(float)$values['note']:($old?->note);
            $theory=$values['theory']!==null&&$values['theory']!==''?(float)$values['theory']:($old?->theory);
            $cbt=$old?->cbt_objective;
            $exam=($cbt!==null?$cbt:0)+($theory!==null?$theory:0);
            $total=($ca1!==null?$ca1:0)+($ca2!==null?$ca2:0)+($note!==null?$note:0)+$exam;
            $level=$schoolClass->stage==='Senior Secondary'?'Senior':'Junior';
            $grade=(new ReportCardCalculator())->subjectGrade($total,$level);
            $mark=SubjectMark::updateOrCreate(['student_id'=>$studentId,'subject_id'=>$subject->id,'term_id'=>$term->id],[
                'ca1'=>$ca1,'ca2'=>$ca2,'note'=>$note,'theory'=>$theory,'cbt_objective'=>$cbt,'exam'=>$exam,'total'=>round($total),'grade'=>$grade['grade'],'remark'=>$grade['remark'],
            ]);
            (new ReportCardCalculator())->recalculateSubjectMark($mark,$schoolClass);
            $audit=$mark->audit ?: [];
            $audit[]=['source'=>$subjectAssigned?'manual_subject_teacher':'manual_class_teacher','staff_id'=>$staff->id,'subject_id'=>$subject->id,'term_id'=>$term->id,'at'=>now()->toIso8601String()];
            $mark->update(['audit'=>$audit]);
        }
        $this->calculatePositions($schoolClass,$subject,$term);
        (new ReportCardCalculator())->syncLiveReportCards($schoolClass,$term);
        $studentIds=Student::whereIn('school_class_id',$levelClassIds)->pluck('id');
        ReportCard::whereIn('student_id',$studentIds)
            ->where('term_id',$term->id)
            ->update([
                'status'=>'draft',
                'released_at'=>null,
                'review_status'=>'draft',
                'class_teacher_saved_at'=>null,
                'class_teacher_saved_by'=>null,
                'principal_reviewed_at'=>null,
                'reviewed_by'=>null,
                'released_by'=>null,
            ]);
        return back()->with('success','Marks saved and positions calculated.');
    }
    public function storeStudent(Request $request)
    {
        $staff=StaffUser::findOrFail(session('cbt_staff_id'));
        abort_unless($staff->role==='class_teacher' || $staff->role==='subject_teacher',403);
        $data=$request->validate([
            'name'=>'required|max:150',
            'school_class_id'=>'required|exists:school_classes,id',
            'gender'=>'nullable|in:Male,Female',
            'department'=>'nullable|in:General,Science,Art,Commercial',
            'department'=>'nullable|in:General,Science,Art,Commercial',
            'date_of_birth'=>'nullable|date',
            'passport_photo'=>'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);
        $schoolClass=SchoolClass::findOrFail($data['school_class_id']);
        abort_unless($schoolClass->class_teacher_id==$staff->id && $schoolClass->is_active,403);
        $password=Str::upper(Str::random(8));
        do { $studentId='EHC'.str_pad((string)((Student::max('id')??0)+1),5,'0',STR_PAD_LEFT); } while(Student::where('student_id',$studentId)->exists());
        do { $parentCode='P'.str_pad((string)((Student::max('id')??0)+1),6,'0',STR_PAD_LEFT); } while(Student::where('parent_code',$parentCode)->exists());
        $data['passport_photo']=null;
        if($request->hasFile('passport_photo')){
            $directory=public_path('uploads');
            if(!is_dir($directory)) mkdir($directory,0755,true);
            $filename='student-'.time().'-'.Str::slug($data['name']).'.'.$request->file('passport_photo')->getClientOriginalExtension();
            $request->file('passport_photo')->move($directory,$filename);
            $data['passport_photo']= '/uploads/'.$filename;
        }
        $student=Student::create($data+[
            'student_id'=>$studentId,
            'parent_code'=>$parentCode,
            'password'=>Hash::make($password),
            'must_change_password'=>true,
            'is_active'=>true,
        ]);
        return back()->with('success',"{$studentId} created. Starting password: {$password}");
    }
    public function previewReportCard(ReportCard $card)
    {
        $staff=StaffUser::findOrFail(session('cbt_staff_id'));
        $student=$card->student()->with('schoolClass','subjects')->first();
        $allowed=in_array($staff->role,['ict','principal','vice_principal','admin'],true);
        if($staff->role==='class_teacher'){
            $allowed=SchoolClass::where('id',$student->school_class_id)->where('class_teacher_id',$staff->id)->where('is_active',true)->exists();
        }
        abort_unless($allowed,403);
        $marks=SubjectMark::where('student_id',$card->student_id)->where('term_id',$card->term_id)->with('subject')->get();
        $settings=SchoolSetting::query()->pluck('value','key');
        $summary=(new ReportCardCalculator())->studentSummary($student,$card->term,$card->kind);
        $backUrl=route('staff.cbt.dashboard').'#report-cards';
        return view('cbt.report-card',compact('card','student','marks','settings','summary','backUrl'));
    }

    public function releaseReportCard(ReportCard $card)
    {
        $staff=StaffUser::findOrFail(session('cbt_staff_id'));
        abort_unless(in_array($staff->role,['ict','principal','vice_principal','admin'],true),403);
        abort_unless($card->review_status==='principal_reviewed',422);
        $roleLabel=$staff->role==='ict'?'ICT':str_replace('_',' ',ucfirst($staff->role));
        $card->update(['status'=>'released','released_at'=>now(),'released_by'=>$staff->name.' ('.$roleLabel.')']);
        return back()->with('success','Report card released to the linked parent.');
    }

    public function retractReportCard(ReportCard $card)
    {
        $staff=StaffUser::findOrFail(session('cbt_staff_id'));
        abort_unless(in_array($staff->role,['ict','principal','vice_principal','admin'],true),403);
        $card->update(['status'=>'draft','released_at'=>null,'released_by'=>null]);
        return back()->with('success','Report card withdrawn from parent view.');
    }

    public function generateComment(ReportCard $card)
    {
        $staff=StaffUser::findOrFail(session('cbt_staff_id'));
        $student=$card->student()->with('schoolClass')->first();
        $allowed=in_array($staff->role,['ict','principal','vice_principal','admin','subject_teacher'],true);
        if($staff->role==='class_teacher'){
            $allowed=SchoolClass::where('id',$student->school_class_id)->where('class_teacher_id',$staff->id)->where('is_active',true)->exists();
        }
        abort_unless($allowed,403);
        $summary=(new ReportCardCalculator())->studentSummary($student,$card->term,$card->kind);
        $percentage=(float)$summary['percentage'];
        if($percentage>=75){
            $suggestion=$student->name.' has demonstrated excellent academic performance, consistent effort and positive participation. '.$student->name.' should sustain this outstanding standard.';
        }elseif($percentage>=60){
            $suggestion=$student->name.' has shown very good progress and a positive attitude to learning. With continued focus and regular practice, further improvement is achievable.';
        }elseif($percentage>=50){
            $suggestion=$student->name.' has made steady progress. Increased attention to classwork, assignments and revision will strengthen future performance.';
        }else{
            $suggestion=$student->name.' is encouraged to improve participation, complete assignments regularly and seek additional guidance. Consistent effort will lead to better results.';
        }
        $card->update(['form_master_comment'=>$suggestion]);
        return back()->with('success','Suggested performance comment generated and may now be edited.');
    }

    public function classTeacherSaveCard(ReportCard $card)
    {
        $staff=StaffUser::findOrFail(session('cbt_staff_id'));
        abort_unless($staff->role==='class_teacher',403);
        $student=$card->student()->with('schoolClass')->first();
        $allowed=SchoolClass::where('id',$student->school_class_id)->where('class_teacher_id',$staff->id)->where('is_active',true)->exists();
        abort_unless($allowed,403);
        if(!trim((string)$card->form_master_comment)){
            return back()->withErrors(['comment'=>'Add or generate a form-master comment before saving.']);
        }
        if($card->kind!== 'mid-term'){
            $attendance=$card->attendance ?? [];
            $timesOpened=(int)($attendance['times_school_opened'] ?? $card->term->times_school_opened ?? 0);
            $timesPresent=(int)($attendance['times_present'] ?? 0);
            if($timesOpened<=0){
                return back()->withErrors(['attendance'=>'Enter the number of days school opened before submission.']);
            }
            if($timesPresent<0 || $timesPresent>$timesOpened){
                return back()->withErrors(['attendance'=>'Days present must be between 0 and the number of days school opened.']);
            }
            if(!trim((string)$card->promoted_to)){
                return back()->withErrors(['promotion'=>'Enter the class or level the student is promoted to before submission.']);
            }
            $ratings=$card->ratings ?? [];
            if(count(array_filter($ratings,fn($value)=>is_numeric($value)&&$value>=1&&$value<=5))<4){
                return back()->withErrors(['ratings'=>'Complete all four affective ratings from 1 to 5 before submission.']);
            }
        }
        $subjects=$this->participatingSubjects($student,$card->term);
        $marks=SubjectMark::where('student_id',$card->student_id)->where('term_id',$card->term_id)->get()->keyBy('subject_id');
        $missing=[];
        foreach($subjects as $subject){
            $mark=$marks->get($subject->id);
            $done=$card->kind==='mid-term'
                ? $mark && $mark->ca1!==null
                : $mark && $mark->ca1!==null && $mark->ca2!==null && $mark->note!==null && ($mark->theory!==null || $mark->cbt_objective!==null);
            if(!$done) $missing[]=$subject->name;
        }
        if($missing){
            return back()->withErrors(['marks'=>'Cannot save: subject marks are incomplete for '.implode(', ',array_slice($missing,0,8)).'.']);
        }
        $card->update([
            'review_status'=>'class_teacher_saved',
            'class_teacher_saved_at'=>now(),
            'class_teacher_saved_by'=>$staff->name,
            'principal_reviewed_at'=>null,
            'reviewed_by'=>null,
        ]);
        return back()->with('success','Report card saved and submitted for principal review.');
    }

    public function classTeacherSaveClass(Request $request, SchoolClass $schoolClass, Term $term)
    {
        $staff=StaffUser::findOrFail(session('cbt_staff_id'));
        abort_unless($staff->role==='class_teacher',403);
        abort_unless(SchoolClass::where('id',$schoolClass->id)
            ->where('class_teacher_id',$staff->id)
            ->where('is_active',true)
            ->exists(),403);

        $cards=ReportCard::with(['student.schoolClass','term'])
            ->where('term_id',$term->id)
            ->whereIn('review_status',['draft','class_teacher_saved'])
            ->whereHas('student',fn($query)=>$query->where('school_class_id',$schoolClass->id))
            ->get();
        $selectedIds=$request->input('card_ids');
        if(is_array($selectedIds)){
            $cards=$cards->whereIn('id',array_map('intval',$selectedIds))->values();
        }
        abort_unless($cards->isNotEmpty(),422);

        $missing=[];
        foreach($cards as $card){
            if(!trim((string)$card->form_master_comment)){
                $missing[]=$card->student->name.' has no form-master comment';
                continue;
            }
            if($card->kind!== 'mid-term'){
                $attendance=$card->attendance ?? [];
                $timesOpened=(int)($attendance['times_school_opened'] ?? $card->term->times_school_opened ?? 0);
                $timesPresent=(int)($attendance['times_present'] ?? 0);
                if($timesOpened<=0 || $timesPresent>$timesOpened){
                    $missing[]=$card->student->name.': attendance details are incomplete';
                }
                if(!trim((string)$card->promoted_to)){
                    $missing[]=$card->student->name.': promotion class is missing';
                }
                $ratings=$card->ratings ?? [];
                if(count(array_filter($ratings,fn($value)=>is_numeric($value)&&$value>=1&&$value<=5))<4){
                    $missing[]=$card->student->name.': affective ratings are incomplete';
                }
            }
            $subjects=$this->participatingSubjects($card->student,$term);
            $marks=SubjectMark::where('student_id',$card->student_id)->where('term_id',$term->id)->get()->keyBy('subject_id');
            foreach($subjects as $subject){
                $mark=$marks->get($subject->id);
                $done=$card->kind==='mid-term'
                    ? $mark && $mark->ca1!==null
                    : $mark && $mark->ca1!==null && $mark->ca2!==null && $mark->note!==null && ($mark->theory!==null || $mark->cbt_objective!==null);
                if(!$done){
                    $missing[]=$card->student->name.': '.$subject->name;
                }
            }
        }
        if($missing){
            return back()->withErrors(['save-class'=>'Cannot submit the whole class: '.implode('; ',array_slice(array_unique($missing),0,12)).'.']);
        }

        $count=0;
        foreach($cards as $card){
            if($card->review_status==='draft'){
                $card->update([
                    'review_status'=>'class_teacher_saved',
                    'class_teacher_saved_at'=>now(),
                    'class_teacher_saved_by'=>$staff->name,
                    'principal_reviewed_at'=>null,
                    'reviewed_by'=>null,
                ]);
                $count++;
            }
        }
        return back()->with('success',$count.' report cards in '.$schoolClass->name.' '.($schoolClass->wing ?: '').' saved and submitted to the principal.');
    }

    public function principalReviewCard(ReportCard $card)
    {
        $staff=StaffUser::findOrFail(session('cbt_staff_id'));
        abort_unless(in_array($staff->role,['principal','vice_principal','admin','ict'],true),403);
        abort_unless($card->review_status==='class_teacher_saved',422);
        $roleLabel=$staff->role==='ict'?'ICT':str_replace('_',' ',ucfirst($staff->role));
        $card->update([
            'review_status'=>'principal_reviewed',
            'principal_reviewed_at'=>now(),
            'reviewed_by'=>$staff->name.' ('.$roleLabel.')',
        ]);
        return back()->with('success','Report card reviewed and ready for release.');
    }

    public function saveClassTermSubjects(Request $request, SchoolClass $schoolClass, Term $term)
    {
        $staff=StaffUser::findOrFail(session('cbt_staff_id'));
        abort_unless($staff->role==='class_teacher',403);
        abort_unless(SchoolClass::where('id',$schoolClass->id)
            ->where('class_teacher_id',$staff->id)
            ->where('is_active',true)
            ->exists(),403);
        $data=$request->validate([
            'subject_ids'=>'required|array|min:1',
            'subject_ids.*'=>'integer|exists:subjects,id',
            'department'=>'nullable|in:General,Science,Art,Commercial',
            'apply_all_wings'=>'nullable|boolean',
        ]);
        $department=trim((string)($data['department'] ?? ''));
        $department=$department && $department!== 'General' ? $department : null;
        $targetClasses=collect([$schoolClass->id]);
        if($request->boolean('apply_all_wings')){
            $targetClasses=SchoolClass::where('stage',$schoolClass->stage)
                ->where('name',$schoolClass->name)
                ->where('is_active',true)
                ->pluck('id');
        }
        foreach($targetClasses as $classId){
            DB::table('class_term_subject')->where('school_class_id',$classId)->where('term_id',$term->id)->where(function($query)use($department){
                if($department) $query->where('department',$department);
                else $query->whereNull('department');
            })->delete();
            foreach(array_unique(array_map('intval',$data['subject_ids'])) as $subjectId){
                $valid=DB::table('class_subject')->where('school_class_id',$classId)->where('subject_id',$subjectId)->exists();
                if($request->boolean('apply_all_wings')){
                    DB::table('class_subject')->updateOrInsert(
                        ['school_class_id'=>$classId,'subject_id'=>$subjectId],
                        ['created_at'=>now(),'updated_at'=>now()]
                    );
                    $valid=true;
                }
                if($valid){
                    DB::table('class_term_subject')->insert([
                        'school_class_id'=>$classId,'term_id'=>$term->id,'subject_id'=>$subjectId,
                        'department'=>$department,'created_at'=>now(),'updated_at'=>now(),
                    ]);
                }
            }
        }
        $scope=$request->boolean('apply_all_wings')
            ? 'all wings of '.$schoolClass->stage.' '.$schoolClass->name
            : $schoolClass->name.' '.$schoolClass->wing;
        $departmentLabel=$department ? ' for '.$department : '';
        return back()->with('success','Term subjects saved'.$departmentLabel.' for '.$scope.'.');
    }

    public function principalReviewClass(SchoolClass $schoolClass, Term $term)
    {
        $staff=StaffUser::findOrFail(session('cbt_staff_id'));
        abort_unless(in_array($staff->role,['principal','vice_principal','admin','ict'],true),403);
        $studentIds=Student::where('school_class_id',$schoolClass->id)->where('is_active',true)->pluck('id');
        $count=ReportCard::whereIn('student_id',$studentIds)
            ->where('term_id',$term->id)
            ->where('review_status','class_teacher_saved')
            ->update([
                'review_status'=>'principal_reviewed',
                'principal_reviewed_at'=>now(),
                'reviewed_by'=>$staff->name.' ('.($staff->role==='ict'?'ICT':str_replace('_',' ',ucfirst($staff->role))).')',
            ]);
        if($count===0){
            return back()->withErrors(['review'=>'No submitted report cards are awaiting review for this class and term.']);
        }
        return back()->with('success',$count.' report cards in '.$schoolClass->name.' '.($schoolClass->wing ?: '').' have been reviewed.');
    }

    public function updateReportCardDetails(Request $request,ReportCard $card)
    {
        $staff=StaffUser::findOrFail(session('cbt_staff_id'));
        $student=$card->student()->with('schoolClass')->first();
        $allowed=in_array($staff->role,['ict','principal','vice_principal','admin'],true);
        if($staff->role==='class_teacher'){
            $allowed=SchoolClass::where('id',$student->school_class_id)->where('class_teacher_id',$staff->id)->where('is_active',true)->exists();
        }
        abort_unless($allowed,403);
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
        $card->update([
            'attendance'=>[
                'times_present'=>$timesPresent,
                'times_school_opened'=>$timesOpened,
            ],
            'ratings'=>$data['affective_ratings'] ?? null,
            'promoted_to'=>$data['promoted_to'] ?? null,
            'teacher_observation'=>$data['teacher_observation'] ?? null,
            'form_master_comment'=>$data['form_master_comment'] ?? null,
            'principal_comment'=>in_array($staff->role,['principal','vice_principal','admin','ict'],true)
                ? ($data['principal_comment'] ?? null)
                : $card->principal_comment,
            'status'=>$staff->role==='class_teacher'?'draft':$card->status,
            'released_at'=>$staff->role==='class_teacher'?null:$card->released_at,
            'released_by'=>$staff->role==='class_teacher'?null:$card->released_by,
            'review_status'=>$staff->role==='class_teacher'?'draft':$card->review_status,
            'class_teacher_saved_at'=>$staff->role==='class_teacher'?null:$card->class_teacher_saved_at,
            'class_teacher_saved_by'=>$staff->role==='class_teacher'?null:$card->class_teacher_saved_by,
            'principal_reviewed_at'=>$staff->role==='class_teacher'?null:$card->principal_reviewed_at,
            'reviewed_by'=>$staff->role==='class_teacher'?null:$card->reviewed_by,
        ]);
        return back()->with('success','Report-card details updated.');
    }

    public function updateStudent(Request $request,Student $student)
    {
        $staff=StaffUser::findOrFail(session('cbt_staff_id'));
        abort_unless($staff->role==='class_teacher' || $staff->role==='subject_teacher',403);
        $data=$request->validate([
            'name'=>'required|max:150',
            'school_class_id'=>'required|exists:school_classes,id',
            'gender'=>'nullable|in:Male,Female',
            'date_of_birth'=>'nullable|date',
            'is_active'=>'nullable',
            'passport_photo'=>'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);
        $allowed=SchoolClass::where('id',$student->school_class_id)->where('class_teacher_id',$staff->id)->where('is_active',true)->exists();
        abort_unless($allowed,403);
        $target=SchoolClass::findOrFail($data['school_class_id']);
        abort_unless($target->class_teacher_id==$staff->id && $target->is_active,403);
        if($request->hasFile('passport_photo')){
            $directory=public_path('uploads');
            if(!is_dir($directory)) mkdir($directory,0755,true);
            $filename='student-'.time().'-'.Str::slug($data['name']).'.'.$request->file('passport_photo')->getClientOriginalExtension();
            $request->file('passport_photo')->move($directory,$filename);
            $data['passport_photo']= '/uploads/'.$filename;
        }else{
            unset($data['passport_photo']);
        }
        $student->update($data+['is_active'=>$request->boolean('is_active',true)]);
        return back()->with('success','Student details updated.');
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
    private function participatingSubjects(?Student $student, ?Term $term=null)
    {
        if($student && $term){
            $department=$student->department ?: null;
            $classId=$student->school_class_id;
            $subjectIds=DB::table('class_term_subject')
                ->where('term_id',$term->id)
                ->where('school_class_id',$classId)
                ->when($department,fn($query)=>$query->where(fn($q)=>$q->whereNull('department')->orWhere('department',$department)),fn($query)=>$query->whereNull('department'))
                ->pluck('subject_id');
            if($subjectIds->isNotEmpty()){
                return Subject::whereIn('id',$subjectIds)->where('is_active',true)->orderBy('name')->get();
            }
        }
        if($student){
            $subjects=$student->subjects()->where('subjects.is_active',true)->orderBy('subjects.name')->get();
            if($subjects->isNotEmpty()) return $subjects;
        }
        $schoolClass=$student?->schoolClass;
        if($schoolClass){
            $subjectIds=DB::table('class_subject')->where('school_class_id',$schoolClass->id)->pluck('subject_id');
            if($subjectIds->isNotEmpty()) return Subject::whereIn('id',$subjectIds)->where('is_active',true)->orderBy('name')->get();
        }
        return collect();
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

<?php

namespace Database\Seeders;

use App\Models\ParentAccount;
use App\Models\ReportCard;
use App\Models\SchoolClass;
use App\Models\StaffUser;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectMark;
use App\Models\Term;
use App\Support\ReportCardCalculator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\CbtExam;
use App\Models\ObjectiveQuestion;

class DemoReportCardSeeder extends Seeder
{
    public function run(): void
    {
        $schoolClass=SchoolClass::updateOrCreate(
            ['name'=>'JSS 1','wing'=>'A','stage'=>'Junior Secondary'],
            ['department'=>'Junior','is_active'=>true]
        );

        $subjects=[
            'Mathematics'=>['20','test'],
            'English Language'=>['20','test'],
            'Basic Science'=>['20','test'],
            'Basic Technology'=>['20','test'],
            'Social Studies'=>['20','test'],
            'Civic Education'=>['20','test'],
        ];
        $subjectModels=[];
        foreach(array_keys($subjects) as $name){
            $subject=Subject::updateOrCreate(['name'=>$name,'stage'=>'Junior Secondary'],['is_active'=>true]);
            $subjectModels[]=$subject;
            DB::table('class_subject')->updateOrInsert(
                ['school_class_id'=>$schoolClass->id,'subject_id'=>$subject->id],
                ['created_at'=>now(),'updated_at'=>now()]
            );
        }

        $student=Student::updateOrCreate(
            ['student_id'=>'EHC-DEMO-001'],
            [
                'name'=>'Adaeze Okafor',
                'password'=>Hash::make('Student1!'),
                'parent_code'=>'P-DEMO-001',
                'school_class_id'=>$schoolClass->id,
                'gender'=>'Female',
                'date_of_birth'=>'2014-06-18',
                'must_change_password'=>false,
                'is_active'=>true,
            ]
        );
        foreach($subjectModels as $subject){
            DB::table('student_subject')->updateOrInsert(
                ['student_id'=>$student->id,'subject_id'=>$subject->id],
                ['created_at'=>now(),'updated_at'=>now()]
            );
        }
        Student::where('student_id','EHC-DEMO-002')->delete();

        $classTeacher=StaffUser::updateOrCreate(
            ['username'=>'demo.class.teacher'],
            [
                'name'=>'Mrs. Chiamaka Eze','password'=>Hash::make('ChangeMe!2026'),
                'role'=>'class_teacher','title'=>'Class Teacher','is_active'=>true,'must_change_password'=>false,
            ]
        );
        $schoolClass->update(['class_teacher_id'=>$classTeacher->id]);
        foreach($subjectModels as $index=>$subject){
            $username='demo.subject.'.strtolower(str_replace([' ','-'],'-',preg_replace('/[^a-zA-Z0-9 -]/','',$subject->name)));
            $subjectTeacher=StaffUser::updateOrCreate(
                ['username'=>$username],
                [
                    'name'=>'Demo '.$subject->name.' Teacher',
                    'password'=>Hash::make('ChangeMe!2026'),
                    'role'=>'subject_teacher',
                    'title'=>'Subject Teacher',
                    'is_active'=>true,
                    'must_change_password'=>false,
                ]
            );
            DB::table('staff_subject_assignment')->updateOrInsert(
                ['staff_user_id'=>$subjectTeacher->id,'school_class_id'=>$schoolClass->id,'subject_id'=>$subject->id],
                ['created_at'=>now(),'updated_at'=>now()]
            );
        }
        StaffUser::updateOrCreate(
            ['username'=>'demo.principal'],
            [
                'name'=>'Mrs. Grace Adeyemi','password'=>Hash::make('ChangeMe!2026'),
                'role'=>'principal','title'=>'Principal','is_active'=>true,'must_change_password'=>false,
            ]
        );

        $term=Term::updateOrCreate(
            ['session'=>'2026/2027','term'=>'First Term'],
            [
                'starts_on'=>'2026-09-14','ends_on'=>'2026-12-18','next_term_begins'=>'2027-01-11',
                'times_school_opened'=>60,'is_current'=>true,'is_locked'=>false,
            ]
        );
        $testExam=CbtExam::updateOrCreate(
            ['title'=>'Adaeze JSS 1 Mid-term CBT','kind'=>'test','school_class_id'=>$schoolClass->id,'subject_id'=>$subjectModels[0]->id,'term_id'=>$term->id],
            ['objective_count'=>1,'duration_minutes'=>20,'objective_max'=>20,'starts_at'=>now()->subDay(),'ends_at'=>now()->addMonth(),'is_published'=>true]
        );
        ObjectiveQuestion::updateOrCreate(
            ['cbt_exam_id'=>$testExam->id,'question'=>'What is 12 plus 8?'],
            ['option_a'=>'18','option_b'=>'20','option_c'=>'22','option_d'=>'24','correct_option'=>'B','mark'=>1,'is_active'=>true]
        );
        $terminalExam=CbtExam::updateOrCreate(
            ['title'=>'Adaeze JSS 1 Terminal CBT','kind'=>'exam','school_class_id'=>$schoolClass->id,'subject_id'=>$subjectModels[0]->id,'term_id'=>$term->id],
            ['objective_count'=>1,'duration_minutes'=>30,'objective_max'=>30,'starts_at'=>now()->subDay(),'ends_at'=>now()->addMonth(),'is_published'=>true]
        );
        ObjectiveQuestion::updateOrCreate(
            ['cbt_exam_id'=>$terminalExam->id,'question'=>'What is 15 multiplied by 2?'],
            ['option_a'=>'25','option_b'=>'30','option_c'=>'35','option_d'=>'40','correct_option'=>'B','mark'=>1,'is_active'=>true]
        );
        foreach($subjectModels as $subject){
            DB::table('class_term_subject')->updateOrInsert(
                ['school_class_id'=>$schoolClass->id,'term_id'=>$term->id,'subject_id'=>$subject->id,'department'=>null],
                ['created_at'=>now(),'updated_at'=>now()]
            );
        }

        $values=[
            'Mathematics'=>[18,14,5,26,24],
            'English Language'=>[17,13,4,24,23],
            'Basic Science'=>[16,12,4,22,21],
            'Basic Technology'=>[15,11,4,20,20],
            'Social Studies'=>[17,14,5,23,22],
            'Civic Education'=>[16,13,4,21,20],
        ];
        foreach($subjectModels as $subject){
                [$ca1,$ca2,$note,$theory,$cbt]=$values[$subject->name];
                $total=$ca1+$ca2+$note+$theory+$cbt;
                $grade=(new ReportCardCalculator())->subjectGrade($total,'Junior');
                $subjectTeacherId=StaffUser::where('name','Demo '.$subject->name.' Teacher')->value('id');
                SubjectMark::updateOrCreate(
                    ['student_id'=>$student->id,'subject_id'=>$subject->id,'term_id'=>$term->id],
                    [
                        'ca1'=>$ca1,'ca2'=>$ca2,'note'=>$note,'theory'=>$theory,'cbt_objective'=>$cbt,
                        'exam'=>$theory+$cbt,'total'=>$total,'grade'=>$grade['grade'],'remark'=>$grade['remark'],
                        'audit'=>[['source'=>'demo_subject_teacher','staff_id'=>$subjectTeacherId,'at'=>now()->toIso8601String(),'subject'=>$subject->name]],
                    ]
                );
        }
        (new ReportCardCalculator())->recalculateLevelPositions($schoolClass,$term);

        foreach([$student] as $demoStudent){
            foreach(['mid-term','junior'] as $kind){
                $summary=(new ReportCardCalculator())->studentSummary($demoStudent,$term,$kind);
                $isCompleteStudent=$demoStudent->id===$student->id;
                ReportCard::updateOrCreate(
                    ['student_id'=>$demoStudent->id,'term_id'=>$term->id,'kind'=>$kind],
                    [
                        'status'=>$isCompleteStudent?'released':'draft',
                        'released_at'=>$isCompleteStudent?now():null,
                        'reprinted_at'=>null,
                        'review_status'=>$isCompleteStudent?'principal_reviewed':'draft',
                        'principal_reviewed_at'=>$isCompleteStudent?now():null,
                        'reviewed_by'=>$isCompleteStudent?'Mrs. Grace Adeyemi (Principal)':null,
                        'class_teacher_saved_at'=>$isCompleteStudent?now():null,
                        'class_teacher_saved_by'=>$isCompleteStudent?'Mrs. Chiamaka Eze':null,
                        'released_by'=>$isCompleteStudent?'CBT Administrator':null,
                        'attendance'=>[
                            'times_present'=>$demoStudent->id===$student->id?57:54,
                            'times_school_opened'=>60,
                        ],
                        'ratings'=>['punctuality'=>5,'neatness'=>5,'politeness'=>5,'class_participation'=>5],
                        'promoted_to'=>'JSS 2',
                        'teacher_observation'=>$demoStudent->name.' participates actively and should continue to maintain good conduct.',
                        'form_master_comment'=>$summary['percentage']>=75
                            ? $demoStudent->name.' has demonstrated excellent academic performance and consistent effort. This outstanding standard should be sustained.'
                            : $demoStudent->name.' has made steady progress and should continue to practise regularly.',
                        'principal_comment'=>'A commendable result. Keep working diligently and aim even higher next term.',
                        'verification_code'=>'EHC-DEMO-'.$kind.'-'.$demoStudent->student_id,
                    ]
                );
            }
        }

        $parent=ParentAccount::updateOrCreate(
            ['phone'=>'08000000001'],
            [
                'name'=>'Mrs. Adaeze Okafor',
                'email'=>'demo.parent@example.com',
                'password'=>Hash::make('Parent1!'),
                'is_active'=>true,
            ]
        );
        DB::table('parent_student')->updateOrInsert(
            ['parent_account_id'=>$parent->id,'student_id'=>$student->id],
            ['created_at'=>now(),'updated_at'=>now()]
        );
    }
}

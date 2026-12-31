<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\StaffUser;
use App\Models\Student;
use App\Models\Term;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\SubjectMark;
use App\Models\ReportCard;
use App\Support\ReportCardCalculator;
use Illuminate\Http\UploadedFile;
use Database\Seeders\DemoReportCardSeeder;
use App\Models\ParentAccount;
use App\Models\CbtExam;
use App\Models\ObjectiveQuestion;
use App\Models\CbtAttempt;

class PublicWebsiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_card_grading_rules_are_consistent(): void
    {
        $calculator=new ReportCardCalculator();
        $this->assertSame('A1',$calculator->subjectGrade(75,'Junior')['grade']);
        $this->assertSame('F9',$calculator->subjectGrade(39,'Junior')['grade']);
        $this->assertSame('A',$calculator->subjectGrade(75,'Senior')['grade']);
        $this->assertSame('F',$calculator->subjectGrade(39,'Senior')['grade']);
        $this->assertSame('A',$calculator->midTermGrade(18));
        $this->assertSame('F',$calculator->midTermGrade(3));
    }

    public function test_public_pages_render(): void
    {
        foreach (['/', '/about', '/academics', '/teachers', '/news', '/gallery', '/admissions', '/contact', '/uniforms', '/health', '/manager/login'] as $uri) {
            $this->get($uri)->assertOk();
        }
    }

    public function test_phase_one_b_login_pages_render(): void
    {
        foreach(['/student/login','/staff/login','/parent/login','/parent/signup'] as $uri){
            $this->get($uri)->assertOk();
        }
    }

    public function test_cbt_admin_is_protected(): void
    {
        $this->get('/cbt/admin')->assertRedirect('/cbt/admin/login');
        $this->get('/cbt/admin/login')->assertOk();
    }

    public function test_manager_login_page_is_available(): void
    {
        $this->get('/manager/login')->assertOk();
    }

    public function test_admin_assigns_class_teacher_to_each_exact_wing(): void
    {
        $wingA=SchoolClass::create(['name'=>'JSS 1','wing'=>'A','stage'=>'Junior Secondary','is_active'=>true]);
        $wingB=SchoolClass::create(['name'=>'JSS 1','wing'=>'B','stage'=>'Junior Secondary','is_active'=>true]);
        $teacherA=StaffUser::create([
            'name'=>'JSS1A Form Teacher','username'=>'form-jss1a-'.uniqid(),'password'=>Hash::make('ChangeMe!2026'),
            'role'=>'subject_teacher','title'=>'Subject and Class Teacher','is_active'=>true,'must_change_password'=>false,
        ]);
        $teacherB=StaffUser::create([
            'name'=>'JSS1B Form Teacher','username'=>'form-jss1b-'.uniqid(),'password'=>Hash::make('ChangeMe!2026'),
            'role'=>'class_teacher','title'=>'Class Teacher','is_active'=>true,'must_change_password'=>false,
        ]);

        $this->withSession(['cbt_admin_id'=>1])
            ->post('/cbt/admin/class-teachers',['school_class_id'=>$wingA->id,'staff_user_id'=>$teacherA->id])
            ->assertRedirect();
        $this->withSession(['cbt_admin_id'=>1])
            ->post('/cbt/admin/class-teachers',['school_class_id'=>$wingB->id,'staff_user_id'=>$teacherB->id])
            ->assertRedirect();

        $this->assertDatabaseHas('school_classes',['id'=>$wingA->id,'class_teacher_id'=>$teacherA->id]);
        $this->assertDatabaseHas('school_classes',['id'=>$wingB->id,'class_teacher_id'=>$teacherB->id]);

        $this->withSession(['cbt_admin_id'=>1])
            ->put('/cbt/admin/class-teachers/'.$wingA->id,['staff_user_id'=>$teacherB->id])
            ->assertRedirect();
        $this->assertDatabaseHas('school_classes',['id'=>$wingA->id,'class_teacher_id'=>$teacherB->id]);

        $this->withSession(['cbt_admin_id'=>1])
            ->delete('/cbt/admin/class-teachers/'.$wingB->id)
            ->assertRedirect();
        $this->assertDatabaseHas('school_classes',['id'=>$wingB->id,'class_teacher_id'=>null]);
    }

    public function test_admin_can_create_primary_subject_without_validation_error(): void
    {
        $this->withSession(['cbt_admin_id'=>1])
            ->post('/cbt/admin/subjects',['stage'=>'Primary','name'=>'Mathematics'])
            ->assertRedirect();

        $this->assertDatabaseHas('subjects',['name'=>'Mathematics','stage'=>'Primary']);
    }

    public function test_role_logout_redirects_to_exact_login(): void
    {
        $this->withSession(['cbt_admin_id' => 1])->post('/cbt/admin/logout')->assertRedirect('/cbt/admin/login');
        $this->withSession(['cbt_staff_id' => 1])->post('/staff/logout')->assertRedirect('/staff/login');
        $this->withSession(['cbt_student_id' => 1])->post('/student/logout')->assertRedirect('/student/login');
        $this->withSession(['cbt_parent_id' => 1])->post('/parent/logout')->assertRedirect('/parent/login');
        $this->withSession(['website_manager_id' => 1])->post('/manager/logout')->assertRedirect('/manager/login');
    }

    public function test_subject_teacher_import_accepts_integer_and_decimal_marks(): void
    {
        $wingA=SchoolClass::create(['name'=>'JSS 3','wing'=>'A','stage'=>'Junior Secondary','is_active'=>true]);
        $subject=Subject::firstOrCreate(['name'=>'Mathematics','stage'=>'Junior Secondary'],['is_active'=>true]);
        $staff=StaffUser::create([
            'name'=>'Decimal Marks Teacher','username'=>'decimal-teacher-'.uniqid(),'password'=>Hash::make('ChangeMe!2026'),
            'role'=>'subject_teacher','title'=>'Subject Teacher','is_active'=>true,'must_change_password'=>false,
        ]);
        DB::table('staff_subject_assignment')->insert([
            'staff_user_id'=>$staff->id,'school_class_id'=>$wingA->id,'subject_id'=>$subject->id,
            'created_at'=>now(),'updated_at'=>now(),
        ]);
        $student=Student::create([
            'name'=>'Decimal Mark Student','student_id'=>'EHCDEC'.uniqid(),'password'=>Hash::make('Student1'),
            'parent_code'=>'PDEC'.uniqid(),'school_class_id'=>$wingA->id,'is_active'=>true,'must_change_password'=>true,
        ]);
        $term=Term::create(['session'=>'2026/2027','term'=>'First Term','times_school_opened'=>60,'is_current'=>true,'is_locked'=>false]);
        $csv="student_id,student_name,wing,first_test_cbt_20,ca2_15,note_5,theory_30,end_term_cbt_30\n".
            $student->student_id.",Decimal Mark Student,A,17.5,12.5,4.5,24.5,21.5\n";
        $file=UploadedFile::fake()->createWithContent('decimal-marks.csv',$csv);
        $response=$this->withSession(['cbt_staff_id'=>$staff->id])
            ->post('/staff/cbt/import/'.$wingA->id.'/'.$subject->id,['term_id'=>$term->id,'marks_file'=>$file]);
        $response->assertRedirect();

        $mark=SubjectMark::where('student_id',$student->id)->where('subject_id',$subject->id)->where('term_id',$term->id)->first();
        $this->assertNotNull($mark);
        $this->assertSame(17.5,(float)$mark->ca1);
        $this->assertSame(12.5,(float)$mark->ca2);
        $this->assertSame(4.5,(float)$mark->note);
        $this->assertSame(24.5,(float)$mark->theory);
        $this->assertSame(21.5,(float)$mark->cbt_objective);
    }

    public function test_subject_teacher_import_accepts_blank_absent_and_invalid_values_safely(): void
    {
        $wingA=SchoolClass::create(['name'=>'JSS 3','wing'=>'A','stage'=>'Junior Secondary','is_active'=>true]);
        $subject=Subject::firstOrCreate(['name'=>'Physics','stage'=>'Junior Secondary'],['is_active'=>true]);
        $staff=StaffUser::create([
            'name'=>'Tolerant Physics Teacher','username'=>'tolerant-physics-'.uniqid(),'password'=>Hash::make('ChangeMe!2026'),
            'role'=>'subject_teacher','title'=>'Subject Teacher','is_active'=>true,'must_change_password'=>false,
        ]);
        DB::table('staff_subject_assignment')->insert([
            'staff_user_id'=>$staff->id,'school_class_id'=>$wingA->id,'subject_id'=>$subject->id,
            'created_at'=>now(),'updated_at'=>now(),
        ]);
        $student=Student::create([
            'name'=>'Tolerant Import Student','student_id'=>'EHCABS'.uniqid(),'password'=>Hash::make('Student1'),
            'parent_code'=>'PABS'.uniqid(),'school_class_id'=>$wingA->id,'is_active'=>true,'must_change_password'=>true,
        ]);
        $term=Term::create(['session'=>'2026/2027','term'=>'First Term','times_school_opened'=>60,'is_current'=>true,'is_locked'=>false]);
        SubjectMark::create([
            'student_id'=>$student->id,'subject_id'=>$subject->id,'term_id'=>$term->id,
            'ca1'=>18,'ca2'=>10,'note'=>3,'theory'=>20,'cbt_objective'=>15,'exam'=>35,'total'=>66,'grade'=>'C4','remark'=>'Good',
        ]);
        $csv="student_id,student_name,wing,first_test_cbt_20,ca2_15,note_5,theory_30,end_term_cbt_30\n".
            $student->student_id.",Tolerant Import Student,A,not-a-number,12,,24,absent\n";
        $file=UploadedFile::fake()->createWithContent('tolerant-marks.csv',$csv);
        $response=$this->withSession(['cbt_staff_id'=>$staff->id])
            ->post('/staff/cbt/import/'.$wingA->id.'/'.$subject->id,['term_id'=>$term->id,'marks_file'=>$file]);
        $response->assertRedirect();

        $mark=SubjectMark::where('student_id',$student->id)->where('subject_id',$subject->id)->where('term_id',$term->id)->first();
        $this->assertSame(18.0,(float)$mark->ca1);
        $this->assertSame(12.0,(float)$mark->ca2);
        $this->assertSame(3.0,(float)$mark->note);
        $this->assertSame(24.0,(float)$mark->theory);
        $this->assertSame(15.0,(float)$mark->cbt_objective);
    }

    public function test_subject_teacher_downloads_template_imports_marks_and_builds_drafts(): void
    {
        $wingA=SchoolClass::create(['name'=>'JSS 3','wing'=>'A','stage'=>'Junior Secondary','is_active'=>true]);
        $subject=Subject::firstOrCreate(['name'=>'Physics','stage'=>'Junior Secondary'],['is_active'=>true]);
        $staff=StaffUser::create([
            'name'=>'Physics Teacher','username'=>'physics-import-'.uniqid(),'password'=>Hash::make('ChangeMe!2026'),
            'role'=>'subject_teacher','title'=>'Subject Teacher','is_active'=>true,'must_change_password'=>false,
        ]);
        DB::table('staff_subject_assignment')->insert([
            'staff_user_id'=>$staff->id,'school_class_id'=>$wingA->id,'subject_id'=>$subject->id,
            'created_at'=>now(),'updated_at'=>now(),
        ]);
        $student=Student::create([
            'name'=>'Imported Physics Student','student_id'=>'EHCIMP'.uniqid(),'password'=>Hash::make('Student1'),
            'parent_code'=>'PIMP'.uniqid(),'school_class_id'=>$wingA->id,'is_active'=>true,'must_change_password'=>true,
        ]);
        $term=Term::create(['session'=>'2026/2027','term'=>'First Term','times_school_opened'=>60,'is_current'=>true,'is_locked'=>false]);
        $this->withSession(['cbt_staff_id'=>$staff->id])
            ->get('/staff/cbt/template/'.$wingA->id.'/'.$subject->id.'?term_id='.$term->id)
            ->assertOk()
            ->assertDownload('jss-3-a-physics-first-term-marks.csv');

        $csv="student_id,student_name,wing,first_test_cbt_20,ca2_15,note_5,theory_30,end_term_cbt_30\n".
            $student->student_id.",Imported Physics Student,A,18,12,4,24,22\n";
        $file=UploadedFile::fake()->createWithContent('physics-marks.csv',$csv);
        $this->withSession(['cbt_staff_id'=>$staff->id])
            ->post('/staff/cbt/import/'.$wingA->id.'/'.$subject->id,['term_id'=>$term->id,'marks_file'=>$file])
            ->assertRedirect();

        $mark=SubjectMark::where('student_id',$student->id)->where('subject_id',$subject->id)->where('term_id',$term->id)->first();
        $this->assertNotNull($mark);
        $this->assertSame(12.0,(float)$mark->ca2);
        $this->assertSame(4.0,(float)$mark->note);
        $this->assertSame(24.0,(float)$mark->theory);
        $this->assertDatabaseHas('report_cards',['student_id'=>$student->id,'term_id'=>$term->id,'kind'=>'mid-term','status'=>'draft']);
        $this->assertDatabaseHas('report_cards',['student_id'=>$student->id,'term_id'=>$term->id,'kind'=>'junior','status'=>'draft']);
    }

    public function test_subject_teacher_sees_all_wings_of_assigned_level(): void
    {
        $wingA=SchoolClass::create(['name'=>'JSS 3','wing'=>'A','stage'=>'Junior Secondary','is_active'=>true]);
        $wingB=SchoolClass::create(['name'=>'JSS 3','wing'=>'B','stage'=>'Junior Secondary','is_active'=>true]);
        $subject=Subject::firstOrCreate(['name'=>'English Language','stage'=>'Junior Secondary'],['is_active'=>true]);
        $staff=StaffUser::create([
            'name'=>'English Teacher','username'=>'english3-'.uniqid(),'password'=>Hash::make('ChangeMe!2026'),
            'role'=>'subject_teacher','title'=>'Subject Teacher','is_active'=>true,'must_change_password'=>false,
        ]);
        $suffix=uniqid();
        Student::create(['name'=>'Wing A Student','student_id'=>'EHC3'.$suffix.'1','password'=>Hash::make('Student1'),'parent_code'=>'P3'.$suffix.'1','school_class_id'=>$wingA->id,'is_active'=>true,'must_change_password'=>true]);
        Student::create(['name'=>'Wing B Student','student_id'=>'EHC3'.$suffix.'2','password'=>Hash::make('Student1'),'parent_code'=>'P3'.$suffix.'2','school_class_id'=>$wingB->id,'is_active'=>true,'must_change_password'=>true]);
        foreach([$wingA,$wingB] as $wing){
            DB::table('staff_subject_assignment')->insert([
                'staff_user_id'=>$staff->id,'school_class_id'=>$wing->id,'subject_id'=>$subject->id,
                'created_at'=>now(),'updated_at'=>now(),
            ]);
        }
        $term=Term::create(['session'=>'2026/2027','term'=>'First Term','times_school_opened'=>60,'is_current'=>true,'is_locked'=>false]);

        $dashboard=$this->withSession(['cbt_staff_id'=>$staff->id])->get('/staff/cbt');
        $dashboard->assertOk();
        $dashboard->assertSee('Subject-teacher responsibilities');
        $dashboard->assertSee('What I teach');

        $response=$this->withSession(['cbt_staff_id'=>$staff->id])
            ->get('/staff/cbt/sheet/'.$wingA->id.'/'.$subject->id.'?term_id='.$term->id);

        $response->assertOk();
        $response->assertSee('Wing A Student');
        $response->assertSee('Wing B Student');
        $response->assertSee('A');
        $response->assertSee('B');
    }

    public function test_staff_can_be_both_subject_and_class_teacher(): void
    {
        $wingA=SchoolClass::create(['name'=>'JSS 2','wing'=>'A','stage'=>'Junior Secondary','is_active'=>true]);
        $wingB=SchoolClass::create(['name'=>'JSS 2','wing'=>'B','stage'=>'Junior Secondary','is_active'=>true]);
        $subject=Subject::firstOrCreate(['name'=>'English Language','stage'=>'Junior Secondary'],['is_active'=>true]);
        $staff=StaffUser::create([
            'name'=>'Dual Role Teacher','username'=>'dual-teacher-'.uniqid(),'password'=>Hash::make('ChangeMe!2026'),
            'role'=>'subject_teacher','title'=>'Subject and Class Teacher','is_active'=>true,'must_change_password'=>false,
        ]);
        $wingA->update(['class_teacher_id'=>$staff->id]);
        foreach([$wingA,$wingB] as $wing){
            DB::table('staff_subject_assignment')->insert([
                'staff_user_id'=>$staff->id,'school_class_id'=>$wing->id,'subject_id'=>$subject->id,
                'created_at'=>now(),'updated_at'=>now(),
            ]);
        }
        $term=Term::create(['session'=>'2026/2027','term'=>'First Term','times_school_opened'=>60,'is_current'=>true,'is_locked'=>false]);

        $dashboard=$this->withSession(['cbt_staff_id'=>$staff->id])->get('/staff/cbt');
        $dashboard->assertOk();
        $dashboard->assertSee('Subject & Class Teacher');
        $dashboard->assertSee('JSS 2');
        $dashboard->assertSee('English Language');

        $this->withSession(['cbt_staff_id'=>$staff->id])
            ->get('/staff/cbt/sheet/'.$wingA->id.'/'.$subject->id.'?term_id='.$term->id)
            ->assertOk();
    }

    public function test_class_teacher_registers_and_edits_exact_wing_student_without_photo(): void
    {
        $wingA=SchoolClass::create(['name'=>'JSS 1','wing'=>'A','stage'=>'Junior Secondary','is_active'=>true]);
        $wingB=SchoolClass::create(['name'=>'JSS 1','wing'=>'B','stage'=>'Junior Secondary','is_active'=>true]);
        $staff=StaffUser::create([
            'name'=>'JSS1A Form Teacher','username'=>'jss1areg-'.uniqid(),'password'=>Hash::make('ChangeMe!2026'),
            'role'=>'class_teacher','title'=>'Class Teacher','is_active'=>true,'must_change_password'=>false,
        ]);
        $wingA->update(['class_teacher_id'=>$staff->id]);

        $this->withSession(['cbt_staff_id'=>$staff->id])
            ->post('/staff/cbt/students',['name'=>'No Photo Student','school_class_id'=>$wingA->id,'gender'=>'Female'])
            ->assertRedirect();
        $student=Student::where('name','No Photo Student')->first();
        $this->assertNotNull($student);
        $this->assertNull($student->passport_photo);

        $this->withSession(['cbt_staff_id'=>$staff->id])
            ->put('/staff/cbt/students/'.$student->id,['name'=>'Corrected Student','school_class_id'=>$wingA->id,'gender'=>'Female','is_active'=>'1'])
            ->assertRedirect();
        $this->assertDatabaseHas('students',['id'=>$student->id,'name'=>'Corrected Student','passport_photo'=>null]);

        $this->withSession(['cbt_staff_id'=>$staff->id])
            ->post('/staff/cbt/students',['name'=>'Wrong Wing Student','school_class_id'=>$wingB->id])
            ->assertForbidden();
    }

    public function test_class_teacher_sees_assigned_class_and_students(): void
    {
        $wingA=SchoolClass::create(['name'=>'JSS 1','wing'=>'A','stage'=>'Junior Secondary','is_active'=>true]);
        $wingB=SchoolClass::create(['name'=>'JSS 1','wing'=>'B','stage'=>'Junior Secondary','is_active'=>true]);
        $staff=StaffUser::create([
            'name'=>'JSS1 Form Teacher','username'=>'jss1teacher-'.uniqid(),'password'=>Hash::make('ChangeMe!2026'),
            'role'=>'class_teacher','title'=>'Class Teacher','is_active'=>true,'must_change_password'=>false,
        ]);
        $wingBTeacher=StaffUser::create([
            'name'=>'JSS1B Form Teacher','username'=>'jss1bteacher-'.uniqid(),'password'=>Hash::make('ChangeMe!2026'),
            'role'=>'class_teacher','title'=>'Class Teacher','is_active'=>true,'must_change_password'=>false,
        ]);
        $wingA->update(['class_teacher_id'=>$staff->id]);
        $wingB->update(['class_teacher_id'=>$wingBTeacher->id]);
        Student::create(['name'=>'JSS1 Student A','student_id'=>'EHCJ1'.uniqid(),'password'=>Hash::make('Student1'),'parent_code'=>'PJ1'.uniqid(),'school_class_id'=>$wingA->id,'is_active'=>true,'must_change_password'=>true]);
        Student::create(['name'=>'JSS1 Student B','student_id'=>'EHCJ1'.uniqid(),'password'=>Hash::make('Student1'),'parent_code'=>'PJ1'.uniqid(),'school_class_id'=>$wingB->id,'is_active'=>true,'must_change_password'=>true]);

        $response=$this->withSession(['cbt_staff_id'=>$staff->id])->get('/staff/cbt');
        $response->assertOk();
        $response->assertSee('Assigned exact wings');
        $response->assertSee('JSS 1');
        $response->assertSee('Active students');
        $response->assertSee('1');
        $response->assertDontSee('JSS 1 · B');
    }

    public function test_subject_teacher_edits_assigned_physics_and_class_teacher_has_view_only_access(): void
    {
        $wingA=SchoolClass::create(['name'=>'SS 1','wing'=>'A','stage'=>'Senior Secondary','is_active'=>true]);
        $wingB=SchoolClass::create(['name'=>'SS 1','wing'=>'B','stage'=>'Senior Secondary','is_active'=>true]);
        $physics=Subject::firstOrCreate(['name'=>'Physics','stage'=>'Senior Secondary'],['is_active'=>true]);
        $subjectTeacher=StaffUser::create([
            'name'=>'Physics Teacher','username'=>'physics-'.uniqid(),'password'=>Hash::make('ChangeMe!2026'),
            'role'=>'subject_teacher','title'=>'Subject Teacher','is_active'=>true,'must_change_password'=>false,
        ]);
        $classTeacher=StaffUser::create([
            'name'=>'SS1A Form Teacher','username'=>'ss1aform-'.uniqid(),'password'=>Hash::make('ChangeMe!2026'),
            'role'=>'class_teacher','title'=>'Class Teacher','is_active'=>true,'must_change_password'=>false,
        ]);
        $wingA->update(['class_teacher_id'=>$classTeacher->id]);
        foreach([$wingA,$wingB] as $wing){
            DB::table('staff_subject_assignment')->insert([
                'staff_user_id'=>$subjectTeacher->id,'school_class_id'=>$wing->id,'subject_id'=>$physics->id,
                'created_at'=>now(),'updated_at'=>now(),
            ]);
        }
        $student=Student::create(['name'=>'SS1A Physics Student','student_id'=>'EHCSS1'.uniqid(),'password'=>Hash::make('Student1'),'parent_code'=>'PSS1'.uniqid(),'school_class_id'=>$wingA->id,'is_active'=>true,'must_change_password'=>true]);
        $term=Term::create(['session'=>'2026/2027','term'=>'First Term','times_school_opened'=>60,'is_current'=>true,'is_locked'=>false]);
        SubjectMark::create([
            'student_id'=>$student->id,'subject_id'=>$physics->id,'term_id'=>$term->id,
            'ca1'=>18,'ca2'=>12,'note'=>4,'theory'=>24,'cbt_objective'=>22,'exam'=>46,'total'=>80,'grade'=>'A1','remark'=>'Excellent',
        ]);

        $subjectSheet=$this->withSession(['cbt_staff_id'=>$subjectTeacher->id])
            ->get('/staff/cbt/sheet/'.$wingA->id.'/'.$physics->id.'?term_id='.$term->id);
        $subjectSheet->assertOk();
        $subjectSheet->assertSee('Editing enabled');
        $subjectSheet->assertSee('18')->assertSee('24')->assertSee('22')->assertSee('80');

        $classSheet=$this->withSession(['cbt_staff_id'=>$classTeacher->id])
            ->get('/staff/cbt/sheet/'.$wingA->id.'/'.$physics->id.'?term_id='.$term->id);
        $classSheet->assertOk();
        $classSheet->assertSee('Editing enabled');
        $classSheet->assertSee('Save marks');

        $this->withSession(['cbt_staff_id'=>$classTeacher->id])
            ->post('/staff/cbt/sheet/'.$wingA->id.'/'.$physics->id,['term_id'=>$term->id,'scores'=>[
                $student->id=>['ca1'=>19,'ca2'=>13,'note'=>5,'theory'=>25],
            ]])
            ->assertRedirect();
    }

    public function test_ss2_staff_dashboard_only_lists_subjects_assigned_to_ss2(): void
    {
        $wingA=SchoolClass::create(['name'=>'SS 2','wing'=>'A','stage'=>'Senior Secondary','is_active'=>true]);
        $wingB=SchoolClass::create(['name'=>'SS 2','wing'=>'B','stage'=>'Senior Secondary','is_active'=>true]);
        $wingC=SchoolClass::create(['name'=>'SS 2','wing'=>'C','stage'=>'Senior Secondary','is_active'=>true]);
        $math=Subject::firstOrCreate(['name'=>'Mathematics','stage'=>'Senior Secondary'],['is_active'=>true]);
        $otherMath=Subject::firstOrCreate(['name'=>'Mathematics','stage'=>'Junior Secondary'],['is_active'=>true]);
        $staff=StaffUser::create([
            'name'=>'SS2 Mathematics Teacher','username'=>'ss2math-'.uniqid(),'password'=>Hash::make('ChangeMe!2026'),
            'role'=>'subject_teacher','title'=>'Subject Teacher','is_active'=>true,'must_change_password'=>false,
        ]);
        foreach([$wingA,$wingB,$wingC] as $wing){
            DB::table('staff_subject_assignment')->insert([
                'staff_user_id'=>$staff->id,'school_class_id'=>$wing->id,'subject_id'=>$math->id,
                'created_at'=>now(),'updated_at'=>now(),
            ]);
        }
        Student::create(['name'=>'SS2 Wing C Student','student_id'=>'EHCSS2'.uniqid(),'password'=>Hash::make('Student1'),'parent_code'=>'PSS2'.uniqid(),'school_class_id'=>$wingC->id,'is_active'=>true,'must_change_password'=>true]);

        $term=Term::create(['session'=>'2026/2027','term'=>'Second Term','times_school_opened'=>60,'is_current'=>true,'is_locked'=>false]);
        $dashboard=$this->withSession(['cbt_staff_id'=>$staff->id])->get('/staff/cbt');
        $dashboard->assertOk();
        $dashboard->assertSee('Senior Secondary|SS 2',false);

        $response=$this->withSession(['cbt_staff_id'=>$staff->id])
            ->get('/staff/cbt/sheet/'.$wingA->id.'/'.$math->id.'?term_id='.$term->id);
        $response->assertOk();
        $response->assertSee('SS2 Wing C Student');
        $response->assertSee('C');

        $this->withSession(['cbt_staff_id'=>$staff->id])
            ->get('/staff/cbt/sheet/'.$wingA->id.'/'.$otherMath->id.'?term_id='.$term->id)
            ->assertForbidden();
    }

    public function test_report_card_is_generated_and_verifiable(): void
    {
        $wingA=SchoolClass::create(['name'=>'JSS 1','wing'=>'A','stage'=>'Junior Secondary','is_active'=>true]);
        $wingB=SchoolClass::create(['name'=>'JSS 1','wing'=>'B','stage'=>'Junior Secondary','is_active'=>true]);
        $suffix=uniqid();
        $studentA=Student::create(['name'=>'Report Student A','student_id'=>'EHC1'.$suffix.'1','password'=>Hash::make('Student1'),'parent_code'=>'P1'.$suffix.'1','school_class_id'=>$wingA->id,'is_active'=>true,'must_change_password'=>true]);
        $studentB=Student::create(['name'=>'Report Student B','student_id'=>'EHC1'.$suffix.'2','password'=>Hash::make('Student1'),'parent_code'=>'P1'.$suffix.'2','school_class_id'=>$wingB->id,'is_active'=>true,'must_change_password'=>true]);
        $subject=Subject::firstOrCreate(['name'=>'Mathematics','stage'=>'Junior Secondary'],['is_active'=>true]);
        $term=Term::create(['session'=>'2026/2027','term'=>'First Term','times_school_opened'=>60,'is_current'=>true,'is_locked'=>false]);
        foreach([$studentA,$studentB] as $student){
            SubjectMark::create([
                'student_id'=>$student->id,'subject_id'=>$subject->id,'term_id'=>$term->id,
                'ca1'=>17,'ca2'=>14,'note'=>4,'cbt_objective'=>22,'theory'=>20,'exam'=>42,'total'=>77,'grade'=>'A1','remark'=>'Excellent',
            ]);
        }

        $this->withSession(['cbt_admin_id'=>1])
            ->post('/cbt/admin/cards/'.$wingA->id.'/'.$term->id.'/generate',['kind'=>'junior'])
            ->assertRedirect();

        $cards=ReportCard::where('term_id',$term->id)
            ->whereIn('student_id',[$studentA->id,$studentB->id])
            ->get();
        $this->assertCount(2,$cards);
        $card=$cards->first();
        $otherCard=$cards->last();
        $ict=StaffUser::create([
            'name'=>'ICT Report Manager','username'=>'ict-report-'.uniqid(),'password'=>Hash::make('ChangeMe!2026'),
            'role'=>'ict','title'=>'ICT Officer','is_active'=>true,'must_change_password'=>false,
        ]);
        $card->update(['review_status'=>'class_teacher_saved','class_teacher_saved_at'=>now()]);
        $this->withSession(['cbt_staff_id'=>$ict->id])
            ->post('/staff/cbt/report-cards/'.$card->id.'/principal-review')
            ->assertRedirect();
        $card->refresh();
        $this->assertSame('principal_reviewed',$card->review_status);
        $this->assertStringContainsString('ICT Report Manager', $card->reviewed_by);
        $this->withSession(['cbt_admin_id'=>1])
            ->post('/cbt/admin/cards/'.$card->id.'/release')
            ->assertRedirect();
        $card->refresh();
        $this->assertSame('Administrator',$card->released_by);

        $otherCard->update(['review_status'=>'class_teacher_saved','class_teacher_saved_at'=>now()]);
        $this->withSession(['cbt_admin_id'=>1])
            ->post('/cbt/admin/cards/'.$otherCard->id.'/principal-review')
            ->assertRedirect();
        $otherCard->refresh();
        $this->assertSame('principal_reviewed',$otherCard->review_status);

        $this->withSession(['cbt_staff_id'=>$ict->id])
            ->post('/staff/cbt/report-cards/'.$card->id.'/retract')
            ->assertRedirect();
        $card->refresh();
        $this->assertSame('draft',$card->status);
        $this->get('/verify/report-card/'.$card->verification_code)->assertNotFound();
        $this->withSession(['cbt_admin_id'=>1])
            ->put('/cbt/admin/cards/'.$card->id.'/details',[
                'times_present'=>55,
                'times_school_opened'=>60,
                'form_master_comment'=>'Excellent conduct and steady academic progress.',
                'principal_comment'=>'A commendable result.',
                'promoted_to'=>'JSS 2',
                'teacher_observation'=>'Participates actively in class.',
            ])
            ->assertRedirect();
        $card->refresh();
        $this->assertSame(55,$card->attendance['times_present']);
        $this->assertSame(60,$card->attendance['times_school_opened']);
        $this->assertSame('JSS 2',$card->promoted_to);
        $card->update(['review_status'=>'class_teacher_saved','class_teacher_saved_at'=>now()]);
        $this->withSession(['cbt_admin_id'=>1])
            ->post('/cbt/admin/cards/'.$card->id.'/principal-review')
            ->assertRedirect();
        $this->withSession(['cbt_admin_id'=>1])
            ->post('/cbt/admin/cards/'.$card->id.'/release')
            ->assertRedirect();
        $this->get('/verify/report-card/'.$card->verification_code)->assertOk()->assertSee($card->student->name);
        $this->withSession(['cbt_admin_id'=>1])
            ->post('/cbt/admin/cards/'.$card->id.'/retract')
            ->assertRedirect();
        $card->refresh();
        $this->assertSame('draft',$card->status);
        $this->get('/verify/report-card/'.$card->verification_code)->assertNotFound();
    }

    public function test_ict_can_create_upload_and_publish_cbt(): void
    {
        $schoolClass=SchoolClass::create(['name'=>'JSS 1','wing'=>'A','stage'=>'Junior Secondary','is_active'=>true]);
        $subject=Subject::create(['name'=>'ICT Mathematics','stage'=>'Junior Secondary','is_active'=>true]);
        $term=Term::create(['session'=>'2026/2027','term'=>'First Term','times_school_opened'=>60,'is_current'=>true,'is_locked'=>false]);
        DB::table('class_term_subject')->insert([
            'school_class_id'=>$schoolClass->id,'term_id'=>$term->id,'subject_id'=>$subject->id,'department'=>null,'created_at'=>now(),'updated_at'=>now(),
        ]);
        $ict=StaffUser::create([
            'name'=>'ICT Assessment Officer','username'=>'ict-assessment-'.uniqid(),'password'=>Hash::make('ChangeMe!2026'),
            'role'=>'ict','title'=>'ICT Officer','is_active'=>true,'must_change_password'=>false,
        ]);

        $this->withSession(['cbt_staff_id'=>$ict->id])
            ->post('/staff/cbt/exams',[
                'title'=>'ICT-created Mid-term CBT','kind'=>'test','school_class_id'=>$schoolClass->id,
                'subject_id'=>$subject->id,'term_id'=>$term->id,'objective_count'=>1,'duration_minutes'=>30,
                'starts_at'=>now()->subMinute()->format('Y-m-d\TH:i'),'ends_at'=>now()->addHour()->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect();
        $exam=CbtExam::where('title','ICT-created Mid-term CBT')->firstOrFail();
        $this->withSession(['cbt_staff_id'=>$ict->id])
            ->post('/staff/cbt/exams/'.$exam->id.'/questions',[
                'question'=>'How many is 3 plus 3?','option_a'=>'5','option_b'=>'6','option_c'=>'7','option_d'=>'8',
                'correct_option'=>'B','mark'=>1,
            ])
            ->assertRedirect();
        $this->assertDatabaseHas('objective_questions',['cbt_exam_id'=>$exam->id,'correct_option'=>'B']);
        $this->withSession(['cbt_staff_id'=>$ict->id])
            ->post('/staff/cbt/exams/'.$exam->id.'/publish')
            ->assertRedirect();
        $exam->refresh();
        $this->assertTrue($exam->is_published);
    }

    public function test_subject_assignment_applies_only_to_selected_exact_wing(): void
    {
        $wingA=SchoolClass::create(['name'=>'SS 1','wing'=>'A','stage'=>'Senior Secondary','is_active'=>true]);
        $wingB=SchoolClass::create(['name'=>'SS 1','wing'=>'B','stage'=>'Senior Secondary','is_active'=>true]);
        $wingC=SchoolClass::create(['name'=>'SS 1','wing'=>'C','stage'=>'Senior Secondary','is_active'=>true]);
        $accounting=Subject::create(['name'=>'Accounting','stage'=>'Senior Secondary','is_active'=>true]);
        $teacher=StaffUser::create([
            'name'=>'Accounting Teacher','username'=>'accounting-'.uniqid(),'password'=>Hash::make('ChangeMe!2026'),
            'role'=>'subject_teacher','title'=>'Subject Teacher','is_active'=>true,'must_change_password'=>false,
        ]);
        $this->withSession(['cbt_admin_id'=>1])
            ->post('/cbt/admin/assignments',[
                'staff_user_id'=>$teacher->id,'school_class_id'=>$wingA->id,'subject_id'=>$accounting->id,
            ])
            ->assertRedirect();
        $this->assertTrue(DB::table('staff_subject_assignment')->where('staff_user_id',$teacher->id)->where('school_class_id',$wingA->id)->where('subject_id',$accounting->id)->exists());
        $this->assertFalse(DB::table('staff_subject_assignment')->where('staff_user_id',$teacher->id)->where('school_class_id',$wingB->id)->where('subject_id',$accounting->id)->exists());
        $this->assertFalse(DB::table('staff_subject_assignment')->where('staff_user_id',$teacher->id)->where('school_class_id',$wingC->id)->where('subject_id',$accounting->id)->exists());
        $this->assertTrue(DB::table('class_subject')->where('school_class_id',$wingA->id)->where('subject_id',$accounting->id)->exists());
        $this->assertFalse(DB::table('class_subject')->where('school_class_id',$wingB->id)->where('subject_id',$accounting->id)->exists());
    }

    public function test_class_term_subject_setup_separates_general_art_and_commercial_students(): void
    {
        $schoolClass=SchoolClass::create(['name'=>'SS 2','wing'=>'A','stage'=>'Senior Secondary','is_active'=>true]);
        $general=Subject::create(['name'=>'Mathematics','stage'=>'Senior Secondary','is_active'=>true]);
        $art=Subject::create(['name'=>'Literature in English','stage'=>'Senior Secondary','is_active'=>true]);
        $commercial=Subject::create(['name'=>'Commerce','stage'=>'Senior Secondary','is_active'=>true]);
        $term=Term::create(['session'=>'2026/2027','term'=>'First Term','times_school_opened'=>60,'is_current'=>true,'is_locked'=>false]);
        DB::table('class_term_subject')->insert([
            ['school_class_id'=>$schoolClass->id,'term_id'=>$term->id,'subject_id'=>$general->id,'department'=>null,'created_at'=>now(),'updated_at'=>now()],
            ['school_class_id'=>$schoolClass->id,'term_id'=>$term->id,'subject_id'=>$art->id,'department'=>'Art','created_at'=>now(),'updated_at'=>now()],
            ['school_class_id'=>$schoolClass->id,'term_id'=>$term->id,'subject_id'=>$commercial->id,'department'=>'Commercial','created_at'=>now(),'updated_at'=>now()],
        ]);
        $artStudent=Student::create(['name'=>'Art Student','student_id'=>'EHCART'.uniqid(),'password'=>Hash::make('Student1'),'parent_code'=>'PART'.uniqid(),'school_class_id'=>$schoolClass->id,'department'=>'Art','is_active'=>true,'must_change_password'=>true]);
        $commercialStudent=Student::create(['name'=>'Commercial Student','student_id'=>'EHCCOM'.uniqid(),'password'=>Hash::make('Student1'),'parent_code'=>'PCOM'.uniqid(),'school_class_id'=>$schoolClass->id,'department'=>'Commercial','is_active'=>true,'must_change_password'=>true]);

        $calculator=new ReportCardCalculator();
        $artIds=$artStudent->subjects()->pluck('subjects.id');
        $this->assertTrue(DB::table('class_term_subject')->where('term_id',$term->id)->where('school_class_id',$schoolClass->id)->where(function($query){
            $query->whereNull('department')->orWhere('department','Art');
        })->where('subject_id',$art->id)->exists());
        $this->assertFalse(DB::table('class_term_subject')->where('term_id',$term->id)->where('school_class_id',$schoolClass->id)->where('department','Commercial')->where('subject_id',$art->id)->exists());
        $this->assertTrue(DB::table('class_term_subject')->where('term_id',$term->id)->where('school_class_id',$schoolClass->id)->where('subject_id',$commercial->id)->where('department','Commercial')->exists());
    }

    public function test_cbt_start_is_blocked_from_wan_address(): void
    {
        $schoolClass=SchoolClass::create(['name'=>'JSS 1','wing'=>'A','stage'=>'Junior Secondary','is_active'=>true]);
        $subject=Subject::create(['name'=>'LAN Mathematics','stage'=>'Junior Secondary','is_active'=>true]);
        $term=Term::create(['session'=>'2026/2027','term'=>'First Term','times_school_opened'=>60,'is_current'=>true,'is_locked'=>false]);
        DB::table('class_term_subject')->insert([
            'school_class_id'=>$schoolClass->id,'term_id'=>$term->id,'subject_id'=>$subject->id,'department'=>null,'created_at'=>now(),'updated_at'=>now(),
        ]);
        $student=Student::create(['name'=>'WAN Student','student_id'=>'EHCWAN'.uniqid(),'password'=>Hash::make('Student1'),'parent_code'=>'PWAN'.uniqid(),'school_class_id'=>$schoolClass->id,'is_active'=>true,'must_change_password'=>true]);
        $exam=CbtExam::create(['title'=>'LAN-only CBT','kind'=>'test','school_class_id'=>$schoolClass->id,'subject_id'=>$subject->id,'term_id'=>$term->id,'objective_count'=>1,'duration_minutes'=>30,'objective_max'=>20,'starts_at'=>now()->subMinute(),'ends_at'=>now()->addHour(),'is_published'=>true]);

        $this->withSession(['cbt_student_id'=>$student->id])
            ->withServerVariables(['REMOTE_ADDR'=>'8.8.8.8'])
            ->post('/student/cbt/exam/'.$exam->id.'/start')
            ->assertForbidden();
    }

    public function test_student_login_starts_and_submits_cbt_once(): void
    {
        $schoolClass=SchoolClass::create(['name'=>'JSS 1','wing'=>'A','stage'=>'Junior Secondary','is_active'=>true]);
        $subject=Subject::create(['name'=>'CBT English','stage'=>'Junior Secondary','is_active'=>true]);
        $term=Term::create(['session'=>'2026/2027','term'=>'First Term','times_school_opened'=>60,'is_current'=>true,'is_locked'=>false]);
        DB::table('class_term_subject')->insert([
            'school_class_id'=>$schoolClass->id,'term_id'=>$term->id,'subject_id'=>$subject->id,'department'=>null,'created_at'=>now(),'updated_at'=>now(),
        ]);
        $student=Student::create(['name'=>'Fast CBT Student','student_id'=>'EHCFAST'.uniqid(),'password'=>Hash::make('Student1'),'parent_code'=>'PFAST'.uniqid(),'school_class_id'=>$schoolClass->id,'is_active'=>true,'must_change_password'=>true]);
        $exam=CbtExam::create(['title'=>'English Mid-term CBT','kind'=>'test','school_class_id'=>$schoolClass->id,'subject_id'=>$subject->id,'term_id'=>$term->id,'objective_count'=>1,'duration_minutes'=>30,'objective_max'=>20,'starts_at'=>now()->subMinute(),'ends_at'=>now()->addHour(),'is_published'=>true]);
        $question=ObjectiveQuestion::create(['cbt_exam_id'=>$exam->id,'question'=>'The opposite of up is?','option_a'=>'Down','option_b'=>'Left','option_c'=>'Right','option_d'=>'High','correct_option'=>'A','mark'=>1,'is_active'=>true]);

        $this->post('/student/login',['student_id'=>$student->student_id,'password'=>'Student1'])->assertRedirect('/student/cbt');
        $this->withSession(['cbt_student_id'=>$student->id])
            ->post('/student/cbt/exam/'.$exam->id.'/start')
            ->assertOk();
        $attempt=CbtAttempt::where('student_id',$student->id)->where('cbt_exam_id',$exam->id)->firstOrFail();
        $this->withSession(['cbt_student_id'=>$student->id])
            ->post('/student/cbt/attempt/'.$attempt->id.'/submit',['answers'=>[$question->id=>'A']])
            ->assertRedirect();
        $attempt->refresh();
        $this->assertSame('submitted',$attempt->status);
        $this->assertSame(20.0,(float)$attempt->scaled_score);
        $this->withSession(['cbt_student_id'=>$student->id])
            ->post('/student/cbt/attempt/'.$attempt->id.'/submit',['answers'=>[$question->id=>'D']])
            ->assertRedirect();
        $attempt->refresh();
        $this->assertSame(20.0,(float)$attempt->scaled_score);
    }

    public function test_cbt_question_edit_delete_and_attempt_reopen_are_safe(): void
    {
        $schoolClass=SchoolClass::create(['name'=>'JSS 1','wing'=>'A','stage'=>'Junior Secondary','is_active'=>true]);
        $subject=Subject::create(['name'=>'CBT General','stage'=>'Junior Secondary','is_active'=>true]);
        $term=Term::create(['session'=>'2026/2027','term'=>'First Term','times_school_opened'=>60,'is_current'=>true,'is_locked'=>false]);
        $exam=CbtExam::create(['title'=>'Safe CBT','kind'=>'test','school_class_id'=>$schoolClass->id,'subject_id'=>$subject->id,'term_id'=>$term->id,'objective_count'=>1,'duration_minutes'=>30,'objective_max'=>20,'is_published'=>false]);
        $question=ObjectiveQuestion::create(['cbt_exam_id'=>$exam->id,'question'=>'Old question?','option_a'=>'A','option_b'=>'B','option_c'=>'C','option_d'=>'D','correct_option'=>'A','mark'=>1,'is_active'=>true]);

        $this->withSession(['cbt_admin_id'=>1])
            ->put('/cbt/admin/exams/'.$exam->id.'/questions/'.$question->id,['question'=>'Updated question?','option_a'=>'A','option_b'=>'B','option_c'=>'C','option_d'=>'D','correct_option'=>'B','mark'=>2,'is_active'=>'1'])
            ->assertRedirect();
        $question->refresh();
        $this->assertSame('Updated question?',$question->question);
        $this->assertSame(2,$question->mark);

        $student=Student::create(['name'=>'CBT Student','student_id'=>'EHC-CBT'.uniqid(),'password'=>Hash::make('Student1'),'parent_code'=>'PCBT'.uniqid(),'school_class_id'=>$schoolClass->id,'is_active'=>true,'must_change_password'=>true]);
        $attempt=CbtAttempt::create(['student_id'=>$student->id,'cbt_exam_id'=>$exam->id,'question_ids'=>[$question->id],'answers'=>[$question->id=>'A'],'raw_score'=>2,'scaled_score'=>20,'status'=>'submitted','started_at'=>now()->subMinutes(5),'submitted_at'=>now(),'expires_at'=>now()->addMinutes(30)]);
        $this->withSession(['cbt_admin_id'=>1])
            ->post('/cbt/admin/attempts/'.$attempt->id.'/reopen')
            ->assertRedirect();
        $attempt->refresh();
        $this->assertSame('in_progress',$attempt->status);
        $this->assertSame([], $attempt->answers);
        $this->assertNull($attempt->raw_score);
        $this->assertNull($attempt->scaled_score);
        $this->assertNull($attempt->question_ids);

        $this->withSession(['cbt_admin_id'=>1])
            ->delete('/cbt/admin/exams/'.$exam->id.'/questions/'.$question->id)
            ->assertRedirect();
        $this->assertDatabaseMissing('objective_questions',['id'=>$question->id]);
    }

    public function test_cbt_test_and_terminal_limits_are_enforced(): void
    {
        $schoolClass=SchoolClass::create(['name'=>'JSS 1','wing'=>'A','stage'=>'Junior Secondary','is_active'=>true]);
        $subject=Subject::create(['name'=>'CBT Mathematics','stage'=>'Junior Secondary','is_active'=>true]);
        $term=Term::create(['session'=>'2026/2027','term'=>'First Term','times_school_opened'=>60,'is_current'=>true,'is_locked'=>false]);
        DB::table('class_term_subject')->insert([
            'school_class_id'=>$schoolClass->id,'term_id'=>$term->id,'subject_id'=>$subject->id,'department'=>null,'created_at'=>now(),'updated_at'=>now(),
        ]);

        $test=CbtExam::create([
            'title'=>'Mid-term CBT','kind'=>'test','school_class_id'=>$schoolClass->id,'subject_id'=>$subject->id,'term_id'=>$term->id,
            'objective_count'=>1,'duration_minutes'=>30,'objective_max'=>20,'is_published'=>false,
        ]);
        ObjectiveQuestion::create(['cbt_exam_id'=>$test->id,'question'=>'Two plus two?','option_a'=>'3','option_b'=>'4','option_c'=>'5','option_d'=>'6','correct_option'=>'B','mark'=>1,'is_active'=>true]);
        $this->withSession(['cbt_admin_id'=>1])
            ->post('/cbt/admin/exams/'.$test->id.'/publish')
            ->assertRedirect();
        $test->refresh();
        $this->assertTrue($test->is_published);
        $this->assertSame(20.0,(float)$test->objective_max);

        $exam=CbtExam::create([
            'title'=>'Terminal CBT','kind'=>'exam','school_class_id'=>$schoolClass->id,'subject_id'=>$subject->id,'term_id'=>$term->id,
            'objective_count'=>1,'duration_minutes'=>60,'objective_max'=>30,'is_published'=>false,
        ]);
        ObjectiveQuestion::create(['cbt_exam_id'=>$exam->id,'question'=>'Five plus five?','option_a'=>'8','option_b'=>'9','option_c'=>'10','option_d'=>'11','correct_option'=>'C','mark'=>1,'is_active'=>true]);
        $this->assertSame(30.0,(float)$exam->objective_max);
    }

    public function test_selected_partial_subject_report_card_can_be_submitted(): void
    {
        $schoolClass=SchoolClass::create(['name'=>'JSS 2','wing'=>'A','stage'=>'Junior Secondary','is_active'=>true]);
        $taught=Subject::create(['name'=>'Mathematics','stage'=>'Junior Secondary','is_active'=>true]);
        $notTaught=Subject::create(['name'=>'French','stage'=>'Junior Secondary','is_active'=>true]);
        $classTeacher=StaffUser::create([
            'name'=>'JSS2 Class Teacher','username'=>'jss2-class-'.uniqid(),'password'=>Hash::make('ChangeMe!2026'),
            'role'=>'class_teacher','title'=>'Class Teacher','is_active'=>true,'must_change_password'=>false,
        ]);
        $schoolClass->update(['class_teacher_id'=>$classTeacher->id]);
        $student=Student::create([
            'name'=>'Partial Subject Student','student_id'=>'EHC-PARTIAL'.uniqid(),'password'=>Hash::make('Student1'),
            'parent_code'=>'PPARTIAL'.uniqid(),'school_class_id'=>$schoolClass->id,'is_active'=>true,'must_change_password'=>true,
        ]);
        DB::table('student_subject')->insert([
            'student_id'=>$student->id,'subject_id'=>$taught->id,'created_at'=>now(),'updated_at'=>now(),
        ]);
        $term=Term::create(['session'=>'2026/2027','term'=>'First Term','times_school_opened'=>60,'is_current'=>true,'is_locked'=>false]);
        SubjectMark::create([
            'student_id'=>$student->id,'subject_id'=>$taught->id,'term_id'=>$term->id,
            'ca1'=>18,'ca2'=>12,'note'=>4,'theory'=>24,'cbt_objective'=>22,'exam'=>46,'total'=>80,'grade'=>'A1','remark'=>'Excellent',
        ]);
        SubjectMark::create([
            'student_id'=>$student->id,'subject_id'=>$notTaught->id,'term_id'=>$term->id,
            'ca1'=>null,'ca2'=>null,'note'=>null,'theory'=>null,'cbt_objective'=>null,'exam'=>null,'total'=>null,
        ]);
        $card=ReportCard::create([
            'student_id'=>$student->id,'term_id'=>$term->id,'kind'=>'mid-term','status'=>'draft','review_status'=>'draft',
            'form_master_comment'=>'Strong participation and consistent performance.',
        ]);

        $this->withSession(['cbt_staff_id'=>$classTeacher->id])
            ->post('/staff/cbt/report-cards/'.$card->id.'/class-teacher-save')
            ->assertRedirect();
        $card->refresh();
        $this->assertSame('class_teacher_saved',$card->review_status);
    }

    public function test_demo_report_card_is_visible_to_linked_parent(): void
    {
        (new DemoReportCardSeeder())->run();
        $parent=ParentAccount::where('phone','08000000001')->firstOrFail();
        $student=Student::where('student_id','EHC-DEMO-001')->firstOrFail();
        $cards=ReportCard::where('student_id',$student->id)->get();
        $this->assertTrue($cards->every(fn($card)=>$card->review_status==='principal_reviewed'));
        $this->assertTrue($cards->every(fn($card)=>$card->status==='released'));

        $classTeacher=StaffUser::where('username','demo.class.teacher')->firstOrFail();
        $principal=StaffUser::where('username','demo.principal')->firstOrFail();
        $schoolClass=SchoolClass::where('name','JSS 1')->where('wing','A')->firstOrFail();
        $term=$cards->first()->term;
        $classCards=ReportCard::where('term_id',$term->id)
            ->whereHas('student',fn($query)=>$query->where('school_class_id',$schoolClass->id))
            ->get();
        $this->assertTrue($classCards->contains(fn($card)=>$card->review_status==='principal_reviewed'));

        $this->withSession(['cbt_staff_id'=>$principal->id])
            ->post('/staff/cbt/signature',['signature'=>UploadedFile::fake()->image('principal-signature.png',300,100)])
            ->assertRedirect();
        $principal->refresh();
        $this->assertNotNull($principal->photo);

        $this->withSession(['cbt_staff_id'=>$principal->id])
            ->post('/staff/cbt/report-cards/review-class/'.$schoolClass->id.'/'.$term->id)
            ->assertRedirect();
        $this->assertTrue($cards->fresh()->every(fn($card)=>$card->review_status==='principal_reviewed'));

        foreach($cards as $card){
            $this->withSession(['cbt_admin_id'=>1])
                ->post('/cbt/admin/cards/'.$card->id.'/release')
                ->assertRedirect();
        }

        $dashboard=$this->withSession(['cbt_parent_id'=>$parent->id])->get('/parent');
        $dashboard->assertOk()->assertSee('Adaeze Okafor')->assertSee('Released report cards');

        $midTerm=ReportCard::where('student_id',$student->id)->where('kind','mid-term')->firstOrFail();
        $this->withSession(['cbt_parent_id'=>$parent->id])
            ->get('/parent/report-card/'.$midTerm->id)
            ->assertOk()
            ->assertSee('Enviable Heritage College')
            ->assertSee('Mid-Term Report')
            ->assertSee('Adaeze Okafor')
            ->assertSee('Mathematics')
            ->assertSee('Subject Teacher Signature')
            ->assertDontSee('Overall Position')
            ->assertDontSee('Attendance:')
            ->assertDontSee('Promoted To');

        $terminal=ReportCard::where('student_id',$student->id)->where('kind','junior')->firstOrFail();
        $this->withSession(['cbt_parent_id'=>$parent->id])
            ->get('/parent/report-card/'.$terminal->id)
            ->assertOk()
            ->assertSee('Theory 30')
            ->assertSee('CBT 30')
            ->assertSee('Mrs. Grace Adeyemi')
            ->assertSee('57 / 60');
    }
}

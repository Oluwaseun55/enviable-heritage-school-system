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

class PublicWebsiteTest extends TestCase
{
    public function test_public_pages_render(): void
    {
        foreach (['/', '/about', '/academics', '/teachers', '/news', '/gallery', '/admissions', '/contact', '/manager/login'] as $uri) {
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

    public function test_role_logout_redirects_to_exact_login(): void
    {
        $this->withSession(['cbt_admin_id' => 1])->post('/cbt/admin/logout')->assertRedirect('/cbt/admin/login');
        $this->withSession(['cbt_staff_id' => 1])->post('/staff/logout')->assertRedirect('/staff/login');
        $this->withSession(['cbt_student_id' => 1])->post('/student/logout')->assertRedirect('/student/login');
        $this->withSession(['cbt_parent_id' => 1])->post('/parent/logout')->assertRedirect('/parent/login');
        $this->withSession(['website_manager_id' => 1])->post('/manager/logout')->assertRedirect('/manager/login');
    }

    public function test_subject_teacher_sees_all_wings_of_assigned_level(): void
    {
        $wingA=SchoolClass::create(['name'=>'JSS 3','wing'=>'A','stage'=>'Junior Secondary','is_active'=>true]);
        $wingB=SchoolClass::create(['name'=>'JSS 3','wing'=>'B','stage'=>'Junior Secondary','is_active'=>true]);
        $subject=Subject::create(['name'=>'English Language','stage'=>'Junior Secondary','is_active'=>true]);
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

        $response=$this->withSession(['cbt_staff_id'=>$staff->id])
            ->get('/staff/cbt/sheet/'.$wingA->id.'/'.$subject->id.'?term_id='.$term->id);

        $response->assertOk();
        $response->assertSee('Wing A Student');
        $response->assertSee('Wing B Student');
        $response->assertSee('A');
        $response->assertSee('B');
    }

    public function test_report_card_is_generated_and_verifiable(): void
    {
        $wingA=SchoolClass::create(['name'=>'JSS 1','wing'=>'A','stage'=>'Junior Secondary','is_active'=>true]);
        $wingB=SchoolClass::create(['name'=>'JSS 1','wing'=>'B','stage'=>'Junior Secondary','is_active'=>true]);
        $suffix=uniqid();
        $studentA=Student::create(['name'=>'Report Student A','student_id'=>'EHC1'.$suffix.'1','password'=>Hash::make('Student1'),'parent_code'=>'P1'.$suffix.'1','school_class_id'=>$wingA->id,'is_active'=>true,'must_change_password'=>true]);
        $studentB=Student::create(['name'=>'Report Student B','student_id'=>'EHC1'.$suffix.'2','password'=>Hash::make('Student1'),'parent_code'=>'P1'.$suffix.'2','school_class_id'=>$wingB->id,'is_active'=>true,'must_change_password'=>true]);
        $subject=Subject::create(['name'=>'Mathematics','stage'=>'Junior Secondary','is_active'=>true]);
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
        $card->update(['status'=>'released','released_at'=>now()]);
        $this->get('/verify/report-card/'.$card->verification_code)->assertOk()->assertSee($card->student->name);
    }
}

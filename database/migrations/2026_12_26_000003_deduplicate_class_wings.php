<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $groups=DB::table('school_classes')
            ->select('stage','name','wing')
            ->whereNotNull('wing')
            ->groupBy('stage','name','wing')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach($groups as $group){
            $classes=DB::table('school_classes')
                ->where('stage',$group->stage)
                ->where('name',$group->name)
                ->where('wing',$group->wing)
                ->orderBy('id')
                ->get();
            $keep=$classes->first();
            $teacherId=$keep->class_teacher_id;
            foreach($classes->slice(1) as $duplicate){
                if(!$teacherId && $duplicate->class_teacher_id){
                    $teacherId=$duplicate->class_teacher_id;
                }
                if(Schema::hasTable('students')){
                    DB::table('students')->where('school_class_id',$duplicate->id)->update(['school_class_id'=>$keep->id]);
                }
                if(Schema::hasTable('cbt_exams')){
                    DB::table('cbt_exams')->where('school_class_id',$duplicate->id)->update(['school_class_id'=>$keep->id]);
                }
                if(Schema::hasTable('staff_subject_assignment')){
                    foreach(DB::table('staff_subject_assignment')->where('school_class_id',$duplicate->id)->get() as $row){
                        $exists=DB::table('staff_subject_assignment')
                            ->where('staff_user_id',$row->staff_user_id)
                            ->where('school_class_id',$keep->id)
                            ->where('subject_id',$row->subject_id)
                            ->exists();
                        if($exists){
                            DB::table('staff_subject_assignment')->where('id',$row->id)->delete();
                        }else{
                            DB::table('staff_subject_assignment')->where('id',$row->id)->update(['school_class_id'=>$keep->id]);
                        }
                    }
                }
                if(Schema::hasTable('class_subject')){
                    foreach(DB::table('class_subject')->where('school_class_id',$duplicate->id)->get() as $row){
                        $exists=DB::table('class_subject')
                            ->where('school_class_id',$keep->id)
                            ->where('subject_id',$row->subject_id)
                            ->exists();
                        if($exists){
                            DB::table('class_subject')->where('id',$row->id)->delete();
                        }else{
                            DB::table('class_subject')->where('id',$row->id)->update(['school_class_id'=>$keep->id]);
                        }
                    }
                }
                DB::table('school_classes')->where('id',$duplicate->id)->delete();
            }
            if($teacherId){
                DB::table('school_classes')->where('id',$keep->id)->update(['class_teacher_id'=>$teacherId]);
            }
        }

        $indexName='school_classes_stage_name_wing_unique';
        $indexExists=collect(DB::select("PRAGMA index_list('school_classes')"))->contains(fn($index)=>$index->name==$indexName);
        if(!$indexExists){
            Schema::table('school_classes',function(Blueprint $table) use ($indexName){
                $table->unique(['stage','name','wing'],$indexName);
            });
        }
    }

    public function down(): void
    {
        if(Schema::hasTable('school_classes')){
            Schema::table('school_classes',function(Blueprint $table){
                $table->dropUnique('school_classes_stage_name_wing_unique');
            });
        }
    }
};

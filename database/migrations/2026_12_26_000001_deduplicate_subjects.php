<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(): void
    {
        $groups=DB::table('subjects')
            ->select('name','stage')
            ->groupBy('name','stage')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach($groups as $group){
            $ids=DB::table('subjects')
                ->where('name',$group->name)
                ->where('stage',$group->stage)
                ->orderBy('id')
                ->pluck('id');
            $keep=$ids->shift();
            foreach($ids as $duplicate){
                foreach(['staff_subject_assignment','class_subject','student_subject','cbt_exams','subject_marks'] as $table){
                    if(Schema::hasTable($table)){
                        DB::table($table)->where('subject_id',$duplicate)->update(['subject_id'=>$keep]);
                    }
                }
                DB::table('subjects')->where('id',$duplicate)->delete();
            }
        }

        foreach([
            'staff_subject_assignment'=>['staff_user_id','school_class_id','subject_id'],
            'class_subject'=>['school_class_id','subject_id'],
            'student_subject'=>['student_id','subject_id'],
        ] as $table=>$columns){
            if(Schema::hasTable($table)){
                $rows=DB::table($table)->get();
                $seen=[];
                foreach($rows as $row){
                    $key=implode('|',array_map(fn($column)=>$row->{$column},$columns));
                    if(isset($seen[$key])){
                        DB::table($table)->where('id',$row->id)->delete();
                    }else{
                        $seen[$key]=true;
                    }
                }
            }

            if(Schema::hasTable('subject_marks')){
                $seen=[];
                foreach(DB::table('subject_marks')->orderBy('id')->get() as $row){
                    $key=$row->student_id.'|'.$row->subject_id.'|'.$row->term_id;
                    if(isset($seen[$key])){
                        DB::table('subject_marks')->where('id',$row->id)->delete();
                    }else{
                        $seen[$key]=true;
                    }
                }
            }
        }

        if(!Schema::hasColumn('subjects','id')) return;
        $indexName='subjects_name_stage_unique';
        $indexExists=collect(DB::select("PRAGMA index_list('subjects')"))->contains(fn($index)=>$index->name==$indexName);
        if(!$indexExists){
            Schema::table('subjects',function(Blueprint $table) use ($indexName){
                $table->unique(['name','stage'],$indexName);
            });
        }
    }

    public function down(): void
    {
        if(Schema::hasColumn('subjects','id')){
            Schema::table('subjects',function(Blueprint $table){
                $table->dropUnique('subjects_name_stage_unique');
            });
        }
    }
};

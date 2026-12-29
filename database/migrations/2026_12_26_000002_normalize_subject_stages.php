<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(): void
    {
        $indexName='subjects_name_stage_unique';
        $indexExists=collect(DB::select("PRAGMA index_list('subjects')"))->contains(fn($index)=>$index->name==$indexName);
        if($indexExists){
            Schema::table('subjects',function(Blueprint $table) use ($indexName){
                $table->dropUnique($indexName);
            });
        }

        $aliases=[
            'junior class'=>'Junior Secondary',
            'senior class'=>'Senior Secondary',
            'primary school'=>'Primary',
        ];
        foreach($aliases as $old=>$canonical){
            DB::table('subjects')->whereRaw('LOWER(stage)=?',[$old])->update(['stage'=>$canonical]);
        }

        $groups=DB::table('subjects')
            ->select('name','stage')
            ->groupBy('name','stage')
            ->havingRaw('COUNT(*) > 1')
            ->get();
        foreach($groups as $group){
            $ids=DB::table('subjects')->where('name',$group->name)->where('stage',$group->stage)->orderBy('id')->pluck('id');
            $keep=$ids->shift();
            foreach($ids as $duplicate){
                foreach(['staff_subject_assignment','class_subject','student_subject','cbt_exams','subject_marks'] as $table){
                    if(Schema::hasTable($table)){
                        if($table==='subject_marks'){
                            foreach(DB::table('subject_marks')->where('subject_id',$duplicate)->get() as $mark){
                                $existing=DB::table('subject_marks')
                                    ->where('student_id',$mark->student_id)
                                    ->where('subject_id',$keep)
                                    ->where('term_id',$mark->term_id)
                                    ->first();
                                if($existing){
                                    DB::table('subject_marks')->where('id',$mark->id)->delete();
                                }else{
                                    DB::table('subject_marks')->where('id',$mark->id)->update(['subject_id'=>$keep]);
                                }
                            }
                            continue;
                        }
                        DB::table($table)->where('subject_id',$duplicate)->update(['subject_id'=>$keep]);
                    }
                }
                DB::table('subjects')->where('id',$duplicate)->delete();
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

        $indexExists=collect(DB::select("PRAGMA index_list('subjects')"))->contains(fn($index)=>$index->name==$indexName);
        if(!$indexExists){
            Schema::table('subjects',function(Blueprint $table) use ($indexName){
                $table->unique(['name','stage'],$indexName);
            });
        }
    }

    public function down(): void
    {
    }
};

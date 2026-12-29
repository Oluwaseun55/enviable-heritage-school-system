<?php

namespace App\Support;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\SubjectMark;
use App\Models\Subject;
use App\Models\Term;
use Illuminate\Support\Collection;
use App\Models\ReportCard;
use Illuminate\Support\Facades\DB;

class ReportCardCalculator
{
    public function subjectGrade(float $score, string $level): array
    {
        if ($level === 'Senior') {
            if ($score >= 75) return ['grade' => 'A', 'remark' => 'Excellent'];
            if ($score >= 65) return ['grade' => 'B', 'remark' => 'Very Good'];
            if ($score >= 50) return ['grade' => 'C', 'remark' => 'Good'];
            if ($score >= 40) return ['grade' => 'P', 'remark' => 'Pass'];
            return ['grade' => 'F', 'remark' => 'Fail'];
        }

        if ($score >= 75) return ['grade' => 'A1', 'remark' => 'Excellent'];
        if ($score >= 70) return ['grade' => 'B2', 'remark' => 'Very Good'];
        if ($score >= 65) return ['grade' => 'B3', 'remark' => 'Good'];
        if ($score >= 60) return ['grade' => 'C4', 'remark' => 'Good'];
        if ($score >= 55) return ['grade' => 'C5', 'remark' => 'Fairly Good'];
        if ($score >= 50) return ['grade' => 'C6', 'remark' => 'Average'];
        if ($score >= 45) return ['grade' => 'D7', 'remark' => 'Below Average'];
        if ($score >= 40) return ['grade' => 'E8', 'remark' => 'Poor'];
        return ['grade' => 'F9', 'remark' => 'Very Poor'];
    }

    public function midTermGrade(int $score): string
    {
        if ($score >= 18) return 'A';
        if ($score >= 14) return 'B';
        if ($score >= 10) return 'C';
        if ($score >= 7) return 'D';
        if ($score >= 4) return 'E';
        return 'F';
    }

    public function recalculateLevelPositions(SchoolClass $schoolClass, Term $term): void
    {
        $levelClassIds = collect([$schoolClass->id]);
        $studentIds = Student::whereIn('school_class_id', $levelClassIds)->pluck('id');
        $subjectIds = SubjectMark::whereIn('student_id', $studentIds)
            ->where('term_id', $term->id)
            ->distinct()->pluck('subject_id');

        foreach ($subjectIds as $subjectId) {
            $marks = SubjectMark::whereIn('student_id', $studentIds)
                ->where('subject_id', $subjectId)
                ->where('term_id', $term->id)
                ->whereNotNull('total')
                ->orderByDesc('total')
                ->get();

            $position = 0;
            $last = null;
            foreach ($marks->values() as $index => $mark) {
                if ($last === null || (float) $mark->total !== (float) $last) {
                    $position = $index + 1;
                }
                $mark->update(['subject_position' => $position]);
                $last = $mark->total;
            }
        }

        $students = Student::whereIn('id', $studentIds)->get();
        $percentages = [];
        foreach ($students as $student) {
            $rows = SubjectMark::where('student_id', $student->id)
                ->where('term_id', $term->id)->get();
            $obtainable = $rows->count() * 100;
            $obtained = (float) $rows->sum('total');
            $percentages[$student->id] = $obtainable > 0 ? round(($obtained / $obtainable) * 100, 2) : 0;
        }

        arsort($percentages);
        $position = 0;
        $last = null;
        $rankedIndex = 0;
        foreach ($percentages as $studentId => $percentage) {
            $rankedIndex++;
            if ($last === null || (float) $percentage !== (float) $last) {
                $position = $rankedIndex;
            }
            // Report-card overall position is read from this ranking when rendered.
            $last = $percentage;
        }
    }

    public function studentSummary(Student $student, Term $term, ?string $kind = null): array
    {
        $subjectIds=$this->participatingSubjectIds($student,$term);
        $marks = SubjectMark::where('student_id', $student->id)
            ->whereIn('subject_id',$subjectIds)
            ->where('term_id', $term->id)
            ->get();
        $isMidTerm = $kind === 'mid-term';
        $marksObtained = $isMidTerm
            ? (float) $marks->sum(fn($mark)=>(float)($mark->ca1 ?? 0))
            : (float) $marks->sum('total');
        $marksObtainable = $marks->count() * ($isMidTerm ? 20 : 100);
        $percentage = $marksObtainable > 0 ? round(($marksObtained / $marksObtainable) * 100, 2) : 0;

        $schoolClass = $student->schoolClass;
        $levelClassIds = $schoolClass
            ? collect([$schoolClass->id])
            : collect([$student->school_class_id]);
        $levelStudentIds = Student::whereIn('school_class_id', $levelClassIds)->pluck('id');

        $percentages = [];
        foreach ($levelStudentIds as $levelStudentId) {
            $levelStudent=Student::find($levelStudentId);
            $levelSubjectIds=$levelStudent ? $this->participatingSubjectIds($levelStudent,$term) : collect();
            $levelMarks = SubjectMark::where('student_id', $levelStudentId)
                ->whereIn('subject_id',$levelSubjectIds)
                ->where('term_id', $term->id)
                ->get();
            $obtained = $isMidTerm
                ? (float) $levelMarks->sum(fn($mark)=>(float)($mark->ca1 ?? 0))
                : (float) $levelMarks->sum('total');
            $levelObtainable = $levelMarks->count() * ($isMidTerm ? 20 : 100);
            $percentages[$levelStudentId] = $levelObtainable > 0 ? round(($obtained / $levelObtainable) * 100, 2) : 0;
        }

        arsort($percentages);
        $position = 0;
        $last = null;
        $index = 0;
        foreach ($percentages as $studentId => $value) {
            $index++;
            if ($last === null || (float) $value !== (float) $last) $position = $index;
            if ($studentId === $student->id) break;
            $last = $value;
        }

        return [
            'marks_obtainable' => $marksObtainable,
            'marks_obtained' => $marksObtained,
            'percentage' => $percentage,
            'position' => $position,
            'no_in_class' => $levelStudentIds->count(),
        ];
    }

    public function recalculateSubjectMark(SubjectMark $mark, SchoolClass $schoolClass): void
    {
        $ca1=$mark->ca1!==null?(float)$mark->ca1:0;
        $ca2=$mark->ca2!==null?(float)$mark->ca2:0;
        $note=$mark->note!==null?(float)$mark->note:0;
        $theory=$mark->theory!==null?(float)$mark->theory:0;
        $cbt=$mark->cbt_objective!==null?(float)$mark->cbt_objective:0;
        $exam=$theory+$cbt;
        $total=$ca1+$ca2+$note+$exam;
        $level=$schoolClass->stage==='Senior Secondary'?'Senior':'Junior';
        $grade=$this->subjectGrade($total,$level);
        $mark->update([
            'exam'=>round($exam,2),
            'total'=>round($total,2),
            'grade'=>$grade['grade'],
            'remark'=>$grade['remark'],
        ]);
    }

    public function syncLiveReportCards(SchoolClass $schoolClass, Term $term): int
    {
        $levelClassIds=SchoolClass::where('stage',$schoolClass->stage)
            ->where('name',$schoolClass->name)
            ->where('is_active',true)->pluck('id');
        $students=Student::with('schoolClass')->whereIn('school_class_id',$levelClassIds)->where('is_active',true)->get();
        $terminalKind=$schoolClass->stage==='Senior Secondary'?'senior':'junior';

        foreach($students as $student){
            $summary=$this->studentSummary($student,$term);
            $formComment=$summary['percentage']>=75
                ? $student->name.' has had an excellent term and should keep up this standard.'
                : ($summary['percentage']>=50
                    ? $student->name.' has done fairly well and can achieve more with regular practice.'
                    : $student->name.' needs regular attendance and extra practice to improve.');
            $principalComment=$summary['percentage']>=75
                ? 'An outstanding result. Keep it up and aim even higher next term.'
                : ($summary['percentage']>=50
                    ? 'A fair result. There is room for improvement; more effort is expected.'
                    : 'More effort is required. The school and parents will support improvement.');

            foreach(['mid-term',$terminalKind] as $kind){
                $card=ReportCard::where('student_id',$student->id)->where('term_id',$term->id)->where('kind',$kind)->first();
                if($card && $card->status==='released') continue;
                $values=['status'=>'draft','review_status'=>'draft','class_teacher_saved_at'=>null,'class_teacher_saved_by'=>null,'principal_reviewed_at'=>null,'reviewed_by'=>null,'released_by'=>null];
                if(!$card || blank($card->form_master_comment)) $values['form_master_comment']=$formComment;
                if(!$card || blank($card->principal_comment)) $values['principal_comment']=$principalComment;
                if(!$card){
                    $values['verification_code']=strtoupper('EHC-'.$student->student_id.'-'.$term->id.'-'.$kind.'-'.substr(bin2hex(random_bytes(4)),0,8));
                }
                ReportCard::updateOrCreate(
                    ['student_id'=>$student->id,'term_id'=>$term->id,'kind'=>$kind],
                    $values
                );
            }
        }
        $this->recalculateLevelPositions($schoolClass,$term);
        return $students->count();
    }

    private function participatingSubjectIds(Student $student, Term $term): Collection
    {
        $schoolClass=$student->schoolClass;
        $department=$student->department ?: null;
        $subjectIds=DB::table('class_term_subject')
            ->where('term_id',$term->id)
            ->where('school_class_id',$student->school_class_id)
            ->when($department,fn($query)=>$query->where(fn($q)=>$q->whereNull('department')->orWhere('department',$department)),fn($query)=>$query->whereNull('department'))
            ->pluck('subject_id');
        if($subjectIds->isNotEmpty()) return $subjectIds->unique();

        if($schoolClass){
            $subjectIds=$schoolClass->subjects()->where('subjects.is_active',true)->pluck('subjects.id');
            if($subjectIds->isNotEmpty()) return $subjectIds;
        }
        return collect();
    }
}

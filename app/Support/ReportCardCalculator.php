<?php

namespace App\Support;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\SubjectMark;
use App\Models\Term;
use Illuminate\Support\Collection;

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
        $levelClassIds = SchoolClass::where('stage', $schoolClass->stage)
            ->where('name', $schoolClass->name)
            ->where('is_active', true)
            ->pluck('id');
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

    public function studentSummary(Student $student, Term $term): array
    {
        $marks = SubjectMark::where('student_id', $student->id)
            ->where('term_id', $term->id)
            ->get();
        $marksObtained = (float) $marks->sum('total');
        $marksObtainable = $marks->count() * 100;
        $percentage = $marksObtainable > 0 ? round(($marksObtained / $marksObtainable) * 100, 2) : 0;

        $schoolClass = $student->schoolClass;
        $levelClassIds = $schoolClass
            ? SchoolClass::where('stage', $schoolClass->stage)->where('name', $schoolClass->name)->pluck('id')
            : collect([$student->school_class_id]);
        $levelStudentIds = Student::whereIn('school_class_id', $levelClassIds)->pluck('id');

        $percentages = [];
        foreach ($levelStudentIds as $levelStudentId) {
            $levelMarks = SubjectMark::where('student_id', $levelStudentId)->where('term_id', $term->id)->get();
            $obtainable = $levelMarks->count() * 100;
            $obtained = (float) $levelMarks->sum('total');
            $percentages[$levelStudentId] = $obtainable > 0 ? round(($obtained / $obtainable) * 100, 2) : 0;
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
}

<!doctype html>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ $student->name }} - Report Card</title>@vite(['resources/css/app.css','resources/js/app.jsx'])</head>
<body class="report-card-body">
<main class="report-card-sheet">
    @php
        $termSubjectIds=\Illuminate\Support\Facades\DB::table('class_term_subject')
            ->where('term_id',$card->term_id)
            ->where('school_class_id',$student->school_class_id)
            ->when($student->department,fn($query)=>$query->where(fn($q)=>$q->whereNull('department')->orWhere('department',$student->department)),fn($query)=>$query->whereNull('department'))
            ->pluck('subject_id');
        if($termSubjectIds->isEmpty()){
            $termSubjectIds=\Illuminate\Support\Facades\DB::table('class_subject')
                ->where('school_class_id',$student->school_class_id)
                ->pluck('subject_id');
        }
        $subjectRows=$termSubjectIds->isNotEmpty()
            ? \App\Models\Subject::whereIn('id',$termSubjectIds)->where('is_active',true)->orderBy('name')->get()
            : ($student->subjects && $student->subjects->count()
                ? $student->subjects
                : \App\Models\Subject::where('stage',$student->schoolClass?->stage)->where('is_active',true)->orderBy('name')->get());
        $marksBySubject=$marks->keyBy('subject_id');
        $termDates='';
        if($card->term->starts_on){
            $termDates=$card->term->starts_on->format('d M Y');
            if($card->term->ends_on) $termDates.='–'.$card->term->ends_on->format('d M Y');
        }
    @endphp
    <div class="report-card-actions">
        <a href="{{ $backUrl ?? route('parent.dashboard') }}">← Back</a>
        <button type="button" onclick="window.print()">Print report card</button>
    </div>
    <header>
        <div><img src="{{ asset($settings['logo'] ?? '/images/enviable-heritage-logo.jfif') }}" alt="School crest"></div>
        <div><h1>{{ $settings['school_name'] ?? 'Enviable Heritage College' }}</h1><p>{{ $settings['school_address'] ?? $settings['address'] ?? '' }}</p><p>{{ $card->kind==='mid-term'?'Mid-Term Report':'Terminal Report Sheet for Junior/Senior Secondary School' }}</p><small>{{ $card->term->session }} · {{ $card->term->term }}@if($termDates) · {{ $termDates }}@endif</small></div>
        <div class="report-photo">@if($student->passport_photo)<img src="{{ asset($student->passport_photo) }}" alt="{{ $student->name }}">@else<span>{{ strtoupper(substr($student->name,0,1)) }}</span>@endif</div>
    </header>
    <section class="report-student">
        <strong>{{ $student->name }}</strong><span>Class: {{ $student->schoolClass?->name }} {{ $student->schoolClass?->wing }}</span>
        <span>Student No: {{ $student->student_id }}</span><span>No. in Class: {{ $summary['no_in_class'] }}</span>
        <span>Gender: {{ $student->gender ?: '—' }}</span>
        <span>Date of Birth: {{ $student->date_of_birth?->format('d M Y') ?: '—' }}</span>
        @if($card->kind!== 'mid-term')
        <span>Overall Position: {{ $summary['position'] }}</span>
        @php $attendance=$card->attendance ?? []; @endphp
        <span>Attendance: {{ $attendance['times_present'] ?? 0 }} / {{ $attendance['times_school_opened'] ?? $card->term->times_school_opened ?? 0 }}</span>
        <span>Promoted To: {{ $card->promoted_to ?: '—' }}</span>
        @endif
    </section>
    @if($card->kind==='mid-term')
    <div class="cbt-table-wrap"><table><thead><tr><th>S/N</th><th>Subject</th><th>Mark Obtainable</th><th>Mark Obtained</th><th>Grade</th><th>Subject Teacher Signature</th></tr></thead><tbody>
    @foreach($subjectRows as $index=>$subject)
    @php $mark=$marksBySubject->get($subject->id); @endphp
    @php
        $audit=$mark?->audit ?? [];
        $auditStaffId=collect($audit)->last()['staff_id'] ?? null;
        $auditStaff=$auditStaffId ? \App\Models\StaffUser::find($auditStaffId) : null;
        $auditName=$auditStaff?->name;
    @endphp
    <tr><td>{{ $index+1 }}</td><td>{{ $subject->name }}</td><td>20</td><td>{{ $mark?->ca1 !== null ? round($mark->ca1) : '—' }}</td><td>{{ $mark?->ca1 !== null ? (new \App\Support\ReportCardCalculator())->midTermGrade((int)round($mark->ca1)) : '—' }}</td><td><span class="subject-signature">@if($auditStaff?->photo)<img src="{{ asset($auditStaff->photo) }}" alt="{{ $auditName }} signature">@else{{ $auditName ?: 'Subject Teacher' }}@endif<small>Signature</small></span></td></tr>
    @endforeach
    </tbody></table></div>
    @else
    <div class="cbt-table-wrap"><table><thead><tr><th>S/N</th><th>Subject</th><th>CA1 20</th><th>CA2 15</th><th>Note 5</th><th>Theory 30</th><th>CBT 30</th><th>Exam 60</th><th>Total 100</th><th>Grade</th><th>Remark</th><th>Position</th><th>Subject Teacher Signature</th></tr></thead><tbody>
    @foreach($subjectRows as $index=>$subject)
    @php $mark=$marksBySubject->get($subject->id); @endphp
    @php
        $audit=$mark?->audit ?? [];
        $auditStaffId=collect($audit)->last()['staff_id'] ?? null;
        $auditStaff=$auditStaffId ? \App\Models\StaffUser::find($auditStaffId) : null;
        $auditName=$auditStaff?->name;
    @endphp
    <tr><td>{{ $index+1 }}</td><td>{{ $subject->name }}</td><td>{{ $mark?->ca1 ?? '—' }}</td><td>{{ $mark?->ca2 ?? '—' }}</td><td>{{ $mark?->note ?? '—' }}</td><td>{{ $mark?->theory ?? '—' }}</td><td>{{ $mark?->cbt_objective ?? '—' }}</td><td>{{ $mark?->exam ?? '—' }}</td><td>{{ $mark?->total ?? '—' }}</td><td>{{ $mark?->grade ?? '—' }}</td><td>{{ $mark?->remark ?? '—' }}</td><td>{{ $mark?->subject_position ?? '—' }}</td><td><span class="subject-signature">@if($auditStaff?->photo)<img src="{{ asset($auditStaff->photo) }}" alt="{{ $auditName }} signature">@else{{ $auditName ?: 'Subject Teacher' }}@endif<small>Signature</small></span></td></tr>
    @endforeach
    </tbody></table></div>
    @endif
    <section class="report-summary">
        <div><strong>Marks Obtainable</strong><span>{{ $summary['marks_obtainable'] }}</span></div>
        <div><strong>Marks Obtained</strong><span>{{ $summary['marks_obtained'] }}</span></div>
        <div><strong>Percentage</strong><span>{{ number_format($summary['percentage'],1) }}%</span></div>
        @if($card->kind!== 'mid-term')
        <div><strong>Overall Position</strong><span>{{ $summary['position'] }}</span></div>
        @endif
    </section>
    <section class="report-comments">
        <div><strong>Class Teacher's comment</strong><p>{{ $card->form_master_comment ?: 'A fair report of the student’s term performance.' }}</p></div>
        <div><strong>Principal's comment</strong><p>{{ $card->principal_comment ?: 'Keep working hard and aim for continued improvement.' }}</p></div>
    </section>
    @if(!empty($card->ratings))
    <section class="report-ratings">
        <strong>Affective disposition and conduct</strong>
        <div>
            @foreach($card->ratings as $area=>$rating)
                <span>{{ ucwords(str_replace('_',' ',(string)$area)) }}: {{ $rating }} / 5</span>
            @endforeach
        </div>
    </section>
    @endif
    <section class="report-audit">
        @if($card->class_teacher_saved_by)<div><strong>Class-teacher saved</strong><span>{{ $card->class_teacher_saved_by }} · {{ $card->class_teacher_saved_at?->format('d M Y, h:i A') }}</span></div>@endif
        @if($card->reviewed_by)<div><strong>Reviewed</strong><span>{{ $card->reviewed_by }} · {{ $card->principal_reviewed_at?->format('d M Y, h:i A') }}</span></div>@endif
        @if($card->released_by)<div><strong>Released</strong><span>{{ $card->released_by }} · {{ $card->released_at?->format('d M Y, h:i A') }}</span></div>@endif
    </section>
    <section class="report-signatures">
        @php
            $classSignature=$card->class_teacher_saved_by ? \App\Models\StaffUser::where('name',$card->class_teacher_saved_by)->first() : null;
            $principalName=$card->reviewed_by ? trim(preg_replace('/\s+\([^)]*\)$/','',$card->reviewed_by)) : null;
            $principalSignature=$principalName ? \App\Models\StaffUser::where('name',$principalName)->first() : null;
        @endphp
        <div><strong>Class Teacher</strong><span>@if($classSignature?->photo)<img src="{{ asset($classSignature->photo) }}" alt="Class teacher signature" class="role-signature-image">@else Signature @endif</span></div>
        <div><strong>Principal</strong><span>@if($principalSignature?->photo)<img src="{{ asset($principalSignature->photo) }}" alt="Principal signature" class="role-signature-image">@else Signature / Stamp @endif</span></div>
        <div><strong>Parent / Guardian</strong><span>Signature / Date</span></div>
    </section>
    <canvas id="report-card-qr" data-verification="{{ url('/verify/report-card/'.$card->verification_code) }}" aria-label="Report card verification QR code"></canvas>
</main>
<script>
(function(){
    var canvas=document.getElementById('report-card-qr');
    if(canvas && window.QRCode) window.QRCode.toCanvas(canvas,canvas.dataset.verification,{width:110,margin:1});
})();
</script>
</body>
</html>

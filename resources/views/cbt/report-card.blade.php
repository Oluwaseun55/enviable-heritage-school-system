<!doctype html>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ $student->name }} - Report Card</title>@vite(['resources/css/app.css','resources/js/app.jsx'])</head>
<body class="report-card-body">
<main class="report-card-sheet">
    <header>
        <div><img src="{{ asset($settings['logo'] ?? '/images/enviable-heritage-logo.jfif') }}" alt="School crest"></div>
        <div><h1>{{ $settings['school_name'] ?? 'Enviable Heritage College' }}</h1><p>{{ $card->kind==='mid-term'?'Mid-Term Report':'Terminal Report Sheet for Junior/Senior Secondary School' }}</p><small>{{ $card->term->session }} · {{ $card->term->term }}</small></div>
        <div class="report-photo">@if($student->passport_photo)<img src="{{ asset($student->passport_photo) }}" alt="{{ $student->name }}">@else<span>{{ strtoupper(substr($student->name,0,1)) }}</span>@endif</div>
    </header>
    <section class="report-student">
        <strong>{{ $student->name }}</strong><span>Class: {{ $student->schoolClass?->name }} {{ $student->schoolClass?->wing }}</span>
        <span>Student No: {{ $student->student_id }}</span><span>No. in Class: {{ $summary['no_in_class'] }}</span>
        <span>Overall Position: {{ $summary['position'] }}</span>
    </section>
    @if($card->kind==='mid-term')
    <div class="cbt-table-wrap"><table><thead><tr><th>S/N</th><th>Subject</th><th>Mark Obtainable</th><th>Mark Obtained</th><th>Grade</th><th>Position</th></tr></thead><tbody>
    @foreach($marks as $index=>$mark)<tr><td>{{ $index+1 }}</td><td>{{ $mark->subject->name }}</td><td>20</td><td>{{ $mark->ca1 !== null ? round($mark->ca1) : '—' }}</td><td>{{ $mark->grade ?? '—' }}</td><td>{{ $mark->subject_position ?? '—' }}</td></tr>@endforeach
    </tbody></table></div>
    @else
    <div class="cbt-table-wrap"><table><thead><tr><th>S/N</th><th>Subject</th><th>CA1 20</th><th>CA2 15</th><th>Note 5</th><th>Exam 60</th><th>Total 100</th><th>Grade</th><th>Remark</th><th>Position</th></tr></thead><tbody>
    @foreach($marks as $index=>$mark)<tr><td>{{ $index+1 }}</td><td>{{ $mark->subject->name }}</td><td>{{ $mark->ca1 ?? '—' }}</td><td>{{ $mark->ca2 ?? '—' }}</td><td>{{ $mark->note ?? '—' }}</td><td>{{ $mark->exam ?? '—' }}</td><td>{{ $mark->total ?? '—' }}</td><td>{{ $mark->grade ?? '—' }}</td><td>{{ $mark->remark ?? '—' }}</td><td>{{ $mark->subject_position ?? '—' }}</td></tr>@endforeach
    </tbody></table></div>
    @endif
    <section class="report-summary">
        <div><strong>Marks Obtainable</strong><span>{{ $summary['marks_obtainable'] }}</span></div>
        <div><strong>Marks Obtained</strong><span>{{ $summary['marks_obtained'] }}</span></div>
        <div><strong>Percentage</strong><span>{{ number_format($summary['percentage'],1) }}%</span></div>
        <div><strong>Overall Position</strong><span>{{ $summary['position'] }}</span></div>
    </section>
    <section class="report-comments">
        <div><strong>Form Master's comment</strong><p>{{ $card->form_master_comment ?: 'A fair report of the student’s term performance.' }}</p></div>
        <div><strong>Principal's comment</strong><p>{{ $card->principal_comment ?: 'Keep working hard and aim for continued improvement.' }}</p></div>
    </section>
    <section class="report-signatures">
        <div><strong>Form Master</strong><span>Signature</span></div>
        <div><strong>Principal</strong><span>Signature / Stamp</span></div>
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

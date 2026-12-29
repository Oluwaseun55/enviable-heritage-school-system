<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $subject->name }} Marks</title>
    @vite(['resources/css/app.css','resources/js/app.jsx'])
</head>
<body class="cbt-app">
<main class="cbt-page">
    <div class="cbt-page-actions">
        <a href="{{ route('staff.cbt.dashboard') }}">Change class or subject</a>
        <a href="{{ route('staff.cbt.dashboard') }}">Back to dashboard</a>
    </div>
    <h1>{{ $schoolClass->name }} · {{ $subject->name }}</h1>
    <p>{{ $term->session }} {{ $term->term }}</p>
    @if($canEditMarks)
        <div class="mark-sheet-tools">
            <a href="{{ route('staff.cbt.template',[$schoolClass,$subject]) }}?term_id={{ $term->id }}">Download CSV template</a>
            <form method="post" action="{{ route('staff.cbt.import',[$schoolClass,$subject]) }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="term_id" value="{{ $term->id }}">
                <label>Upload completed marks<input type="file" name="marks_file" accept=".csv,text/csv" required></label>
                <button type="submit">Upload and update report cards</button>
            </form>
        </div>
    @endif
    @if(!$canEditMarks)
        <div class="form-error" role="status">Read-only record: this mark sheet is available for class review. Mark entries are maintained by the assigned subject teacher.</div>
    @else
        <div class="success" role="status">Editing enabled: record the test and examination marks for this subject.</div>
    @endif
    @if(session('success'))<div class="success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="form-error" role="alert">{{ $errors->first() }}</div>@endif
    <form method="post" action="{{ route('staff.cbt.sheet.save',[$schoolClass,$subject]) }}">
        @csrf
        <input type="hidden" name="term_id" value="{{ $term->id }}">
        <div class="cbt-table-wrap">
            <table>
                <thead><tr><th>Student</th><th>Wing</th><th>CA1 /20<br><small>Test</small></th><th>CA2 /15<br><small>Test</small></th><th>Note /5<br><small>Test</small></th><th>Theory /30<br><small>Examination</small></th><th>CBT /30<br><small>Examination</small></th><th>Total /100</th><th>Grade</th></tr></thead>
                <tbody>
                @forelse($students as $student)
                    @php $mark=$marks->get($student->id); @endphp
                    <tr>
                        <td>{{ $student->name }}<small>{{ $student->student_id }}</small></td>
                        <td>{{ $student->schoolClass?->wing ?: '—' }}</td>
                        <td><input type="number" name="scores[{{ $student->id }}][ca1]" min="0" max="20" value="{{ $mark?->ca1 }}" {{ (!$canEditMarks || $term->is_locked)?'disabled':'' }}></td>
                        <td><input type="number" name="scores[{{ $student->id }}][ca2]" min="0" max="15" value="{{ $mark?->ca2 }}" {{ (!$canEditMarks || $term->is_locked)?'disabled':'' }}></td>
                        <td><input type="number" name="scores[{{ $student->id }}][note]" min="0" max="5" value="{{ $mark?->note }}" {{ (!$canEditMarks || $term->is_locked)?'disabled':'' }}></td>
                        <td><input type="number" name="scores[{{ $student->id }}][theory]" min="0" max="30" value="{{ $mark?->theory }}" {{ (!$canEditMarks || $term->is_locked)?'disabled':'' }}></td>
                        <td>{{ $mark?->cbt_objective ?? '—' }}</td>
                        <td>{{ $mark?->total ?? '—' }}</td>
                        <td>{{ $mark?->grade ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9">No active students are enrolled in this class level.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($canEditMarks)
            <button class="submit-exam" type="submit" {{ $term->is_locked?'disabled':'' }}>Save marks</button>
        @else
            <button class="submit-exam" type="button" disabled>Read-only mark sheet</button>
        @endif
    </form>
</main>
</body>
</html>

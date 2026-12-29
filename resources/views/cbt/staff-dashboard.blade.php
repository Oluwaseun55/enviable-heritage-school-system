<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Staff Dashboard</title>
    @vite(['resources/css/app.css','resources/js/app.jsx'])
</head>
<body class="cbt-app role-app staff-app">
<main class="role-shell staff-role">
    <aside class="role-sidebar">
        <div class="role-brand"><img src="/images/enviable-heritage-logo.jfif" alt="School crest"><div><strong>Enviable Heritage</strong><small>Staff Workspace</small></div></div>
        <nav aria-label="Staff navigation">
            <a class="active" href="#mark-sheets"><span>▤</span> Mark sheets</a>
            @if($isClassTeacher)<a href="#term-course-setup"><span>☑</span> Term subjects</a>@endif
            @if($isClassTeacher)<a href="#students"><span>♙</span> My students</a>@endif
            @if($isClassTeacher || in_array($staff->role,['ict','principal','vice_principal','admin'],true))
                <a href="#report-cards"><span>▤</span> Report cards</a>
            @endif
            @if(in_array($staff->role,['ict','principal','vice_principal','admin'],true))
                <a href="#cbt-control"><span>✓</span> CBT control</a>
            @endif
            <a href="#account"><span>⚿</span> Account security</a>
        </nav>
        <a class="role-side-link" href="{{ route('home') }}" target="_blank">View school website</a>
        <form method="post" action="{{ route('staff.logout') }}">@csrf<button type="submit" class="role-logout">Sign out</button></form>
    </aside>
    <section class="role-main">
        <header class="role-header">
            <div><p>{{ $staff->title ?: ucfirst(str_replace('_',' ',$staff->role)) }}</p><h1>Welcome, {{ $staff->name }}</h1></div>
            <div class="role-identity"><strong>{{ $isClassTeacher ? $classTeacherClasses->count().' exact wings' : $classes->count().' classes' }}</strong><small>{{ $subjects->count() }} assigned subjects</small></div>
        </header>
        @if(session('success'))
            <div class="workflow-alert success" role="status" aria-live="polite"><strong>Completed</strong><span>{{ session('success') }}</span></div>
        @endif
        @if($errors->any())
            <div class="workflow-alert error" role="alert" aria-live="assertive"><strong>Submission needs attention</strong><span>{{ $errors->first() }}</span></div>
        @endif
        @if($isClassTeacher)
        <section class="portal-overview" aria-label="Class teacher overview">
            <div><span>Assigned exact wings</span><strong>{{ $classTeacherClasses->count() }}</strong><small>Only administrator-assigned wings</small></div>
            <div><span>Active students</span><strong>{{ $assignedStudentCount ?? 0 }}</strong><small>Across assigned classes</small></div>
            <div><span>Role</span><strong>{{ $isSubjectTeacher ? 'Subject & Class Teacher' : 'Class Teacher' }}</strong><small>Academic class oversight</small></div>
        </section>
        <section class="role-section">
            <div class="role-section-heading"><div><p>My classes</p><h2>Assigned class overview</h2></div></div>
            <div class="child-grid">
            @forelse($classTeacherClasses as $class)
                <article class="child-card"><div class="child-avatar">{{ strtoupper(substr($class->name,0,1)) }}</div><div><span>{{ $class->stage }}</span><h2>{{ $class->name }}{{ $class->wing ? ' · '.$class->wing : '' }}</h2><p>{{ $class->students_count }} active students</p></div></article>
            @empty
                <div class="role-empty"><strong>No class assigned</strong><p>Ask the administrator to assign you to a class level.</p></div>
            @endforelse
            </div>
        </section>
        @endif
        @if(in_array($staff->role,['ict','principal','vice_principal','admin'],true))
        <section id="cbt-control" class="role-section">
            <div class="role-section-heading"><div><p>CBT operations</p><h2>Assessments and question bank</h2></div><span class="count-badge">{{ $cbtExams->count() }} assessments</span></div>
            <form method="post" action="{{ route('staff.cbt.exams.store') }}" class="role-form cbt-create-form">
                @csrf
                <label>Assessment title<input name="title" required></label>
                <label>Assessment type<select name="kind"><option value="test">Mid-term test — 20 marks</option><option value="exam">Terminal exam — 30 CBT marks</option></select></label>
                <label>Exact class<select name="school_class_id" required>@foreach($classes as $class)<option value="{{ $class->id }}">{{ $class->name }} {{ $class->wing }}</option>@endforeach</select></label>
                <label>Subject<select name="subject_id" required>@foreach($subjects as $subject)<option value="{{ $subject->id }}">{{ $subject->name }}</option>@endforeach</select></label>
                <label>Term<select name="term_id" required>@foreach($terms as $term)<option value="{{ $term->id }}">{{ $term->session }} {{ $term->term }}</option>@endforeach</select></label>
                <label>Question count<input type="number" name="objective_count" value="40" min="1" required></label>
                <label>Duration minutes<input type="number" name="duration_minutes" value="60" min="5" required></label>
                <label>Starts at (optional)<input type="datetime-local" name="starts_at"></label>
                <label>Ends at (optional)<input type="datetime-local" name="ends_at"></label>
                <button type="submit">Create CBT assessment</button>
            </form>
            <div class="cbt-table-wrap">
                <table><thead><tr><th>Assessment</th><th>Class</th><th>Subject</th><th>Status</th><th>Questions</th><th>Actions</th></tr></thead><tbody>
                @forelse($cbtExams as $exam)
                    <tr>
                        <td>{{ $exam->title }}<small>{{ ucfirst($exam->kind) }} · {{ $exam->duration_minutes }} min</small></td>
                        <td>{{ $exam->schoolClass?->name }} {{ $exam->schoolClass?->wing }}</td>
                        <td>{{ $exam->subject?->name }}</td>
                        <td><span class="status-pill {{ $exam->is_published?'published':'draft' }}">{{ $exam->is_published?'Published':'Draft' }}</span></td>
                        <td><strong>{{ $exam->questions->where('is_active',true)->count() }}</strong><small>Active · {{ $exam->objective_count }} required</small></td>
                        <td class="crud-actions">
                            @if(!$exam->is_published)
                                <details><summary>Add question</summary>
                                    <form method="post" action="{{ route('staff.cbt.exams.questions.store',$exam) }}" class="crud-edit">
                                        @csrf
                                        <textarea name="question" required placeholder="Question"></textarea>
                                        <input name="option_a" required placeholder="Option A">
                                        <input name="option_b" required placeholder="Option B">
                                        <input name="option_c" required placeholder="Option C">
                                        <input name="option_d" required placeholder="Option D">
                                        <select name="correct_option" required><option value="">Correct option</option><option>A</option><option>B</option><option>C</option><option>D</option></select>
                                        <input type="number" name="mark" value="1" min="1" max="5" placeholder="Mark">
                                        <button type="submit">Add question</button>
                                    </form>
                                </details>
                            @else
                                <small>Hide CBT to edit questions</small>
                            @endif
                            @foreach($exam->questions as $question)
                                @if(!$exam->is_published)
                                    <form method="post" action="{{ route('staff.cbt.exams.questions.delete',[$exam,$question]) }}" onsubmit="return confirm('Delete this question?')">@csrf @method('DELETE')<button type="submit" class="danger-button">Delete: {{ \Illuminate\Support\Str::limit($question->question,28) }}</button></form>
                                @endif
                            @endforeach
                            <form method="post" action="{{ route('staff.cbt.exams.publish',$exam) }}">@csrf<button type="submit">{{ $exam->is_published?'Hide CBT':'Publish CBT' }}</button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">No CBT assessments are available.</td></tr>
                @endforelse
                </tbody></table>
            </div>
        </section>
        @endif
        @if($isClassTeacher)
        <section id="term-course-setup" class="role-section">
            <div class="role-section-heading"><div><p>Term course setup</p><h2>Select subjects for this class and term</h2></div></div>
            <p class="role-help-text">Set subjects once at the start of each term. Only subjects assigned to this exact class wing are displayed. Junior subjects are normally General; Senior subjects may be separated by General, Science, Art, or Commercial.</p>
            @foreach($classTeacherClasses as $class)
                @foreach($terms as $term)
                    @php
                        $levelSubjectIds=Illuminate\Support\Facades\DB::table('class_subject')
                            ->where('school_class_id',$class->id)
                            ->pluck('subject_id');
                        $levelSubjects=\App\Models\Subject::whereIn('id',$levelSubjectIds)
                            ->where('is_active',true)
                            ->orderBy('name')
                            ->get();
                        $generalIds=$classTermSubjects[$class->id.'|'.$term->id.'|General'] ?? [];
                    @endphp
                    @foreach(['General','Science','Art','Commercial'] as $department)
                    @php $selectedIds=$classTermSubjects[$class->id.'|'.$term->id.'|'.$department] ?? []; @endphp
                    <form method="post" action="{{ route('staff.cbt.class-term-subjects.save',[$class,$term]) }}" class="course-setup-panel">
                        @csrf
                        <input type="hidden" name="department" value="{{ $department }}">
                        <div class="course-setup-heading">
                            <div><span>{{ $department }} subjects</span><strong>{{ $class->name }} {{ $class->wing ? $class->wing.' Wing' : '' }} · {{ $term->session }} {{ $term->term }}</strong></div>
                            <label><input type="checkbox" name="apply_all_wings" value="1"> Apply general subjects to all wings</label>
                        </div>
                        <div class="course-departments">
                            @foreach($levelSubjects as $subject)
                                <label><input type="checkbox" name="subject_ids[]" value="{{ $subject->id }}" {{ in_array($subject->id,$selectedIds,true)?'checked':'' }}> {{ $subject->name }}</label>
                            @endforeach
                        </div>
                        <button type="submit">Save {{ $department }} subjects for this term</button>
                    </form>
                    @endforeach
                @endforeach
            @endforeach
        </section>
        @endif
        @if($isClassTeacher || in_array($staff->role,['ict','principal','vice_principal','admin'],true))
        <section id="report-cards" class="role-section">
            <div class="role-section-heading"><div><p>Academic review</p><h2>Student report cards</h2></div><span class="count-badge">{{ $reportCards->count() }} cards</span></div>
            <p class="role-help-text">{{ $isClassTeacher ? 'Review report cards only for your assigned exact wing.' : 'Review draft and released report cards before approving parent visibility.' }}</p>
            @php
                $draftCount=$reportCards->where('review_status','draft')->count();
                $submittedCount=$reportCards->where('review_status','class_teacher_saved')->count();
                $reviewedCount=$reportCards->where('review_status','principal_reviewed')->count();
                $releasedCount=$reportCards->where('status','released')->count();
            @endphp
            <div class="report-workflow-summary" aria-label="Report-card workflow summary">
                <div><span>Draft</span><strong>{{ $draftCount }}</strong><small>Not submitted</small></div>
                <div><span>Submitted</span><strong>{{ $submittedCount }}</strong><small>Awaiting review</small></div>
                <div><span>Reviewed</span><strong>{{ $reviewedCount }}</strong><small>Approved for release</small></div>
                <div><span>Released</span><strong>{{ $releasedCount }}</strong><small>Visible to parents</small></div>
            </div>
            @if($isClassTeacher)
                @php
                    $classSaveGroups=$reportCards->where('review_status','draft')
                        ->groupBy(fn($card)=>$card->student->school_class_id.'|'.$card->term_id);
                @endphp
                @foreach($classSaveGroups as $key=>$cards)
                    @php [$classId,$termId]=explode('|',$key); $groupClass=$cards->first()->student->schoolClass; $groupTerm=$cards->first()->term; @endphp
                    @php
                        $groupIssues=[];
                        foreach($cards as $groupCard){
                            $groupProgress=$reportCardProgress[$groupCard->id] ?? ['missing'=>[],'percent'=>0];
                            if(!$groupCard->form_master_comment) $groupIssues[$groupCard->student->name][]='Class-teacher comment';
                            if(count($groupProgress['missing'])) $groupIssues[$groupCard->student->name]=array_merge($groupIssues[$groupCard->student->name] ?? [],array_map(fn($subject)=>$subject.' marks',$groupProgress['missing']));
                            if($groupCard->kind!== 'mid-term'){
                                $attendance=$groupCard->attendance ?? [];
                                $opened=(int)($attendance['times_school_opened'] ?? $groupCard->term->times_school_opened ?? 0);
                                $present=(int)($attendance['times_present'] ?? 0);
                                if($opened<=0 || $present>$opened) $groupIssues[$groupCard->student->name][]='Valid attendance';
                                if(!$groupCard->promoted_to) $groupIssues[$groupCard->student->name][]='Promotion class';
                                $validRatings=count(array_filter($groupCard->ratings ?? [],fn($value)=>is_numeric($value)&&$value>=1&&$value<=5));
                                if($validRatings<4) $groupIssues[$groupCard->student->name][]='All affective ratings';
                            }
                        }
                        $groupReady=count($groupIssues)==0;
                        $readyCards=$cards->filter(function($card) use ($groupIssues){
                            return !isset($groupIssues[$card->student->name]);
                        })->values();
                    @endphp
                    <div class="submission-panel {{ $readyCards->count()?'ready':'incomplete' }}" role="{{ $readyCards->count()?'status':'alert' }}">
                        <div class="submission-panel-heading">
                            <div><span>{{ $readyCards->count()?'Select cards for principal':'Submission incomplete' }}</span><strong>{{ $groupClass->name }} {{ $groupClass->wing }} · {{ $groupTerm->session }} {{ $groupTerm->term }}</strong></div>
                            <span class="submission-count">{{ $cards->count() }} card(s)</span>
                        </div>
                        <p>Select only the students whose report cards are complete and ready for principal review.</p>
                        <form method="post" action="{{ route('staff.cbt.report-cards.save-class',[$classId,$termId]) }}" onsubmit="return confirm('Submit the selected report cards to the principal?')">
                            @csrf
                            <div class="report-card-selection" aria-label="Select report cards for principal review">
                                @foreach($cards as $selectCard)
                                    @php $isReady=!isset($groupIssues[$selectCard->student->name]); @endphp
                                    <label class="{{ $isReady?'selection-ready':'selection-incomplete' }}">
                                        <input type="checkbox" name="card_ids[]" value="{{ $selectCard->id }}" {{ $isReady?'checked':'' }} {{ $isReady?'':'disabled' }}>
                                        <span><strong>{{ $selectCard->student->name }}</strong><small>{{ ucfirst(str_replace('-',' ', $selectCard->kind)) }} · {{ $isReady?'Ready':'Incomplete' }}</small></span>
                                    </label>
                                @endforeach
                            </div>
                            @if($groupIssues)
                                <ul class="submission-incomplete-list">
                                    @foreach($groupIssues as $studentName=>$issues)
                                        <li><strong>{{ $studentName }}</strong>: {{ implode(', ',array_unique($issues)) }}</li>
                                    @endforeach
                                </ul>
                            @endif
                            <button type="submit" {{ $readyCards->count()?null:'disabled' }}>{{ $readyCards->count()? 'Save selected cards for principal':'No complete cards available' }}</button>
                        </form>
                    </div>
                @endforeach
            @endif
            @if(in_array($staff->role,['principal','vice_principal','admin','ict'],true))
                @php
                    $reviewGroups=$reportCards->where('review_status','class_teacher_saved')
                        ->groupBy(fn($card)=>$card->student->school_class_id.'|'.$card->term_id);
                @endphp
                @foreach($reviewGroups as $key=>$cards)
                    @php [$classId,$termId]=explode('|',$key); $groupClass=$cards->first()->student->schoolClass; $groupTerm=$cards->first()->term; @endphp
                    <form method="post" action="{{ route('staff.cbt.report-cards.review-class',[$classId,$termId]) }}" class="role-section-heading" onsubmit="return confirm('Mark all {{ $cards->count() }} submitted report cards for {{ $groupClass->name }} {{ $groupClass->wing }} as reviewed?')">
                        @csrf
                        <button type="submit">Review all {{ $cards->count() }} submitted cards — {{ $groupClass->name }} {{ $groupClass->wing }} · {{ $groupTerm->session }} {{ $groupTerm->term }}</button>
                    </form>
                @endforeach
            @endif
            <div class="cbt-table-wrap">
                <table><thead><tr><th>Student</th><th>Class</th><th>Term</th><th>Subject progress</th><th>Review status</th><th>Actions</th></tr></thead><tbody>
                @forelse($reportCards as $card)
                    @php
                        $progress=$reportCardProgress[$card->id] ?? ['completed'=>0,'total'=>0,'percent'=>0,'missing'=>[]];
                        $cardIssues=[];
                        if(!$card->form_master_comment) $cardIssues[]='Class-teacher comment';
                        if(count($progress['missing'])) $cardIssues=array_merge($cardIssues,array_map(fn($subject)=>$subject.' marks',$progress['missing']));
                        if($card->kind!== 'mid-term'){
                            $attendance=$card->attendance ?? [];
                            $opened=(int)($attendance['times_school_opened'] ?? $card->term->times_school_opened ?? 0);
                            $present=(int)($attendance['times_present'] ?? 0);
                            if($opened<=0 || $present>$opened) $cardIssues[]='Attendance';
                            if(!$card->promoted_to) $cardIssues[]='Promotion';
                            $validRatings=count(array_filter($card->ratings ?? [],fn($value)=>is_numeric($value)&&$value>=1&&$value<=5));
                            if($validRatings<4) $cardIssues[]='Affective ratings';
                        }
                    @endphp
                    <tr>
                        <td>{{ $card->student->name }}<small>{{ $card->student->student_id }}</small></td>
                        <td>{{ $card->student->schoolClass?->name }} {{ $card->student->schoolClass?->wing }}</td>
                        <td>{{ $card->term->session }} · {{ $card->term->term }}</td>
                        <td>
                            <strong>{{ $progress['completed'] }} / {{ $progress['total'] }} subjects</strong>
                            <small>{{ $progress['percent'] }}% complete</small>
                            @if(count($progress['missing']))<small>Missing: {{ implode(', ',array_slice($progress['missing'],0,3)) }}</small>@endif
                        </td>
                        <td>
                            @if($card->review_status==='draft')
                                <span class="status-pill draft">Draft · Not submitted</span>
                            @elseif($card->review_status==='class_teacher_saved')
                                <span class="status-pill submitted">Saved · Awaiting principal</span>
                            @elseif($card->review_status==='principal_reviewed')
                                <span class="status-pill published">Reviewed · Ready for release</span>
                            @endif
                        </td>
                        <td class="crud-actions">
                            <a class="role-side-link" href="{{ route('staff.cbt.report-cards.preview',$card) }}">Preview</a>
                            @if($isClassTeacher)
                                <form method="post" action="{{ route('staff.cbt.report-cards.generate-comment',$card) }}">@csrf<button type="submit">Suggest comment</button></form>
                                @if($card->review_status==='draft')
                                    @if(count($cardIssues)===0)
                                        <form method="post" action="{{ route('staff.cbt.report-cards.class-teacher-save',$card) }}" onsubmit="return confirm('Submit this report card to the principal?')">@csrf<button type="submit">Save for principal</button></form>
                                    @else
                                        <button type="button" class="blocked-action" disabled title="Complete: {{ implode(', ',array_unique($cardIssues)) }}">Save blocked — incomplete</button>
                                        <small class="card-alert-message">Needs: {{ implode(', ',array_unique(array_slice($cardIssues,0,4))) }}</small>
                                    @endif
                                @elseif($card->review_status==='class_teacher_saved')
                                    <span class="submitted-message">Saved and sent to principal</span>
                                @endif
                            @endif
                            <details><summary>Details</summary>
                                <form method="post" action="{{ route('staff.cbt.report-cards.details',$card) }}" class="crud-edit">
                                    @csrf @method('PUT')
                                    <input type="number" name="times_present" min="0" value="{{ $card->attendance['times_present'] ?? 0 }}" placeholder="Days present">
                                    <input type="number" name="times_school_opened" min="0" value="{{ $card->attendance['times_school_opened'] ?? $card->term->times_school_opened }}" placeholder="Days opened">
                                    <input name="promoted_to" value="{{ $card->promoted_to }}" placeholder="Promoted to">
                                    <textarea name="form_master_comment" rows="3" placeholder="Class teacher comment">{{ $card->form_master_comment }}</textarea>
                                    @if(in_array($staff->role,['ict','principal','vice_principal','admin'],true))
                                        <textarea name="principal_comment" rows="3" placeholder="Principal comment">{{ $card->principal_comment }}</textarea>
                                    @endif
                                    <label>Punctuality <input type="number" name="affective_ratings[punctuality]" min="1" max="5" value="{{ $card->ratings['punctuality'] ?? '' }}" placeholder="1-5"></label>
                                    <label>Neatness <input type="number" name="affective_ratings[neatness]" min="1" max="5" value="{{ $card->ratings['neatness'] ?? '' }}" placeholder="1-5"></label>
                                    <label>Politeness <input type="number" name="affective_ratings[politeness]" min="1" max="5" value="{{ $card->ratings['politeness'] ?? '' }}" placeholder="1-5"></label>
                                    <label>Class participation <input type="number" name="affective_ratings[class_participation]" min="1" max="5" value="{{ $card->ratings['class_participation'] ?? '' }}" placeholder="1-5"></label>
                                    <button type="submit">Save details</button>
                                </form>
                            </details>
                            @if(in_array($staff->role,['ict','principal','vice_principal','admin'],true) && $card->review_status==='class_teacher_saved')
                                <form method="post" action="{{ route('staff.cbt.report-cards.principal-review',$card) }}">@csrf<button type="submit">Review complete</button></form>
                            @endif
                            @if(in_array($staff->role,['ict','principal','vice_principal','admin'],true))
                                @if($card->status==='draft')
                                    @if($card->review_status==='principal_reviewed')
                                        <form method="post" action="{{ route('staff.cbt.report-cards.release',$card) }}">@csrf<button type="submit">Release to parent</button></form>
                                    @else
                                        <span class="role-help-text">Awaiting principal review</span>
                                    @endif
                                @else
                                    <form method="post" action="{{ route('staff.cbt.report-cards.retract',$card) }}" onsubmit="return confirm('Withdraw this report card from parent view?')">@csrf<button type="submit" class="danger-button">Retract</button></form>
                                @endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">No report cards are available for review.</td></tr>
                @endforelse
                </tbody></table>
            </div>
        </section>
        @endif
        @if($isSubjectTeacher)
        <section class="role-section subject-assignments-section">
            <div class="role-section-heading"><div><p>Subject-teacher responsibilities</p><h2>What I teach</h2></div></div>
            <div class="role-work-grid">
                @forelse($levelSubjectAssignments as $level=>$assignedSubjects)
                    @php $levelParts=explode('|',$level); @endphp
                    <article class="role-work-card">
                        <div class="role-work-card-heading">
                            <span>{{ $levelParts[0] ?? 'School level' }}</span>
                            <strong>{{ $levelParts[1] ?? 'Class' }}{{ isset($levelParts[2]) && $levelParts[2] ? ' · '.$levelParts[2].' Wing' : '' }}</strong>
                        </div>
                        <div class="role-subject-chips">
                            @foreach($assignedSubjects as $subject)<span>{{ $subject['name'] }}</span>@endforeach
                        </div>
                        <small>Subject assignment</small>
                    </article>
                @empty
                    <div class="role-empty"><strong>No subject assignments</strong><p>Ask the administrator to assign your subject and class level.</p></div>
                @endforelse
            </div>
        </section>
        @endif
        @if($isClassTeacher)
        <section id="students" class="role-section">
            <div class="role-section-heading"><div><p>Exact-wing student records</p><h2>Register and edit students</h2></div></div>
            <form method="post" action="{{ route('staff.cbt.students.store') }}" enctype="multipart/form-data" class="role-form">
                @csrf
                <label>Full name<input name="name" required></label>
                <label>My class
                    <select name="school_class_id" required>
                        @foreach($classTeacherClasses as $class)<option value="{{ $class->id }}">{{ $class->name }} {{ $class->wing ? $class->wing.' Wing' : '' }}</option>@endforeach
                    </select>
                </label>
                <label>Gender<select name="gender"><option value="">Select</option><option>Male</option><option>Female</option></select></label>
                <label>Department / Programme<select name="department"><option value="">General</option><option>Science</option><option>Art</option><option>Commercial</option></select></label>
                <label>Date of birth<input type="date" name="date_of_birth"></label>
                <label>Passport photo (optional)<input type="file" name="passport_photo" accept="image/png,image/jpeg,image/webp"></label>
                <button type="submit">Create student ID</button>
            </form>
            <div class="cbt-table-wrap">
                <table><thead><tr><th>Student</th><th>Student ID</th><th>Class / Wing</th><th>Status</th><th>Actions</th></tr></thead><tbody>
                @forelse($managedStudents as $student)
                    <tr><td>{{ $student->name }}</td><td><strong>{{ $student->student_id }}</strong></td><td>{{ $student->schoolClass?->name }} {{ $student->schoolClass?->wing }}</td><td>{{ $student->is_active?'Active':'Inactive' }}</td><td>
                        <details><summary>Edit</summary><form method="post" action="{{ route('staff.cbt.students.update',$student) }}" enctype="multipart/form-data" class="crud-edit">@csrf @method('PUT')<input name="name" value="{{ $student->name }}" required><select name="school_class_id">@foreach($classTeacherClasses as $class)<option value="{{ $class->id }}" @selected($student->school_class_id==$class->id)>{{ $class->name }} {{ $class->wing }}</option>@endforeach</select><select name="gender"><option value="">Gender</option><option @selected($student->gender=='Male')>Male</option><option @selected($student->gender=='Female')>Female</option></select><select name="department"><option value="">General</option><option @selected($student->department=='Science')>Science</option><option @selected($student->department=='Art')>Art</option><option @selected($student->department=='Commercial')>Commercial</option></select><input type="date" name="date_of_birth" value="{{ $student->date_of_birth?->format('Y-m-d') }}"><label><input type="checkbox" name="is_active" value="1" @checked($student->is_active)> Active</label><label>Passport photo (optional)<input type="file" name="passport_photo" accept="image/png,image/jpeg,image/webp"></label><button type="submit">Update student</button></form></details>
                    </td></tr>
                @empty
                    <tr><td colspan="5">No students are currently registered in your assigned wings.</td></tr>
                @endforelse
                </tbody></table>
            </div>
        </section>
        @endif
        @if(session('success'))<div class="success" role="status">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="form-error" role="alert">{{ $errors->first() }}</div>@endif

        <section id="mark-sheets" class="role-section">
            <div class="role-section-heading"><div><p>Academic work</p><h2>Open a mark sheet</h2></div><span class="count-badge">{{ $terms->count() }} terms</span></div>
            @if($isSubjectTeacher)
                <h3>My subject mark sheets</h3>
                <p class="role-help-text">Choose only a subject assigned to you. These sheets are for subject marks and saving test/exam entries.</p>
                <form id="subject-sheet-filter" class="role-form sheet-filter">
                    <label>Assigned class level
                        <select id="subject-sheet-class">
                            @forelse($subjectAssignmentClasses as $class)<option value="{{ $class->id }}" data-level="{{ $class->stage }}|{{ $class->name }}">{{ $class->name }} — all wings</option>@empty<option value="">No assigned classes</option>@endforelse
                        </select>
                    </label>
                    <label>Assigned subject
                        <select id="subject-sheet-subject">
                            @forelse($subjectAssignmentSubjects as $subject)<option value="{{ $subject->id }}">{{ $subject->name }} — {{ $subject->stage }}</option>@empty<option value="">No assigned subjects</option>@endforelse
                        </select>
                    </label>
                    <label>Term
                        <select id="subject-sheet-term">@forelse($terms as $term)<option value="{{ $term->id }}">{{ $term->session }} {{ $term->term }}</option>@empty<option value="">No terms available</option>@endforelse</select>
                    </label>
                    <button type="button" id="open-subject-sheet" {{ $subjectAssignmentClasses->isEmpty() || $subjectAssignmentSubjects->isEmpty() || $terms->isEmpty() ? 'disabled' : '' }}>Open subject sheet <span aria-hidden="true">→</span></button>
                </form>
            @endif
            @if($isClassTeacher)
                <h3>My class-wing records</h3>
                <p class="role-help-text">Choose your exact assigned wing. These sheets are read-only class records and contain the subjects for this wing.</p>
                <form id="class-sheet-filter" class="role-form sheet-filter">
                    <label>My exact wing
                        <select id="class-sheet-class">
                            @foreach($classTeacherClasses as $class)<option value="{{ $class->id }}" data-level="{{ $class->stage }}|{{ $class->name }}|{{ $class->wing }}">{{ $class->name }} — {{ $class->wing }} Wing</option>@endforeach
                        </select>
                    </label>
                    <label>Wing subject
                        <select id="class-sheet-subject"></select>
                    </label>
                    <label>Term
                        <select id="class-sheet-term">@forelse($terms as $term)<option value="{{ $term->id }}">{{ $term->session }} {{ $term->term }}</option>@empty<option value="">No terms available</option>@endforelse</select>
                    </label>
                    <button type="button" id="open-class-sheet" {{ $classTeacherClasses->isEmpty() || $terms->isEmpty() ? 'disabled' : '' }}>Open read-only sheet <span aria-hidden="true">→</span></button>
                </form>
            @endif
        </section>

        <section id="account" class="role-section">
            <div class="role-section-heading"><div><p>Report-card identity</p><h2>Upload my signature</h2></div></div>
            <form method="post" action="{{ route('staff.cbt.signature') }}" enctype="multipart/form-data" class="signature-upload-form">
                @csrf
                <div class="signature-preview">
                    @if($staff->photo)<img src="{{ asset($staff->photo) }}" alt="{{ $staff->name }} signature">@else<span>No signature uploaded</span>@endif
                </div>
                <label>Signature image (PNG, JPG or WEBP)
                    <input type="file" name="signature" accept="image/png,image/jpeg,image/webp" required>
                </label>
                <button type="submit">Upload signature</button>
            </form>
            <div class="role-section-heading" style="margin-top:24px"><div><p>Security</p><h2>Change my password</h2></div></div>
            <form method="post" action="{{ route('staff.cbt.password') }}" class="role-form">
                @csrf
                <label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
                <label>New password<input type="password" name="password" minlength="8" autocomplete="new-password" required></label>
                <label>Confirm new password<input type="password" name="password_confirmation" minlength="8" autocomplete="new-password" required></label>
                <button type="submit">Update password</button>
            </form>
        </section>
    </section>
</main>
<script>
var subjectAssignmentMap = @json($subjectAssignmentMap);
var classViewSubjectMap = @json($classViewSubjectMap);

var subjectSheetClass = document.getElementById('subject-sheet-class');
var subjectSheetSubject = document.getElementById('subject-sheet-subject');
function updateSubjectSheetSubjects(){
    if(!subjectSheetClass || !subjectSheetSubject) return;
    var selected = subjectSheetClass.options[subjectSheetClass.selectedIndex];
    if(!selected) return;
    var level = selected.dataset.level || '';
    var subjects = subjectAssignmentMap[level] || [];
    subjectSheetSubject.innerHTML = '';
    subjects.forEach(function(subject){
        var option = document.createElement('option');
        option.value = subject.id;
        option.textContent = subject.name+' — '+subject.stage;
        subjectSheetSubject.appendChild(option);
    });
    if(subjects.length===0){
        var option = document.createElement('option');
        option.value = '';
        option.textContent = 'No subject assigned to this level';
        subjectSheetSubject.appendChild(option);
    }
}
subjectSheetClass?.addEventListener('change',updateSubjectSheetSubjects);
updateSubjectSheetSubjects();
document.getElementById('open-subject-sheet')?.addEventListener('click',function(){
    var c=subjectSheetClass?.value;
    var s=subjectSheetSubject?.value;
    var t=document.getElementById('subject-sheet-term')?.value;
    if(c && s && t) location.href='/staff/cbt/sheet/'+c+'/'+s+'?term_id='+t;
});

var classSheetClass = document.getElementById('class-sheet-class');
var classSheetSubject = document.getElementById('class-sheet-subject');
function updateClassSheetSubjects(){
    if(!classSheetClass || !classSheetSubject) return;
    var selected = classSheetClass.options[classSheetClass.selectedIndex];
    if(!selected) return;
    var level = selected.dataset.level || '';
    var subjects = classViewSubjectMap[level] || [];
    classSheetSubject.innerHTML = '';
    subjects.forEach(function(subject){
        var option = document.createElement('option');
        option.value = subject.id;
        option.textContent = subject.name+' — '+subject.stage;
        classSheetSubject.appendChild(option);
    });
    if(subjects.length===0){
        var option = document.createElement('option');
        option.value = '';
        option.textContent = 'No subjects available';
        classSheetSubject.appendChild(option);
    }
}
classSheetClass?.addEventListener('change',updateClassSheetSubjects);
updateClassSheetSubjects();
document.getElementById('open-class-sheet')?.addEventListener('click',function(){
    var c=classSheetClass?.value;
    var s=classSheetSubject?.value;
    var t=document.getElementById('class-sheet-term')?.value;
    if(c && s && t) location.href='/staff/cbt/sheet/'+c+'/'+s+'?term_id='+t;
});
</script>
</body>
</html>

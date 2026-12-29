<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>CBT Administration - {{ $settings['school_name'] ?? 'Enviable Heritage' }}</title>
    @vite(['resources/css/app.css','resources/js/app.jsx'])
</head>
<body class="cbt-app cbt-admin">
<main class="cbt-shell">
    <aside class="cbt-sidebar">
        <div class="cbt-brand cbt-sidebar-brand">
            <img src="{{ $settings['logo'] ?? '/images/enviable-heritage-logo.jfif' }}" alt="School crest">
            <div><strong>{{ $settings['school_name'] ?? 'Enviable Heritage College' }}</strong><small>CBT Administration</small></div>
        </div>
        <nav aria-label="CBT administration">
            <a href="#overview"><span class="nav-icon" aria-hidden="true">⌂</span><span>Overview</span></a>
            <a href="#classes" data-academic-link="classes"><span class="nav-icon" aria-hidden="true">▦</span><span>Classes & Wings</span></a>
            <a href="#subjects" data-academic-link="subjects"><span class="nav-icon" aria-hidden="true">◆</span><span>Subjects</span></a>
            <a href="#terms" data-academic-link="terms"><span class="nav-icon" aria-hidden="true">◷</span><span>Terms</span></a>
            <a href="#students" data-academic-link="students"><span class="nav-icon" aria-hidden="true">♙</span><span>Students</span></a>
            <a href="#staff"><span class="nav-icon" aria-hidden="true">♟</span><span>Staff Accounts</span></a>
            <a href="#exams"><span class="nav-icon" aria-hidden="true">✓</span><span>CBT Tests & Exams</span></a>
            <a href="#cards"><span class="nav-icon" aria-hidden="true">▤</span><span>Report Cards</span></a>
            <a href="#attempts"><span class="nav-icon" aria-hidden="true">↻</span><span>Exam Recovery</span></a>
            <a href="#account"><span class="nav-icon" aria-hidden="true">⚿</span><span>Account Security</span></a>
        </nav>
        <a class="cbt-side-link" href="{{ route('manager.dashboard') }}">Website Manager</a>
        <a class="cbt-side-link" href="{{ route('home') }}" target="_blank">View Website</a>
        <form method="post" action="{{ route('cbt.admin.logout') }}">@csrf<button type="submit" class="cbt-logout">Sign out</button></form>
    </aside>
    <section class="cbt-main">
        <header class="cbt-header" id="overview">
            <div><p>CBT control centre</p><h1>Administration Dashboard</h1></div>
            <a href="{{ route('student.login') }}" target="_blank">Student Login</a>
        </header>
        @if(session('success'))<div class="success" role="status">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="form-error" role="alert">{{ $errors->first() }}</div>@endif
        <div class="cbt-stats">
            <div><strong>{{ $classes->count() }}</strong><span>Classes</span></div>
            <div><strong>{{ $subjects->count() }}</strong><span>Subjects</span></div>
            <div><strong>{{ $students->count() }}</strong><span>Recent students</span></div>
            <div><strong>{{ $exams->count() }}</strong><span>CBT activities</span></div>
            <div><strong>{{ $activeStaff }}</strong><span>Active staff</span></div>
            <div><strong>{{ $publishedExams }}</strong><span>Published CBT</span></div>
            <div><strong>{{ $releasedCards }}</strong><span>Released cards</span></div>
        </div>

        <nav class="academic-nav" aria-label="Academic setup navigation">
            <a href="#classes" data-academic-link="classes" class="active"><span class="academic-icon" aria-hidden="true">▦</span><span><strong>Classes</strong><small>Add or view wings</small></span></a>
            <a href="#subjects" data-academic-link="subjects"><span class="academic-icon" aria-hidden="true">◆</span><span><strong>Subjects</strong><small>Build subject list</small></span></a>
            <a href="#terms" data-academic-link="terms"><span class="academic-icon" aria-hidden="true">◷</span><span><strong>Terms</strong><small>Session & term dates</small></span></a>
            <a href="#students" data-academic-link="students"><span class="academic-icon" aria-hidden="true">♙</span><span><strong>Students</strong><small>Register & IDs</small></span></a>
        </nav>

        <section id="classes" data-academic-section="classes" class="cbt-panel">
            <div class="panel-heading"><p><span class="section-icon" aria-hidden="true">▦</span> Academic setup</p><h2>Classes and wings</h2></div>
            <form method="post" action="{{ route('cbt.admin.classes.store') }}" class="cbt-form-grid">
                @csrf
                <label>Class name<input name="name" placeholder="JSS 1 or JSS 1A" required></label>
                <label>Wing<input name="wing" placeholder="A"></label>
                <label>Stage<select name="stage" required><option>Creche</option><option>Nursery</option><option>Primary</option><option>Junior Secondary</option><option>Senior Secondary</option></select></label>
                <label>Department<input name="department" placeholder="Arts or Commercial"></label>
                <label>Class teacher<select name="class_teacher_id"><option value="">Not assigned</option>@foreach($classTeachers as $teacher)<option value="{{ $teacher->id }}">{{ $teacher->name }}</option>@endforeach</select></label>
                <button type="submit">Add class</button>
            </form>
            <div class="assignment-panel class-teacher-panel">
                <h3>Assign a class teacher</h3>
                <p>Use this separately from subject assignments. Select the exact class wing for that class teacher.</p>
                <form method="post" action="{{ route('cbt.admin.class-teachers.store') }}" class="cbt-form-grid">
                    @csrf
                    <label>Class level
                        <select name="school_class_id" required>
                            <option value="">Select class level</option>
                            @foreach($classes as $class)<option value="{{ $class->id }}">{{ $class->name }} {{ $class->wing ? $class->wing.' Wing' : '' }} — {{ $class->stage }}</option>@endforeach
                        </select>
                    </label>
                    <label>Class teacher
                        <select name="staff_user_id" required>
                            <option value="">Select staff</option>
                            @foreach($classTeachers as $teacher)<option value="{{ $teacher->id }}">{{ $teacher->name }} — {{ $teacher->title ?: ucfirst(str_replace('_',' ',$teacher->role)) }}</option>@endforeach
                        </select>
                    </label>
                    <button type="submit">Assign to this wing</button>
                </form>
                <div class="assignment-list">
                    @forelse($classTeacherAssignments as $assignment)
                        <div class="assignment-row">
                            <span><strong>{{ $assignment->teacher_name }}</strong><small>Class Teacher · {{ $assignment->stage }} {{ $assignment->class_name }} · Wings {{ $assignment->wing }}</small></span>
                            <div class="crud-actions">
                                <details><summary>Update</summary><form method="post" action="{{ route('cbt.admin.class-teachers.update',$assignment->class) }}" class="crud-edit">@csrf @method('PUT')<select name="staff_user_id" required>@foreach($classTeachers as $teacher)<option value="{{ $teacher->id }}" @selected($assignment->class->class_teacher_id==$teacher->id)>{{ $teacher->name }} — {{ $teacher->title ?: ucfirst(str_replace('_',' ',$teacher->role)) }}</option>@endforeach</select><button type="submit">Save teacher</button></form></details>
                                <form method="post" action="{{ route('cbt.admin.class-teachers.delete',$assignment->class) }}" onsubmit="return confirm('Remove this exact-wing class-teacher assignment?')">@csrf @method('DELETE')<button type="submit" class="danger-button">Remove</button></form>
                            </div>
                        </div>
                    @empty
                        <p>No class-teacher assignments yet.</p>
                    @endforelse
                </div>
            </div>
            <div class="cbt-table-wrap">
                <table><thead><tr><th>Class / Wing</th><th>Stage</th><th>Department</th><th>Class Teacher</th><th>Actions</th></tr></thead><tbody>
                @foreach($classes as $class)<tr><td><strong>{{ $class->name }}</strong> {{ $class->wing }}</td><td>{{ $class->stage }}</td><td>{{ $class->department ?: '—' }}</td><td>{{ $class->class_teacher_id ? ($classTeachers->firstWhere('id',$class->class_teacher_id)?->name ?: '—') : '—' }}</td><td class="crud-actions">
                    <details><summary>Edit</summary><form method="post" action="{{ route('cbt.admin.classes.update',$class) }}" class="crud-edit">@csrf @method('PUT')<input name="name" value="{{ $class->name }}" required><input name="wing" value="{{ $class->wing }}" placeholder="Wing"><select name="stage">@foreach(['Creche','Nursery','Primary','Junior Secondary','Senior Secondary'] as $stage)<option @selected($class->stage==$stage)>{{ $stage }}</option>@endforeach</select><input name="department" value="{{ $class->department }}" placeholder="Department"><select name="class_teacher_id"><option value="">No class teacher</option>@foreach($classTeachers as $teacher)<option value="{{ $teacher->id }}" @selected($class->class_teacher_id==$teacher->id)>{{ $teacher->name }}</option>@endforeach</select><button type="submit">Update</button></form></details>
                    <form method="post" action="{{ route('cbt.admin.classes.delete',$class) }}" onsubmit="return confirm('Delete this class or wing?')">@csrf @method('DELETE')<button type="submit" class="danger-button">Delete</button></form>
                </td></tr>@endforeach
                </tbody></table>
            </div>
        </section>

        <section id="cards" class="cbt-panel">
            <div class="panel-heading"><p>Academic records</p><h2>Generate and release report cards</h2></div>
            <form method="post" action="" id="report-card-generator" class="cbt-form-grid">
                @csrf
                <label>Class level
                    <select name="school_class_id" id="report-card-class" required>
                        <option value="">Select class level</option>
                        @foreach($classes->unique(fn($class)=>$class->stage.'|'.$class->name) as $class)<option value="{{ $class->id }}" data-stage="{{ $class->stage }}">{{ $class->name }} — {{ $class->stage }}</option>@endforeach
                    </select>
                </label>
                <label>Term
                    <select name="term_id" id="report-card-term" required>
                        <option value="">Select term</option>
                        @foreach($terms as $term)<option value="{{ $term->id }}">{{ $term->session }} · {{ $term->term }}</option>@endforeach
                    </select>
                </label>
                <label>Report card type
                    <select name="kind" id="report-card-kind" required>
                        <option value="mid-term">Mid-Term Report</option>
                        <option value="junior">Junior Secondary Terminal</option>
                        <option value="senior">Senior Secondary Terminal</option>
                    </select>
                </label>
                <label>Times school opened<input type="number" name="times_school_opened" min="0" value="0"></label>
                <button type="button" id="generate-report-cards">Generate report cards</button>
            </form>
            <div class="cbt-table-wrap">
                <table><thead><tr><th>Student</th><th>Class</th><th>Term</th><th>Type</th><th>Release status</th><th>Review status</th><th>Actions</th></tr></thead><tbody>
                @forelse($reportCards as $card)
                    <tr>
                        <td>{{ $card->student->name }}<small>{{ $card->student->student_id }}</small></td>
                        <td>{{ $card->student->schoolClass?->name }} {{ $card->student->schoolClass?->wing }}</td>
                        <td>{{ $card->term->session }} · {{ $card->term->term }}</td>
                        <td>{{ ucfirst(str_replace('-',' ', $card->kind)) }}</td>
                        <td><span class="status-pill {{ $card->status==='released'?'published':'draft' }}">{{ ucfirst($card->status) }}</span></td>
                        <td><span class="status-pill {{ $card->review_status==='principal_reviewed'?'published':'draft' }}">{{ ucfirst(str_replace('_',' ', $card->review_status ?: 'draft')) }}</span></td>
                        <td class="crud-actions">
                            <a href="{{ route('cbt.admin.cards.preview',$card) }}" target="_blank">Preview</a>
                            @if($card->review_status==='class_teacher_saved')
                                <form method="post" action="{{ route('cbt.admin.cards.principal-review',$card) }}">@csrf<button type="submit">Mark reviewed</button></form>
                            @endif
                            <details><summary>Details</summary>
                                <form method="post" action="{{ route('cbt.admin.cards.details',$card) }}" class="crud-edit">
                                    @csrf @method('PUT')
                                    <input type="number" name="times_present" min="0" value="{{ $card->attendance['times_present'] ?? 0 }}" placeholder="Days present">
                                    <input type="number" name="times_school_opened" min="0" value="{{ $card->attendance['times_school_opened'] ?? $card->term->times_school_opened }}" placeholder="Days opened">
                                    <input name="promoted_to" value="{{ $card->promoted_to }}" placeholder="Promoted to">
                                    <textarea name="form_master_comment" rows="3" placeholder="Class teacher comment">{{ $card->form_master_comment }}</textarea>
                                    <textarea name="principal_comment" rows="3" placeholder="Principal comment">{{ $card->principal_comment }}</textarea>
                                    <label>Punctuality <input type="number" name="affective_ratings[punctuality]" min="1" max="5" value="{{ $card->ratings['punctuality'] ?? '' }}" placeholder="1-5"></label>
                                    <label>Neatness <input type="number" name="affective_ratings[neatness]" min="1" max="5" value="{{ $card->ratings['neatness'] ?? '' }}" placeholder="1-5"></label>
                                    <label>Politeness <input type="number" name="affective_ratings[politeness]" min="1" max="5" value="{{ $card->ratings['politeness'] ?? '' }}" placeholder="1-5"></label>
                                    <label>Class participation <input type="number" name="affective_ratings[class_participation]" min="1" max="5" value="{{ $card->ratings['class_participation'] ?? '' }}" placeholder="1-5"></label>
                                    <button type="submit">Save details</button>
                                </form>
                            </details>
                            @if($card->status==='draft')
                                @if($card->review_status==='principal_reviewed')
                                    <form method="post" action="{{ route('cbt.admin.cards.publish',$card) }}">
                                        @csrf
                                        <button type="submit">Release to parent</button>
                                    </form>
                                @else
                                    <span class="role-help-text">Awaiting principal review</span>
                                @endif
                            @else
                                <form method="post" action="{{ route('cbt.admin.cards.retract',$card) }}" onsubmit="return confirm('Withdraw this report card from parent view?')">@csrf<button type="submit" class="danger-button">Retract</button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">No report cards have been generated.</td></tr>
                @endforelse
                </tbody></table>
            </div>
        </section>

        <section id="attempts" class="cbt-panel">
            <div class="panel-heading"><p>Exam recovery</p><h2>Student CBT attempts</h2></div>
            <div class="cbt-table-wrap">
                <table><thead><tr><th>Student</th><th>Test / Exam</th><th>Status</th><th>Score</th><th>Action</th></tr></thead><tbody>
                @forelse($attempts as $attempt)<tr><td>{{ $attempt->student->name }}<small>{{ $attempt->student->student_id }}</small></td><td>{{ $attempt->exam->title }}</td><td>{{ ucfirst(str_replace('_',' ', $attempt->status)) }}</td><td>{{ $attempt->scaled_score ?? '—' }}</td><td><form method="post" action="{{ route('cbt.admin.attempts.reopen',$attempt) }}" onsubmit="return confirm('Reopen this attempt for the student?')">@csrf<button type="submit">Reopen attempt</button></form></td></tr>@empty<tr><td colspan="5">No CBT attempts yet.</td></tr>@endforelse
                </tbody></table>
            </div>
        </section>

        <section id="account" class="cbt-panel">
            <div class="panel-heading"><p>Security</p><h2>Change administrator password</h2></div>
            <form method="post" action="{{ route('cbt.admin.password') }}" class="cbt-form-grid">
                @csrf
                <label>Current password<input type="password" name="current_password" required></label>
                <label>New password<input type="password" name="password" minlength="8" required></label>
                <label>Confirm new password<input type="password" name="password_confirmation" minlength="8" required></label>
                <button type="submit">Change password</button>
            </form>
        </section>

        <section id="subjects" data-academic-section="subjects" class="cbt-panel" hidden>
            <div class="panel-heading"><p><span class="section-icon" aria-hidden="true">◆</span> Academic setup</p><h2>Subjects</h2></div>
            <form method="post" action="{{ route('cbt.admin.subjects.store') }}" class="cbt-form-grid cbt-subject-form">
                @csrf
                <label>School stage
                    <select name="stage" data-subject-stage required>
                        <option value="Creche">Creche</option>
                        <option value="Nursery">Nursery</option>
                        <option value="Primary">Primary School</option>
                        <option value="Junior Secondary" selected>Junior Secondary (JSS 1–3)</option>
                        <option value="Senior Secondary">Senior Secondary (SS 1–3)</option>
                    </select>
                </label>
                <label>Subject
                    <select name="name" data-subject-select>
                        <option value="">Select a subject</option>
                    </select>
                </label>
                <label>Custom subject (optional)
                    <input name="custom_name" placeholder="Enter a subject not on the list">
                </label>
                <button type="submit">Add subject</button>
            </form>
            <div class="subject-grid" aria-label="Available subjects">
                @forelse($subjects as $subject)
                    <div class="subject-chip">
                        <span class="subject-chip-icon" aria-hidden="true">◆</span>
                        <span><strong>{{ $subject->name }}</strong><small>{{ $subject->stage ?: 'General' }}</small></span>
                        <details class="subject-crud"><summary>Edit</summary><form method="post" action="{{ route('cbt.admin.subjects.update',$subject) }}" class="crud-edit">@csrf @method('PUT')<input name="name" value="{{ $subject->name }}" required><select name="stage">@foreach(['Creche','Nursery','Primary','Junior Secondary','Senior Secondary'] as $stage)<option @selected($subject->stage==$stage)>{{ $stage }}</option>@endforeach</select><button type="submit">Update</button></form></details>
                        <form method="post" action="{{ route('cbt.admin.subjects.delete',$subject) }}" onsubmit="return confirm('Delete this subject?')">@csrf @method('DELETE')<button type="submit" class="danger-button">Delete</button></form>
                    </div>
                @empty
                    <p class="subject-empty">No subjects have been added. Select a stage and subject to begin.</p>
                @endforelse
            </div>
        </section>

        <section id="terms" data-academic-section="terms" class="cbt-panel" hidden>
            <div class="panel-heading"><p><span class="section-icon" aria-hidden="true">◷</span> School calendar</p><h2>Terms</h2></div>
            <form method="post" action="{{ route('cbt.admin.terms.store') }}" class="cbt-form-grid">
                @csrf
                <label>Session<input name="session" placeholder="2026/2027" required></label>
                <label>Term<select name="term"><option>First Term</option><option>Second Term</option><option>Third Term</option></select></label>
                <label>Times school opened<input type="number" name="times_school_opened" min="0" value="0" required></label>
                <label class="cbt-checkbox"><input type="checkbox" name="is_current" value="1"> Make current term</label>
                <button type="submit">Add term</button>
            </form>
            <div class="cbt-table-wrap">
                <table><thead><tr><th>Session</th><th>Term</th><th>School opened</th><th>Current</th><th>Actions</th></tr></thead><tbody>
                @foreach($terms as $term)<tr><td>{{ $term->session }}</td><td>{{ $term->term }}</td><td>{{ $term->times_school_opened }}</td><td>{{ $term->is_current?'Yes':'No' }}</td><td class="crud-actions">
                    <details><summary>Edit</summary><form method="post" action="{{ route('cbt.admin.terms.update',$term) }}" class="crud-edit">@csrf @method('PUT')<input name="session" value="{{ $term->session }}" required><select name="term">@foreach(['First Term','Second Term','Third Term'] as $name)<option @selected($term->term==$name)>{{ $name }}</option>@endforeach</select><input type="number" name="times_school_opened" min="0" value="{{ $term->times_school_opened }}" required><label><input type="checkbox" name="is_current" value="1" @checked($term->is_current)> Current</label><button type="submit">Update</button></form></details>
                    <form method="post" action="{{ route('cbt.admin.terms.delete',$term) }}" onsubmit="return confirm('Delete this term?')">@csrf @method('DELETE')<button type="submit" class="danger-button">Delete</button></form>
                </td></tr>@endforeach
                </tbody></table>
            </div>
        </section>

        <section id="students" data-academic-section="students" class="cbt-panel" hidden>
            <div class="panel-heading"><p><span class="section-icon" aria-hidden="true">♙</span> Student access</p><h2>Register student</h2></div>
            <form method="post" action="{{ route('cbt.admin.students.store') }}" enctype="multipart/form-data" class="cbt-form-grid">
                @csrf
                <label>Full name<input name="name" required></label>
                <label>Class<select name="school_class_id" required><option value="">Select class</option>@foreach($classes as $class)<option value="{{ $class->id }}">{{ $class->name }} {{ $class->wing }}</option>@endforeach</select></label>
                <label>Gender<select name="gender"><option value="">Select</option><option>Male</option><option>Female</option></select></label>
                <label>Department / Programme<select name="department"><option value="">General</option><option>Science</option><option>Art</option><option>Commercial</option></select></label>
                <label>Date of birth<input type="date" name="date_of_birth"></label>
                <label>Passport photo<input type="file" name="passport_photo" accept="image/*"></label>
                <button type="submit">Create student ID</button>
            </form>
            <div class="cbt-table-wrap">
                <table><thead><tr><th>Student</th><th>Student ID</th><th>Parent code</th><th>Class</th><th>Actions</th></tr></thead><tbody>
                @foreach($students as $student)<tr><td>{{ $student->name }}</td><td><strong>{{ $student->student_id }}</strong></td><td>{{ $student->parent_code }}</td><td>{{ $student->schoolClass?->name }} {{ $student->schoolClass?->wing }}</td><td class="crud-actions">
                    <details><summary>Edit</summary><form method="post" action="{{ route('cbt.admin.students.update',$student) }}" enctype="multipart/form-data" class="crud-edit">@csrf @method('PUT')<input name="name" value="{{ $student->name }}" required><select name="school_class_id">@foreach($classes as $class)<option value="{{ $class->id }}" @selected($student->school_class_id==$class->id)>{{ $class->name }} {{ $class->wing }}</option>@endforeach</select><select name="gender"><option value="">Gender</option><option @selected($student->gender=='Male')>Male</option><option @selected($student->gender=='Female')>Female</option></select><select name="department"><option value="">General</option><option @selected($student->department=='Science')>Science</option><option @selected($student->department=='Art')>Art</option><option @selected($student->department=='Commercial')>Commercial</option></select><input type="date" name="date_of_birth" value="{{ $student->date_of_birth?->format('Y-m-d') }}"><label><input type="checkbox" name="is_active" value="1" @checked($student->is_active)> Active</label><label>Passport photo (optional)<input type="file" name="passport_photo" accept="image/png,image/jpeg,image/webp"></label><button type="submit">Update</button></form></details>
                    <form method="post" action="{{ route('cbt.admin.students.delete',$student) }}" onsubmit="return confirm('Delete this student and their records?')">@csrf @method('DELETE')<button type="submit" class="danger-button">Delete</button></form>
                </td></tr>@endforeach
                </tbody></table>
            </div>
        </section>

        <section id="staff" class="cbt-panel">
            <div class="panel-heading"><p><span class="section-icon" aria-hidden="true">♟</span> Staff access control</p><h2>Create and manage staff accounts</h2></div>
            <form method="post" action="{{ route('cbt.admin.staff.store') }}" class="cbt-form-grid">
                @csrf
                <label>Name<input name="name" required></label>
                <label>Username<input name="username" required></label>
                <label>Role<select name="role"><option value="subject_teacher">Subject Teacher</option><option value="class_teacher">Class Teacher</option><option value="principal">Principal</option><option value="vice_principal">Vice Principal</option><option value="ict">ICT Staff</option><option value="bursar">Bursar</option><option value="admin">Administrator</option></select></label>
                <label>Title<input name="title" placeholder="e.g. Head of Department"></label>
                <button type="submit">Create staff account</button>
            </form>
            <div class="cbt-table-wrap">
                <table><thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead><tbody>
                @foreach($staff as $staffMember)<tr><td>{{ $staffMember->name }}<small>{{ $staffMember->title }}</small></td><td>{{ $staffMember->username }}</td><td>{{ ucfirst(str_replace('_',' ',$staffMember->role)) }}</td><td>{{ $staffMember->is_active?'Active':'Deactivated' }}</td><td class="cbt-actions">
                    <details><summary>Edit</summary><form method="post" action="{{ route('cbt.admin.staff.update',$staffMember) }}" class="crud-edit">@csrf @method('PUT')<input name="name" value="{{ $staffMember->name }}" required><select name="role">@foreach(['subject_teacher'=>'Subject Teacher','class_teacher'=>'Class Teacher','principal'=>'Principal','vice_principal'=>'Vice Principal','ict'=>'ICT Staff','bursar'=>'Bursar','admin'=>'Administrator'] as $role=>$label)<option value="{{ $role }}" @selected($staffMember->role==$role)>{{ $label }}</option>@endforeach</select><input name="title" value="{{ $staffMember->title }}" placeholder="Title"><button type="submit">Update</button></form></details>
                    <form method="post" action="{{ route('cbt.admin.staff.reset',$staffMember) }}">@csrf<button type="submit">Reset password</button></form>
                    <form method="post" action="{{ route('cbt.admin.staff.toggle',$staffMember) }}">@csrf<button type="submit">{{ $staffMember->is_active?'Deactivate':'Activate' }}</button></form>
                    <form method="post" action="{{ route('cbt.admin.staff.delete',$staffMember) }}" onsubmit="return confirm('Delete this staff account?')">@csrf @method('DELETE')<button type="submit" class="danger-button">Delete</button></form>
                </td></tr>@endforeach
                </tbody></table>
            </div>
            <div class="assignment-panel">
                <h3>Assign subject teacher to a class level</h3>
                <form id="assignment-form" method="post" action="{{ route('cbt.admin.assignments.store') }}" class="cbt-form-grid">
                    @csrf
                    <label>Staff teacher
                        <select name="staff_user_id" required>
                            <option value="">Select staff</option>
                            @foreach($staff as $staffMember)<option value="{{ $staffMember->id }}">{{ $staffMember->name }} — {{ $staffMember->username }}</option>@endforeach
                        </select>
                    </label>
                    <label>Class level
                        <select name="school_class_id" required>
                            <option value="">Select level / wing</option>
                            @foreach($classes->unique(fn($class)=>$class->stage.'|'.$class->name) as $class)<option value="{{ $class->id }}" data-stage="{{ $class->stage }}">{{ $class->name }} — {{ $class->stage }}</option>@endforeach
                        </select>
                    </label>
                    <label>Subject
                        <select name="subject_id" required>
                            <option value="">Select subject</option>
                            @foreach($subjects as $subject)<option value="{{ $subject->id }}" data-stage="{{ $subject->stage }}">{{ $subject->name }} — {{ $subject->stage }}</option>@endforeach
                        </select>
                    </label>
                    <button type="submit">Assign to all wings</button>
                </form>
                <div class="assignment-list">
                    @forelse($assignments as $assignment)
                        <div class="assignment-row">
                            <span><strong>{{ $assignment->staff_name }}</strong><small>{{ $assignment->subject_name }} · {{ $assignment->class_name }} {{ $assignment->wing ? $assignment->wing : '' }}</small></span>
                            <form method="post" action="{{ route('cbt.admin.assignments.delete',$assignment->id)}}" onsubmit="return confirm('Remove this assignment?')">@csrf @method('DELETE')<button type="submit" class="danger-button">Remove</button></form>
                        </div>
                    @empty
                        <p>No subject assignments yet.</p>
                    @endforelse
                </div>
            </div>
        </section>

        <section id="exams" class="cbt-panel">
            <div class="panel-heading"><p><span class="section-icon" aria-hidden="true">✓</span> Test and examination setup</p><h2>CBT tests and exams</h2></div>
            <form method="post" action="{{ route('cbt.admin.exams.store') }}" class="cbt-form-grid">
                @csrf
                <label>Title<input name="title" required></label>
                <label>Type<select name="kind" id="exam-kind"><option value="test">Mid-term test</option><option value="exam">End-of-term exam</option></select></label>
                <label>Class<select name="school_class_id" required>@foreach($classes as $class)<option value="{{ $class->id }}">{{ $class->name }} {{ $class->wing }}</option>@endforeach</select></label>
                <label>Subject<select name="subject_id" required>@foreach($subjects as $subject)<option value="{{ $subject->id }}">{{ $subject->name }}</option>@endforeach</select></label>
                <label>Term<select name="term_id" required>@foreach($terms as $term)<option value="{{ $term->id }}">{{ $term->session }} {{ $term->term }}</option>@endforeach</select></label>
                <label>Question count<input type="number" name="objective_count" value="40" min="1"></label>
                <label>Duration minutes<input type="number" name="duration_minutes" value="60" min="5"></label>
                <label>Marks available<select name="objective_max" id="exam-objective-max"><option value="20">20 — Mid-term test</option><option value="30">30 — Terminal CBT</option></select></label>
                <label>Starts at (optional)<input type="datetime-local" name="starts_at"></label>
                <label>Ends at (optional)<input type="datetime-local" name="ends_at"></label>
                <button type="submit">Create CBT</button>
            </form>
            <div class="cbt-table-wrap">
                <table><thead><tr><th>Title</th><th>Class</th><th>Subject</th><th>Status</th><th>Action</th></tr></thead><tbody>
                @foreach($exams as $exam)<tr><td>{{ $exam->title }}</td><td>{{ $exam->schoolClass?->name }}</td><td>{{ $exam->subject?->name }}</td><td><span class="status-pill {{ $exam->is_published?'published':'draft' }}">{{ $exam->is_published?'Published':'Draft' }}</span></td><td class="crud-actions">
                    <details><summary>Edit</summary>
                        <form method="post" action="{{ route('cbt.admin.exams.update',$exam) }}" class="crud-edit">
                            @csrf @method('PUT')
                            <input name="title" value="{{ $exam->title }}" required>
                            <select name="kind"><option value="test" @selected($exam->kind=='test')>Mid-term test — 20 marks</option><option value="exam" @selected($exam->kind=='exam')>End-of-term exam — 30 CBT marks</option></select>
                            <select name="school_class_id">@foreach($classes as $class)<option value="{{ $class->id }}" @selected($exam->school_class_id==$class->id)>{{ $class->name }}</option>@endforeach</select>
                            <select name="subject_id">@foreach($subjects as $subject)<option value="{{ $subject->id }}" @selected($exam->subject_id==$subject->id)>{{ $subject->name }}</option>@endforeach</select>
                            <select name="term_id">@foreach($terms as $term)<option value="{{ $term->id }}" @selected($exam->term_id==$term->id)>{{ $term->session }} {{ $term->term }}</option>@endforeach</select>
                            <input type="number" name="objective_count" value="{{ $exam->objective_count }}" min="1" aria-label="Question count">
                            <input type="number" name="duration_minutes" value="{{ $exam->duration_minutes }}" min="5" aria-label="Duration minutes">
                            <input type="datetime-local" name="starts_at" value="{{ $exam->starts_at?->format('Y-m-d\TH:i') }}" aria-label="Starts at">
                            <input type="datetime-local" name="ends_at" value="{{ $exam->ends_at?->format('Y-m-d\TH:i') }}" aria-label="Ends at">
                            <button type="submit">Update</button>
                        </form>
                        <form method="post" action="{{ route('cbt.admin.questions.store',$exam) }}" class="crud-edit">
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
                        <div class="question-bank-list">
                            <strong>Question bank · {{ $exam->questions->count() }} active/total</strong>
                            @foreach($exam->questions as $index=>$question)
                                <article>
                                    <span>{{ $index+1 }}. {{ $question->question }}</span>
                                    <small>{{ $question->option_a }} | {{ $question->option_b }} | {{ $question->option_c }} | {{ $question->option_d }} · {{ $question->mark }} mark(s) · Correct {{ $question->correct_option }}</small>
                                    @if(!$exam->is_published)
                                        <details><summary>Edit question</summary>
                                            <form method="post" action="{{ route('cbt.admin.questions.update',[$exam,$question]) }}" class="crud-edit">
                                                @csrf @method('PUT')
                                                <textarea name="question" required>{{ $question->question }}</textarea>
                                                <input name="option_a" value="{{ $question->option_a }}" required>
                                                <input name="option_b" value="{{ $question->option_b }}" required>
                                                <input name="option_c" value="{{ $question->option_c }}" required>
                                                <input name="option_d" value="{{ $question->option_d }}" required>
                                                <select name="correct_option" required>@foreach(['A','B','C','D'] as $option)<option @selected($question->correct_option==$option)>{{ $option }}</option>@endforeach</select>
                                                <input type="number" name="mark" value="{{ $question->mark }}" min="1" max="5" required>
                                                <label><input type="checkbox" name="is_active" value="1" @checked($question->is_active)> Active</label>
                                                <button type="submit">Update question</button>
                                            </form>
                                        </details>
                                        <form method="post" action="{{ route('cbt.admin.questions.delete',[$exam,$question]) }}" onsubmit="return confirm('Delete this question?')">@csrf @method('DELETE')<button type="submit" class="danger-button">Delete question</button></form>
                                    @else
                                        <small>Hide this CBT to edit its question bank.</small>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                    </details>
                    <form method="post" action="{{ route('cbt.admin.exams.publish',$exam) }}">@csrf<button type="submit">{{ $exam->is_published?'Hide':'Publish' }}</button></form>
                    <form method="post" action="{{ route('cbt.admin.exams.delete',$exam) }}" onsubmit="return confirm('Delete this CBT test or exam?')">@csrf @method('DELETE')<button type="submit" class="danger-button">Delete</button></form>
                </td></tr>@endforeach
                </tbody></table>
            </div>
        </section>
    </section>
</main>
<script>
document.addEventListener('DOMContentLoaded',function(){
    var reportGenerator=document.getElementById('report-card-generator');
    var reportClass=document.getElementById('report-card-class');
    var reportTerm=document.getElementById('report-card-term');
    var reportKind=document.getElementById('report-card-kind');
    var generateButton=document.getElementById('generate-report-cards');
    var examKind=document.getElementById('exam-kind');
    var examObjectiveMax=document.getElementById('exam-objective-max');
    examKind?.addEventListener('change',function(){
        if(examObjectiveMax) examObjectiveMax.value=examKind.value==='test'?'20':'30';
    });
    if(reportClass && reportKind){
        reportClass.addEventListener('change',function(){
            var selected=reportClass.options[reportClass.selectedIndex];
            var stage=selected?.dataset.stage || '';
            if(stage==='Senior Secondary') reportKind.value='senior';
            else if(stage==='Junior Secondary'||stage==='Primary'||stage==='Nursery'||stage==='Creche') reportKind.value='junior';
        });
    }
    generateButton?.addEventListener('click',function(){
        var classId=reportClass?.value;
        var termId=reportTerm?.value;
        if(!classId || !termId){
            alert('Select both a class level and term before generating report cards.');
            return;
        }
        reportGenerator.action='/cbt/admin/cards/'+classId+'/'+termId+'/generate';
        reportGenerator.submit();
    });

    var form=document.getElementById('assignment-form');
    if(!form) return;
    var classSelect=form.querySelector('select[name="school_class_id"]');
    var subjectSelect=form.querySelector('select[name="subject_id"]');
    function filterSubjects(){
        var selected=classSelect.options[classSelect.selectedIndex];
        var stage=selected?.dataset.stage || '';
        Array.from(subjectSelect.options).forEach(function(option){
            if(!option.value){ option.hidden=false; return; }
            option.hidden=stage!=='' && option.dataset.stage!==stage;
            if(option.hidden && option.selected) subjectSelect.value='';
        });
    }
    classSelect.addEventListener('change',filterSubjects);
    filterSubjects();
});
</script>
</body>
</html>

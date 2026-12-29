<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ $exam->title }}</title>@vite(['resources/css/app.css','resources/js/app.jsx'])</head>
<body class="cbt-app exam-app">
<header class="cbt-topbar exam-topbar">
    <div class="exam-title"><small>{{ $exam->subject?->name }}</small><strong>{{ $exam->title }}</strong></div>
    <div class="exam-timer" id="exam-timer" data-expires="{{ $attempt->expires_at->toIso8601String() }}">Timer</div>
</header>
<main class="cbt-exam">
    <div class="exam-progress"><span id="exam-progress-label">0 of {{ count($questions) }} answered</span><div><i id="exam-progress-bar"></i></div></div>
    <form id="exam-form" method="post" action="{{ route('student.cbt.submit',$attempt) }}">
        @csrf
        @foreach($questions as $index=>$question)
        <fieldset>
            <legend><span>{{ $index+1 }}</span><strong>{{ $question->question }}</strong></legend>
            <div class="exam-options">
            @foreach(['A','B','C','D'] as $letter)
                <label class="option"><input type="radio" name="answers[{{ $question->id }}]" value="{{ $letter }}" {{ (($attempt->answers[$question->id]??null)===$letter)?'checked':'' }}><span>{{ $letter }}</span><b>{{ $question->{'option_'.strtolower($letter)} }}</b></label>
            @endforeach
            </div>
        </fieldset>
        @endforeach
        <div class="exam-submit-bar"><div><strong id="exam-answered-count">0 / {{ count($questions) }}</strong><small>questions answered</small></div><button type="submit" id="exam-submit-button" class="submit-exam">Submit assessment</button></div>
    </form>
</main>
<script>
(function(){
    var timer=document.getElementById('exam-timer');
    var form=document.getElementById('exam-form');
    var progress=document.getElementById('exam-progress-bar');
    var progressLabel=document.getElementById('exam-progress-label');
    var answeredCount=document.getElementById('exam-answered-count');
    var expires=new Date(timer.dataset.expires).getTime();
    var tick=function(){var left=Math.max(0,expires-Date.now()),m=Math.floor(left/60000),s=Math.floor((left%60000)/1000);timer.textContent=m+':'+String(s).padStart(2,'0');timer.classList.toggle('exam-warning',left<300000);if(left<=0) form.submit();};
    tick();setInterval(tick,1000);
    var saveStatus=document.createElement('div');saveStatus.className='exam-save-status';saveStatus.textContent='Answers save automatically';document.querySelector('.cbt-exam').prepend(saveStatus);
    var saveTimer=null;
    function updateProgress(){var groups={};form.querySelectorAll('input[type="radio"]:checked').forEach(function(input){var match=input.name.match(/answers\[([0-9]+)\]/);if(match)groups[match[1]]=true;});var count=Object.keys(groups).length,total={{ count($questions) }};progress.style.width=(total?count/total*100:0)+'%';progressLabel.textContent=count+' of '+total+' answered';answeredCount.textContent=count+' / '+total;}
    var queueKey='eh-cbt-answers-{{ $attempt->id }}';
    var submitQueueKey='eh-cbt-submit-{{ $attempt->id }}';
    function collectAnswers(){var answers={};form.querySelectorAll('input[type="radio"]:checked').forEach(function(input){var match=input.name.match(/answers\[([0-9]+)\]/);if(match)answers[match[1]]=input.value;});return answers;}
    var saveAnswers=function(){var answers=collectAnswers();try{localStorage.setItem(queueKey,JSON.stringify(answers));}catch(e){}
        if(!navigator.onLine){saveStatus.textContent='Saved on this device — waiting for the local server';return updateProgress();}
        fetch('{{ route("student.cbt.autosave",$attempt) }}',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}','Accept':'application/json'},body:JSON.stringify({answers:answers})}).then(function(){saveStatus.textContent='Answers saved';saveStatus.classList.add('saved');try{localStorage.removeItem(queueKey);}catch(e){ }setTimeout(function(){saveStatus.textContent='Answers save automatically';saveStatus.classList.remove('saved')},1800);}).catch(function(){saveStatus.textContent='Saved on this device — waiting for the local server';});updateProgress();};
    form.addEventListener('change',function(){clearTimeout(saveTimer);saveTimer=setTimeout(saveAnswers,300);});updateProgress();
    try{
        var queued=JSON.parse(localStorage.getItem(queueKey)||'{}');
        Object.keys(queued).forEach(function(questionId){
            var input=form.querySelector('input[name="answers['+questionId+']"][value="'+queued[questionId]+'"]');
            if(input) input.checked=true;
        });
    }catch(e){}
    updateProgress();
    window.addEventListener('online',function(){
        var answers=collectAnswers();
        try{localStorage.setItem(queueKey,JSON.stringify(answers));}catch(e){}
        saveStatus.textContent='Local server connection restored';
        try{
            if(localStorage.getItem(submitQueueKey)==='1'){
                localStorage.removeItem(submitQueueKey);
                window.removeEventListener('beforeunload',beforeUnload);
                form.submit();
            }
        }catch(e){}
    });
    form.addEventListener('submit',function(event){
        var answered=form.querySelectorAll('input[type="radio"]:checked').length;
        var total={{ count($questions) }};
        if(answered<total && !confirm('You have answered '+answered+' of '+total+' questions. Submit anyway?')) event.preventDefault();
        else if(!navigator.onLine){
            event.preventDefault();
            try{localStorage.setItem(queueKey,JSON.stringify(collectAnswers()));localStorage.setItem(submitQueueKey,'1');}catch(e){}
            saveStatus.textContent='Submission queued — reconnect to the local server';
        }else window.removeEventListener('beforeunload',beforeUnload);
    });
    var beforeUnload=function(event){event.preventDefault();event.returnValue='';};
    window.addEventListener('beforeunload',beforeUnload);
})();
</script>
</body>
</html>

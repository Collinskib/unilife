@extends('layouts.public')

@section('content')
<section class="pub-hero">
    <div class="lp-container">
        <span class="pub-kicker">Student tool</span>
        <h1>University study timetable generator.</h1>
        <p class="pub-lede">Add units or topics, estimate difficulty, then generate a practical weekly revision schedule. It is deliberately simple enough to survive a real week.</p>
    </div>
</section>
<section class="pub-section">
    <div class="lp-container pub-tool-panel">
        <div class="pub-tool-grid">
            <div>
                <h2 style="margin-top:0;color:#0B3D3A">Subjects</h2>
                <label for="subjects">Units or topics, one per line</label>
                <textarea id="subjects" rows="8">Mathematics
Database systems
Communication skills
Programming project</textarea>
                <label for="hours">Focused study hours available per week</label>
                <input id="hours" type="number" min="2" max="50" value="12">
                <label for="sessionLength">Preferred session length</label>
                <select id="sessionLength"><option value="45">45 minutes</option><option value="60" selected>60 minutes</option><option value="90">90 minutes</option></select>
                <div class="pub-actions"><button class="lp-btn lp-btn-primary" type="button" onclick="generateTimetable()">Generate timetable</button></div>
            </div>
            <div>
                <h2 style="margin-top:0;color:#0B3D3A">Suggested timetable</h2>
                <div class="pub-result" id="timetable-result" aria-live="polite">Add your subjects and generate a timetable.</div>
                <p class="pub-note">Use active recall in every session: close the notes, retrieve the answer, then check the gap. A timetable without a study method is only a calendar.</p>
                <a href="{{ route('public.guides.show', 'study-techniques-for-university-students') }}" style="font-weight:800;color:#0B3D3A">Read study techniques guide →</a>
            </div>
        </div>
    </div>
</section>
<script>
function generateTimetable(){
    const subjects=document.getElementById('subjects').value.split('\n').map(s=>s.trim()).filter(Boolean);
    const hours=Math.max(2,Number(document.getElementById('hours').value)||8);
    const length=Number(document.getElementById('sessionLength').value)||60;
    if(!subjects.length){document.getElementById('timetable-result').textContent='Add at least one subject.';return}
    const sessions=Math.max(subjects.length,Math.floor(hours*60/length));
    const days=['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
    let html='<table><tr><th>Day</th><th>Session</th><th>Focus</th></tr>';
    let count=0;
    for(let d=0;d<7&&count<sessions;d++){
        const perDay=(d<5?1:2);
        for(let j=0;j<perDay&&count<sessions;j++){
            const subject=subjects[count%subjects.length];
            const focus=count%3===0?'Active recall questions':(count%3===1?'Past-paper practice':'Explain and correct weak points');
            html+=`<tr><td>${days[d]}</td><td>${length} min</td><td><strong>${subject}</strong><br>${focus}</td></tr>`;
            count++;
        }
    }
    html+='</table><p>Keep one empty catch-up slot. If a session does not survive your commute, move it instead of pretending you will do it at midnight.</p>';
    document.getElementById('timetable-result').innerHTML=html;
}
generateTimetable();
</script>
@endsection

@extends('layouts.public')

@section('content')
<section class="pub-hero">
    <div class="lp-container">
        <span class="pub-kicker">Student tool</span>
        <h1>Student accommodation comparison tool.</h1>
        <p class="pub-lede">Compare two hostels or rentals using the costs and risks that listings often hide. Score each area honestly after inspecting or speaking to occupants.</p>
    </div>
</section>
<section class="pub-section">
    <div class="lp-container pub-tool-panel">
        <div class="pub-tool-grid">
            @foreach(['a' => 'Option A', 'b' => 'Option B'] as $key => $label)
                <div>
                    <h2 style="margin-top:0;color:#0B3D3A">{{ $label }}</h2>
                    <label for="{{ $key }}name">Name</label><input id="{{ $key }}name" value="{{ $label }}">
                    <div class="pub-tool-grid">
                        <div><label for="{{ $key }}rent">Monthly rent</label><input id="{{ $key }}rent" type="number" min="0" value="{{ $key === 'a' ? 7000 : 9000 }}"></div>
                        <div><label for="{{ $key }}transport">Monthly transport</label><input id="{{ $key }}transport" type="number" min="0" value="{{ $key === 'a' ? 1800 : 500 }}"></div>
                        <div><label for="{{ $key }}utilities">Utilities/internet extra</label><input id="{{ $key }}utilities" type="number" min="0" value="800"></div>
                        <div><label for="{{ $key }}food">Food cost difference</label><input id="{{ $key }}food" type="number" min="0" value="0"></div>
                    </div>
                    <p class="pub-note">Score 1–5: 1 poor, 3 acceptable, 5 strong.</p>
                    <div class="pub-tool-grid">
                        @foreach(['distance' => 'Distance/time', 'safety' => 'Safety/lighting', 'water' => 'Water reliability', 'power' => 'Power reliability', 'internet' => 'Internet quality', 'quiet' => 'Quiet for study'] as $field => $flabel)
                            <div><label for="{{ $key }}{{ $field }}">{{ $flabel }}</label><input id="{{ $key }}{{ $field }}" type="number" min="1" max="5" value="3"></div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
        <div class="pub-result" id="accommodation-result" aria-live="polite"></div>
        <div class="pub-actions"><button class="lp-btn lp-btn-primary" type="button" onclick="compareAccommodation()">Compare options</button><a class="lp-btn lp-btn-outline" style="color:#0B3D3A;border-color:rgba(11,61,58,.25)" href="{{ route('public.guides.show', 'student-accommodation-kenya') }}">Read housing guide</a></div>
    </div>
</section>
<script>
function num(id){return Number(document.getElementById(id).value)||0}
function txt(id){return document.getElementById(id).value||id}
function money(x){return 'KSh '+Math.round(x).toLocaleString('en-KE')}
function option(prefix){
    const cost=num(prefix+'rent')+num(prefix+'transport')+num(prefix+'utilities')+num(prefix+'food');
    const fields=['distance','safety','water','power','internet','quiet'];
    const score=fields.reduce((s,f)=>s+Math.min(5,Math.max(1,num(prefix+f)||1)),0);
    return {name:txt(prefix+'name'),cost,score,max:fields.length*5}
}
function compareAccommodation(){
    const a=option('a'),b=option('b');
    const winner=(a.cost-a.score*250)<(b.cost-b.score*250)?a:b;
    let html=`<table><tr><th>Option</th><th>Total monthly cost</th><th>Quality score</th></tr><tr><td>${a.name}</td><td>${money(a.cost)}</td><td>${a.score}/${a.max}</td></tr><tr><td>${b.name}</td><td>${money(b.cost)}</td><td>${b.score}/${b.max}</td></tr></table>`;
    html+=`<p><strong>${winner.name}</strong> currently looks stronger when cost and quality are weighed together. Treat this as a worksheet, not a substitute for inspection.</p>`;
    html+='<ul><li>Inspect before paying a deposit.</li><li>Ask current occupants what breaks during blackouts, water shortages and exams.</li><li>Read contract and house rules before money changes hands.</li></ul>';
    document.getElementById('accommodation-result').innerHTML=html;
}
document.querySelectorAll('input').forEach(i=>i.addEventListener('input',compareAccommodation));compareAccommodation();
</script>
@endsection

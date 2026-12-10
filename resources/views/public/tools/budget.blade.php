@extends('layouts.public')

@section('content')
<section class="pub-hero">
    <div class="lp-container">
        <span class="pub-kicker">Student tool</span>
        <h1>Student budget calculator for Kenya.</h1>
        <p class="pub-lede">Enter the money you realistically receive and the costs you expect. The calculator shows the monthly pressure before the month embarrasses you.</p>
    </div>
</section>
<section class="pub-section">
    <div class="lp-container pub-tool-panel">
        <div class="pub-tool-grid">
            <div>
                <h2 style="margin-top:0;color:#0B3D3A">Income</h2>
                <label for="income">Reliable monthly income / support (KSh)</label>
                <input id="income" type="number" min="0" value="15000" inputmode="numeric">
                <p class="pub-note">Use the low month if your income or family support is irregular.</p>
                <h2 style="color:#0B3D3A">Monthly costs</h2>
                <div class="pub-tool-grid">
                    <div><label for="rent">Rent / hostel</label><input id="rent" type="number" min="0" value="6000"></div>
                    <div><label for="food">Food</label><input id="food" type="number" min="0" value="5000"></div>
                    <div><label for="transport">Transport</label><input id="transport" type="number" min="0" value="1800"></div>
                    <div><label for="data">Data / Wi‑Fi / airtime</label><input id="data" type="number" min="0" value="1000"></div>
                    <div><label for="academic">Academic costs</label><input id="academic" type="number" min="0" value="700"></div>
                    <div><label for="personal">Personal care</label><input id="personal" type="number" min="0" value="800"></div>
                    <div><label for="social">Social life / events</label><input id="social" type="number" min="0" value="1200"></div>
                    <div><label for="other">Other recurring costs</label><input id="other" type="number" min="0" value="500"></div>
                </div>
            </div>
            <div>
                <h2 style="margin-top:0;color:#0B3D3A">Result</h2>
                <div class="pub-result" id="budget-result" aria-live="polite"></div>
                <p class="pub-note">A useful budget includes a small emergency buffer. If the number does not fit, change the structure — housing, cooking, route, income or planned social spending — before cutting food and transport to unrealistic levels.</p>
                <div class="pub-actions">
                    <button class="lp-btn lp-btn-primary" type="button" onclick="calculateBudget()">Recalculate</button>
                    <a class="lp-btn lp-btn-outline" style="color:#0B3D3A;border-color:rgba(11,61,58,.25)" href="{{ route('public.guides.show', 'university-budgeting-kenya') }}">Read budgeting guide</a>
                </div>
            </div>
        </div>
    </div>
</section>
<script>
function money(n){return 'KSh '+Math.round(n).toLocaleString('en-KE')}
function val(id){return Number(document.getElementById(id).value)||0}
function calculateBudget(){
    const income=val('income');
    const rows=['rent','food','transport','data','academic','personal','social','other'].map(id=>({id,label:document.querySelector('label[for="'+id+'"]').textContent,amount:val(id)}));
    const total=rows.reduce((s,r)=>s+r.amount,0);
    const left=income-total;
    const savings=Math.max(0,Math.round(left*0.5));
    let html='<table><tr><th>Item</th><th>Amount</th><th>Share</th></tr>';
    rows.forEach(r=>{html+=`<tr><td>${r.label}</td><td>${money(r.amount)}</td><td>${income?Math.round(r.amount/income*100):0}%</td></tr>`});
    html+=`<tr><th>Total costs</th><th>${money(total)}</th><th>${income?Math.round(total/income*100):0}%</th></tr>`;
    html+=`<tr><th>Remaining</th><th>${money(left)}</th><th></th></tr></table>`;
    html+=left>=0?`<p><strong>Buffer available.</strong> Consider protecting about ${money(savings)} for savings/emergencies before the month starts.</p>`:`<p><strong>Shortfall: ${money(Math.abs(left))}.</strong> This plan does not fit. Reduce structural costs or increase reliable income; do not rely on luck.</p>`;
    document.getElementById('budget-result').innerHTML=html;
}
document.querySelectorAll('input').forEach(i=>i.addEventListener('input',calculateBudget));
calculateBudget();
</script>
@endsection

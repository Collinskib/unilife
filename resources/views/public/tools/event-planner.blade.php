@extends('layouts.public')

@section('content')
<section class="pub-hero">
    <div class="lp-container">
        <span class="pub-kicker">Student tool</span>
        <h1>Campus event planner.</h1>
        <p class="pub-lede">Turn an event idea into a practical checklist. Use this before booking a venue, collecting money or promising a crowd.</p>
    </div>
</section>
<section class="pub-section">
    <div class="lp-container pub-tool-panel">
        <div class="pub-tool-grid">
            <div>
                <h2 style="margin-top:0;color:#0B3D3A">Event basics</h2>
                <label for="expected">Expected attendees</label><input id="expected" type="number" min="1" value="80">
                <label for="ticket">Ticket price (KSh, 0 for free)</label><input id="ticket" type="number" min="0" value="0">
                <div class="pub-tool-grid">
                    <div><label for="venueCost">Venue cost</label><input id="venueCost" type="number" min="0" value="0"></div>
                    <div><label for="soundCost">Sound / equipment</label><input id="soundCost" type="number" min="0" value="0"></div>
                    <div><label for="promoCost">Promotion</label><input id="promoCost" type="number" min="0" value="0"></div>
                    <div><label for="otherCost">Other costs</label><input id="otherCost" type="number" min="0" value="0"></div>
                </div>
                <div class="pub-actions"><button class="lp-btn lp-btn-primary" type="button" onclick="planEvent()">Build plan</button></div>
            </div>
            <div>
                <h2 style="margin-top:0;color:#0B3D3A">Plan</h2>
                <div class="pub-result" id="event-plan" aria-live="polite"></div>
                <p class="pub-note">Do not collect money before the venue, date, organiser responsibility and refund position are clear. Public event pages on UniLife include practical details students need before travelling.</p>
                <a href="{{ route('public.events.index') }}" style="font-weight:800;color:#0B3D3A">Browse campus events →</a>
            </div>
        </div>
    </div>
</section>
<script>
function n(id){return Number(document.getElementById(id).value)||0}
function ksh(x){return 'KSh '+Math.round(x).toLocaleString('en-KE')}
function planEvent(){
    const people=n('expected'),ticket=n('ticket'),cost=n('venueCost')+n('soundCost')+n('promoCost')+n('otherCost'),revenue=people*ticket,balance=revenue-cost;
    const breakEven=ticket>0?Math.ceil(cost/ticket):0;
    let html=`<table><tr><th>Item</th><th>Amount</th></tr><tr><td>Expected revenue</td><td>${ksh(revenue)}</td></tr><tr><td>Estimated cost</td><td>${ksh(cost)}</td></tr><tr><td>Projected balance</td><td>${ksh(balance)}</td></tr>${ticket?`<tr><td>Break-even attendance</td><td>${breakEven} attendees</td></tr>`:''}</table>`;
    html+='<ul><li>Confirm venue capacity, power, sound rules, ending time and payment terms in writing.</li><li>Assign one person each for money, venue, promotion, performers/speakers and day-of coordination.</li><li>Publish exact start time, end time, venue, price, eligibility and transport notes.</li><li>Plan security, first aid, crowd flow and late-evening movement before promotion starts.</li><li>Keep a written expense record and reconcile money the same day.</li></ul>';
    if(balance<0)html+='<p><strong>The current plan loses money.</strong> Reduce costs, increase realistic attendance, seek a sponsor, or revise the ticket price before committing.</p>';
    document.getElementById('event-plan').innerHTML=html;
}
document.querySelectorAll('input').forEach(i=>i.addEventListener('input',planEvent));planEvent();
</script>
@endsection

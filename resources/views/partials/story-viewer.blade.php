{{-- Story viewer dialog + wiring. Include once per page that renders
     .storyopen buttons (they carry data-media/data-type/data-id/data-mine/
     data-viewurl/data-viewersurl/data-deleteurl/data-views/data-name).
     Records views via POST, shows owner viewer list + delete. --}}
<dialog id="storyviewer" class="rounded-3xl overflow-hidden bg-black p-0 w-[94vw] max-w-sm ring-1 ring-white/15 shadow-2xl">
    <div class="relative">
        <div id="storymedia" class="w-full" style="max-height:80vh;background:#000"></div>
        <div class="absolute top-0 inset-x-0 h-1 bg-white/25 rounded-t-3xl"><div id="storybar" class="h-full bg-uni-gold rounded-full" style="width:0%"></div></div>
        <div class="absolute top-3 inset-x-3 flex items-center justify-between text-white text-sm font-bold drop-shadow">
            <span id="storyviewername"></span>
            <button type="button" id="storyclose" class="w-8 h-8 rounded-full bg-black/40 backdrop-blur text-lg leading-none hover:bg-black/60 transition" aria-label="Close">×</button>
        </div>
        <div class="absolute bottom-0 inset-x-0 p-3 flex items-center gap-2 text-white text-xs font-semibold">
            <span id="storyviews" class="bg-black/40 backdrop-blur rounded-full px-3 py-1.5 hidden"></span>
            <button type="button" id="storyviewersbtn" class="bg-black/40 backdrop-blur rounded-full px-3 py-1.5 hidden hover:bg-black/60 transition">👁 Viewers</button>
            <button type="button" id="storydelete" class="ml-auto bg-red-600/80 backdrop-blur hover:bg-red-600 rounded-full px-3 py-1.5 hidden transition">Delete</button>
        </div>
        <div id="storyviewerlist" class="hidden absolute bottom-12 inset-x-3 bg-black/70 backdrop-blur rounded-xl p-3 max-h-56 overflow-y-auto text-white text-sm divide-y divide-white/5"></div>
    </div>
</dialog>
<style>#storyviewer::backdrop{background:rgba(0,0,0,.85)}</style>
<script>
    // Story viewer: click a story circle to open media full-screen-ish.
    (function () {
        var dlg = document.getElementById('storyviewer');
        if (!dlg) return;
        var media = document.getElementById('storymedia'), bar = document.getElementById('storybar'), t = null;
        var nameEl = document.getElementById('storyviewername');
        var viewsEl = document.getElementById('storyviews'), viewersBtn = document.getElementById('storyviewersbtn'),
            delBtn = document.getElementById('storydelete'), viewerList = document.getElementById('storyviewerlist');
        var csrf = document.querySelector('meta[name=csrf-token]').content;
        var current = null;
        function postJSON(url, method) {
            return fetch(url, { method: method || 'POST', credentials: 'same-origin',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } });
        }
        document.querySelectorAll('.storyopen').forEach(function (b) {
            b.addEventListener('click', function () {
                current = b;
                nameEl.textContent = b.dataset.name || '';
                media.innerHTML = '';
                viewerList.classList.add('hidden'); viewerList.innerHTML = ''; delete viewerList.dataset.loaded;
                if (b.dataset.type === 'video') {
                    var v = document.createElement('video');
                    v.src = b.dataset.media; v.controls = true; v.autoplay = true; v.playsInline = true;
                    v.className = 'w-full'; media.appendChild(v);
                } else {
                    var i = document.createElement('img');
                    i.src = b.dataset.media; i.className = 'w-full object-contain'; media.appendChild(i);
                }
                bar.style.transition = 'none'; bar.style.width = '0%';
                requestAnimationFrame(function () { bar.style.transition = 'width 5s linear'; bar.style.width = '100%'; });
                // Record the view, then show count (owners see viewer list + delete).
                viewsEl.classList.add('hidden'); viewersBtn.classList.add('hidden'); delBtn.classList.add('hidden');
                postJSON(b.dataset.viewurl).then(function (r) { return r.json(); }).then(function (d) {
                    var n = d.views_count || 0;
                    b.dataset.views = n;
                    viewsEl.textContent = '👁 ' + n;
                    viewsEl.classList.remove('hidden');
                    if (b.dataset.mine === '1') {
                        viewersBtn.classList.remove('hidden');
                        delBtn.classList.remove('hidden');
                    }
                }).catch(function () {});
                if (!dlg.open) dlg.showModal();
            });
        });
        viewersBtn.addEventListener('click', function () {
            if (!current) return;
            if (!viewerList.classList.contains('hidden')) { viewerList.classList.add('hidden'); return; }
            if (!viewerList.dataset.loaded) {
                viewerList.dataset.loaded = '1';
                postJSON(current.dataset.viewersurl, 'GET').then(function (r) { return r.json(); }).then(function (d) {
                    viewerList.innerHTML = (d.viewers || []).map(function (v) {
                        return '<div class="flex items-center gap-2 py-2">' +
                            (v.avatar ? '<img src="' + v.avatar + '" class="w-7 h-7 rounded-full object-cover">' : '<span class="w-7 h-7 rounded-full bg-white/20 inline-block"></span>') +
                            '<span class="flex-1 truncate">' + (v.name || v.username || 'User') + '</span>' +
                            '<span class="text-white/50 text-xs">' + (v.viewed_at || '') + '</span></div>';
                    }).join('') || '<div class="text-white/60">No views yet</div>';
                }).catch(function () {});
            }
            viewerList.classList.remove('hidden');
        });
        delBtn.addEventListener('click', function () {
            if (!current || !confirm('Delete this story?')) return;
            fetch(current.dataset.deleteurl, { method: 'DELETE', credentials: 'same-origin',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } })
                .then(function () { current.remove(); dlg.close(); });
        });
        document.getElementById('storyclose').addEventListener('click', function () { dlg.close(); });
        dlg.addEventListener('close', function () { clearInterval(t); media.innerHTML = ''; viewerList.classList.add('hidden'); });
    })();
</script>

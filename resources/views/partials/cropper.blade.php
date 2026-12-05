{{-- Reusable photo cropper. Include once per page; any file input with
     data-crop gets the pan/zoom/rotate dialog. Optional data-crop-aspect="w/h"
     (default 1 = square); output is JPEG, max 1200px on the long edge.
     Multiple selected files are cropped one-by-one; cancelling keeps the
     original files. --}}
<dialog id="cropdlg" class="rounded-2xl bg-uni-cream text-uni-ink p-5 w-[92vw] max-w-md">
    <h3 class="font-extrabold mb-3">Edit photo</h3>
    <div class="cropview relative overflow-hidden rounded-xl bg-uni-tealdeep/10 touch-none select-none mx-auto" style="width:100%;aspect-ratio:1/1">
        <img class="cropimg absolute max-w-none" draggable="false" alt="">
    </div>
    <div class="croptools flex items-center gap-3 mt-3">
        <button type="button" class="icon-btn rotl w-10 h-10 rounded-full bg-uni-teal/10 text-uni-teal font-bold" title="Rotate left">⟲</button>
        <input type="range" class="cropzoom flex-1 accent-uni-gold" min="1" max="4" step="0.01" value="1" aria-label="Zoom">
        <button type="button" class="icon-btn rotr w-10 h-10 rounded-full bg-uni-teal/10 text-uni-teal font-bold" title="Rotate right">⟳</button>
    </div>
    <div class="actions flex gap-3 mt-4">
        <button type="button" class="cropcancel flex-1 border border-uni-ink/15 rounded-full py-2.5 text-sm font-bold">Cancel</button>
        <button type="button" class="cropok flex-1 bg-uni-gold text-uni-tealdeep rounded-full py-2.5 text-sm font-bold">Use photo</button>
    </div>
</dialog>
<style>#cropdlg::backdrop{background:rgba(8,48,46,.55)}</style>
<script>
(function () {
    var dlg = document.getElementById('cropdlg');
    if (!dlg || dlg.dataset.bound) return;
    dlg.dataset.bound = '1';
    var img = dlg.querySelector('.cropimg'), view = dlg.querySelector('.cropview'), range = dlg.querySelector('.cropzoom');
    var natW = 0, natH = 0, rot = 0, zoom = 1, off = { x: 0, y: 0 }, file = null, aspect = 1, inp = null;
    var queue = [], results = [], qidx = 0, originals = null;
    var VW = function () { return view.clientWidth; };
    var VH = function () { return VW() / aspect; };
    var effW = function (r) { return (r === undefined ? rot : r) % 180 ? natH : natW; };
    var effH = function (r) { return (r === undefined ? rot : r) % 180 ? natW : natH; };
    var scale = function () { return Math.min(VW() / effW(), VH() / effH()); };
    var px = function () { return scale() * zoom; };
    var visW = function () { return effW() * px(); };
    var visH = function () { return effH() * px(); };
    var clampPt = function (x, y) {
        var cx = visW() > VW() ? (visW() - VW()) / 2 : 0, cy = visH() > VH() ? (visH() - VH()) / 2 : 0;
        return { x: Math.max(-cx, Math.min(cx, x)), y: Math.max(-cy, Math.min(cy, y)) };
    };
    var render = function () {
        var f = px(), w = natW * f, h = natH * f;
        img.style.width = w + 'px'; img.style.height = h + 'px';
        img.style.left = (VW() - w) / 2 + off.x + 'px';
        img.style.top = (VH() - h) / 2 + off.y + 'px';
        img.style.transform = 'rotate(' + rot + 'deg)';
    };
    var setZoom = function (z) { zoom = Math.max(1, Math.min(4, z)); off = clampPt(off.x, off.y); range.value = zoom; render(); };
    var sizeView = function () {
        var cw = view.parentElement.clientWidth || 320;
        var availH = Math.min(window.innerHeight * 0.55, 480);
        var w = Math.min(cw, availH * aspect);
        view.style.width = w + 'px';
        view.style.height = (w / aspect) + 'px';
    };
    var setAspect = function (a) {
        aspect = a > 0 ? a : 1;
        sizeView();
        off = clampPt(off.x, off.y); render();
    };
    window.addEventListener('resize', function () { sizeView(); off = clampPt(off.x, off.y); render(); });

    var finish = function () {
        var dt = new DataTransfer();
        results.forEach(function (f) { dt.items.add(f); });
        inp.files = dt.files;
        inp.dataset.done = '1';
        inp.dispatchEvent(new Event('change'));
        queue = []; results = []; qidx = 0; originals = null;
    };
    var openNext = function () {
        if (qidx >= queue.length) { finish(); return; }
        file = queue[qidx];
        var probe = new Image();
        probe.onload = function () {
            natW = probe.naturalWidth; natH = probe.naturalHeight;
            rot = 0; zoom = 1; off = { x: 0, y: 0 };
            img.src = probe.src;
            render();
            if (!dlg.open) dlg.showModal();
        };
        probe.src = URL.createObjectURL(file);
    };

    document.querySelectorAll('input[type=file][data-crop]').forEach(function (el) {
        el.addEventListener('change', function () {
            if (el.dataset.done) { el.dataset.done = ''; return; }
            if (!el.files || !el.files.length) return;
            inp = el;
            aspect = parseFloat(el.dataset.cropAspect || '1') || 1;
            originals = el.files;
            queue = Array.from(el.files);
            results = [];
            qidx = 0;
            setAspect(aspect);
            openNext();
        });
    });

    var drag = null;
    view.addEventListener('pointerdown', function (e) { drag = { x: e.clientX, y: e.clientY, ox: off.x, oy: off.y }; view.setPointerCapture(e.pointerId); });
    view.addEventListener('pointermove', function (e) { if (drag) { off = clampPt(drag.ox + e.clientX - drag.x, drag.oy + e.clientY - drag.y); render(); } });
    view.addEventListener('pointerup', function () { drag = null; });
    view.addEventListener('wheel', function (e) { e.preventDefault(); setZoom(zoom - e.deltaY * 0.003); }, { passive: false });
    range.addEventListener('input', function () { setZoom(parseFloat(range.value)); });
    dlg.querySelector('.rotl').addEventListener('click', function () { rot = (rot + 270) % 360; off = clampPt(off.x, off.y); render(); });
    dlg.querySelector('.rotr').addEventListener('click', function () { rot = (rot + 90) % 360; off = clampPt(off.x, off.y); render(); });
    dlg.querySelector('.cropcancel').addEventListener('click', function () {
        // Keep whatever was already cropped, pass the rest through uncropped.
        for (var k = qidx; k < queue.length; k++) results.push(queue[k]);
        finish();
        dlg.close();
    });
    dlg.querySelector('.cropok').addEventListener('click', function () {
        var p = px();
        var cropW = Math.min(VW() / p, effW()), cropH = Math.min(VH() / p, effH());
        var ox = effW() / 2 - cropW / 2 - off.x / p;
        var oy = effH() / 2 - cropH / 2 - off.y / p;
        var outW = aspect >= 1 ? 1200 : Math.round(1200 * aspect);
        var outH = aspect >= 1 ? Math.round(1200 / aspect) : 1200;
        var t = document.createElement('canvas'); t.width = effW(); t.height = effH();
        var tc = t.getContext('2d'); tc.translate(effW() / 2, effH() / 2); tc.rotate(rot * Math.PI / 180); tc.drawImage(img, -natW / 2, -natH / 2, natW, natH);
        var out = document.createElement('canvas'); out.width = outW; out.height = outH;
        out.getContext('2d').drawImage(t, Math.max(0, ox), Math.max(0, oy), cropW, cropH, 0, 0, outW, outH);
        out.toBlob(function (b) {
            var f2 = new File([b], (file.name || 'photo').replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' });
            results.push(f2);
            qidx++;
            if (qidx < queue.length) { openNext(); } else { finish(); dlg.close(); }
        }, 'image/jpeg', 0.9);
    });
})();
</script>

<style>
.denah-wrap img.zoomable{cursor:zoom-in}
.zoom-modal{display:none;position:fixed;inset:0;z-index:200;background:rgba(15,23,42,.82);padding:24px;align-items:center;justify-content:center}
.zoom-modal.active{display:flex}
.zoom-modal img{max-width:100%;max-height:calc(100dvh - 110px);object-fit:contain;transform-origin:0 0;cursor:zoom-in;touch-action:none;user-select:none;-webkit-user-select:none}
.zoom-tools{position:absolute;top:16px;right:16px;display:flex;gap:8px;align-items:center}
.zoom-tools button{width:40px;height:40px;border:1px solid rgba(255,255,255,.35);border-radius:10px;background:rgba(255,255,255,.12);color:#fff;font-size:20px;cursor:pointer}
.zoom-level{color:#fff;font-size:12px;font-weight:800;font-variant-numeric:tabular-nums;min-width:48px;text-align:right}
@media(max-width:640px){.zoom-tools button{width:44px;height:44px}}
</style>
<div class="zoom-modal" data-zoom-modal role="dialog" aria-label="Perbesar denah" aria-modal="true">
    <div class="zoom-tools">
        <output class="zoom-level" data-zoom-level aria-live="polite">100%</output>
        <button type="button" data-zoom-out aria-label="Perkecil">−</button>
        <button type="button" data-zoom-reset aria-label="Reset zoom">↺</button>
        <button type="button" data-zoom-in aria-label="Perbesar">+</button>
        <button type="button" data-zoom-close aria-label="Tutup">×</button>
    </div>
    <img alt="Denah diperbesar" data-zoom-target draggable="false">
</div>
<script>
(() => {
    const modal = document.querySelector('[data-zoom-modal]');
    const img = modal?.querySelector('[data-zoom-target]');
    if (!modal || !img) return;
    const MAX = 8, STEP = 1.25;
    const out = modal.querySelector('[data-zoom-level]');
    let scale = 1, x = 0, y = 0, base = null;

    const clamp = () => {
        x = Math.min(0, Math.max(base.width * (1 - scale), x));
        y = Math.min(0, Math.max(base.height * (1 - scale), y));
    };
    const render = () => {
        img.style.transform = `translate(${x}px, ${y}px) scale(${scale})`;
        img.style.cursor = scale > 1 ? 'grab' : 'zoom-in';
        out.textContent = Math.round(scale * 100) + '%';
    };
    const measure = () => {
        img.style.transform = 'none';
        const r = img.getBoundingClientRect();
        base = { left: r.left, top: r.top, width: r.width, height: r.height };
        render();
    };
    const zoomAt = (next, cx, cy) => {
        next = Math.min(MAX, Math.max(1, next));
        if (!base || next === scale) return;
        const k = next / scale;
        x = (cx - base.left) - k * (cx - base.left - x);
        y = (cy - base.top) - k * (cy - base.top - y);
        scale = next;
        clamp(); render();
    };
    const zoomCenter = f => zoomAt(scale * f, base.left + base.width / 2, base.top + base.height / 2);
    const reset = () => { scale = 1; x = 0; y = 0; render(); };
    const close = () => modal.classList.remove('active');

    document.querySelectorAll('[data-zoom-image]').forEach(source => source.addEventListener('click', () => {
        img.src = source.src;
        scale = 1; x = 0; y = 0;
        modal.classList.add('active');
        if (img.complete) measure();
        else img.addEventListener('load', measure, { once: true });
    }));

    modal.querySelector('[data-zoom-in]').onclick = () => zoomCenter(STEP);
    modal.querySelector('[data-zoom-out]').onclick = () => zoomCenter(1 / STEP);
    modal.querySelector('[data-zoom-reset]').onclick = reset;
    modal.querySelector('[data-zoom-close]').onclick = close;
    modal.onclick = e => { if (e.target === modal) close(); };
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && modal.classList.contains('active')) close(); });

    modal.addEventListener('wheel', e => {
        if (!modal.classList.contains('active')) return;
        e.preventDefault();
        zoomAt(scale * (e.deltaY < 0 ? STEP : 1 / STEP), e.clientX, e.clientY);
    }, { passive: false });

    const pts = new Map();
    let drag = null, pinch = null;
    img.addEventListener('pointerdown', e => {
        if (e.button > 0) return;
        img.setPointerCapture(e.pointerId);
        pts.set(e.pointerId, { x: e.clientX, y: e.clientY });
        if (pts.size === 1) {
            drag = { cx: e.clientX, cy: e.clientY, x, y };
            if (scale > 1) img.style.cursor = 'grabbing';
        } else if (pts.size === 2) {
            const [a, b] = [...pts.values()];
            pinch = { dist: Math.hypot(a.x - b.x, a.y - b.y) || 1, scale };
        }
    });
    img.addEventListener('pointermove', e => {
        if (!pts.has(e.pointerId)) return;
        pts.set(e.pointerId, { x: e.clientX, y: e.clientY });
        if (pts.size === 2 && pinch) {
            const [a, b] = [...pts.values()];
            const dist = Math.hypot(a.x - b.x, a.y - b.y);
            zoomAt(pinch.scale * dist / pinch.dist, (a.x + b.x) / 2, (a.y + b.y) / 2);
        } else if (pts.size === 1 && drag) {
            x = drag.x + e.clientX - drag.cx;
            y = drag.y + e.clientY - drag.cy;
            clamp(); render();
        }
    });
    const release = e => {
        pts.delete(e.pointerId);
        pinch = null;
        if (pts.size === 1) {
            const p = [...pts.values()][0];
            drag = { cx: p.x, cy: p.y, x, y };
        } else if (!pts.size) {
            drag = null;
            render();
        }
    };
    img.addEventListener('pointerup', release);
    img.addEventListener('pointercancel', release);

    img.addEventListener('dblclick', e => {
        if (scale > 1) reset();
        else zoomAt(2.5, e.clientX, e.clientY);
    });
    window.addEventListener('resize', () => {
        if (!modal.classList.contains('active')) return;
        scale = 1; x = 0; y = 0;
        measure();
    });
})();
</script>

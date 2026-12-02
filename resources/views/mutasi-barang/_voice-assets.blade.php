<style>
.voice-transcript.is-busy::before{content:'';display:inline-block;width:4px;height:4px;border-radius:999px;background:currentColor;color:var(--andon-amber);margin:0 20px 0 2px;vertical-align:middle;animation:voice-dots 1.05s infinite}
@keyframes voice-dots{0%,100%{transform:translateY(0);box-shadow:8px 0 0 currentColor,16px 0 0 currentColor}15%{transform:translateY(-3px);box-shadow:8px 0 0 currentColor,16px 0 0 currentColor}30%,45%{transform:translateY(0);box-shadow:8px -3px 0 currentColor,16px 0 0 currentColor}60%{transform:translateY(0);box-shadow:8px 0 0 currentColor,16px -3px 0 currentColor}75%{transform:translateY(0);box-shadow:8px 0 0 currentColor,16px 0 0 currentColor}}
@media(prefers-reduced-motion:reduce){.voice-transcript.is-busy::before{animation:none;box-shadow:8px 0 0 currentColor,16px 0 0 currentColor}}
.voice-btn:disabled,.voice-mic-btn:disabled{opacity:.6;cursor:progress}
</style>
<script>
window.VoiceParse = (() => {
    const angka = {satu:1,dua:2,tiga:3,empat:4,lima:5,enam:6,tujuh:7,delapan:8,sembilan:9,sepuluh:10,sebelas:11,'dua belas':12,'tiga belas':13,'empat belas':14,'lima belas':15,'enam belas':16,'tujuh belas':17,'delapan belas':18,'sembilan belas':19,'dua puluh':20,'tiga puluh':30,'empat puluh':40,'lima puluh':50,seratus:100,seribu:1000};
    const noise = new Set('masuk keluar keluarin tambah nambah ditambah ambil diambil pakai dipakai kurang dikurang stok stock barang ke luar tolong saya mau ingin dong ya ini itu sebanyak jumlah satu dua tiga empat lima enam tujuh delapan sembilan sepuluh sebelas belas puluh seratus seribu'.split(' '));
    function wordsToNum(s) {
        s = s.toLowerCase().trim();
        if (/^\d+$/.test(s)) return parseInt(s, 10);
        const t = s.replace(/-/g, ' ');
        if (angka[t] != null) return angka[t];
        const m = t.match(/^(dua puluh|tiga puluh|empat puluh|lima puluh)\s*(satu|dua|tiga|empat|lima|enam|tujuh|delapan|sembilan)?$/);
        return m ? (angka[m[1]] || 0) + (angka[m[2]] || 0) : null;
    }
    function norm(s) { return s.toLowerCase().replace(/[^a-z0-9\s]/g, ' ').replace(/\s+/g, ' ').trim(); }
    function parse(text, sel) {
        const raw = text.toLowerCase().replace(/\s+/g, ' ').trim();
        const rawNorm = raw.replace(/\bke\s+luar\b/g, 'keluar');
        let jenis = null, lastMasuk = -1, lastKeluar = -1, m;
        const reMasuk = /\b(masuk|tambah|nambah|ditambah|stok masuk)\b/g, reKeluar = /\b(keluar|keluarin|ambil|diambil|pakai|dipakai|kurang|dikurang)\b/g;
        while ((m = reMasuk.exec(rawNorm)) !== null) lastMasuk = m.index;
        while ((m = reKeluar.exec(rawNorm)) !== null) lastKeluar = m.index;
        if (lastMasuk >= 0 || lastKeluar >= 0) jenis = lastKeluar > lastMasuk ? 'keluar' : 'masuk';

        const kodeHit = raw.match(/\b([a-z]{2,4})\s*[- ]?\s*(\d{1,4})\b/i);
        const qtyText = kodeHit ? raw.replace(kodeHit[0], ' ') : raw;
        const num = qtyText.match(/(?:^|\s)(dua belas|tiga belas|empat belas|lima belas|enam belas|tujuh belas|delapan belas|sembilan belas|dua puluh|tiga puluh|empat puluh|lima puluh|seratus|seribu|\d+|satu|dua|tiga|empat|lima|enam|tujuh|delapan|sembilan|sepuluh|sebelas)(?=\s|$)/);
        const jumlah = num ? (wordsToNum(num[1]) ?? parseInt(num[1], 10)) : null;

        let barangId = null, barangLabel = null, ambiguous = false;
        if (kodeHit) {
            const kode = (kodeHit[1] + '-' + kodeHit[2]).toUpperCase();
            for (const o of sel.options) {
                if (o.value && (o.dataset.kode || '').toUpperCase() === kode) {
                    barangId = o.value; barangLabel = o.textContent.trim(); break;
                }
            }
        }

        let cand = [];
        if (!barangId) {
            const spoken = norm(raw).split(' ').filter(t => t && !noise.has(t) && !/^\d+$/.test(t));
            let bestScore = 0, best = null;
            for (const o of sel.options) {
                if (!o.value) continue;
                const nm = norm(o.dataset.nama || o.textContent).split(' ').filter(Boolean);
                if (!nm.length || !spoken.length) continue;
                let hit = 0;
                for (const t of spoken) if (nm.includes(t)) hit++;
                const score = hit / spoken.length;
                if (score > 0) {
                    cand.push({ score, label: o.textContent.trim() });
                    if (score > bestScore) { bestScore = score; best = o; }
                }
            }
            cand.sort((a, b) => b.score - a.score);
            if (best && bestScore >= 0.6 && bestScore > (cand[1]?.score || 0)) {
                barangId = best.value; barangLabel = best.textContent.trim();
            } else if (cand.length) {
                ambiguous = true;
            }
        }
        return {jenis, jumlah, barangId, barangLabel, raw, ambiguous, cand: cand.slice(0, 3).map(c => c.label)};
    }
    return {parse};
})();
</script>

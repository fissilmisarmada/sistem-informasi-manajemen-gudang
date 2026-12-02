import fs from 'node:fs';
import vm from 'node:vm';
import assert from 'node:assert/strict';

const src = fs.readFileSync(new URL('../resources/views/mutasi-barang/_voice-assets.blade.php', import.meta.url), 'utf8')
    .replace(/^[\s\S]*?<script>/, '').replace(/<\/script>[\s\S]*$/, '');
const ctx = { window: {} };
vm.runInNewContext(src, ctx);
const parse = ctx.window.VoiceParse.parse;

const opt = (id, kode, nama) => ({ value: id, textContent: `${kode} — ${nama}`, dataset: { kode, nama } });
const sel = { options: [
    opt('1', 'ATK-001', 'Kertas HVS A4 (1 rim)'),
    opt('2', 'ATK-004', 'Amplop Putih B5'),
    opt('3', 'KMP-001', 'USB Flash Drive 32GB'),
    opt('4', 'ATK-009', 'Kertas HVS F4'),
] };

let r = parse('masuk kertas hvs sepuluh', sel);
assert.equal(r.jenis, 'masuk');
assert.equal(r.jumlah, 10);
assert.equal(r.barangId, null, 'dua kertas = jangan auto-pilih');
assert.equal(r.ambiguous, true);

r = parse('masuk kertas hvs a4 sepuluh', sel);
assert.equal(r.barangId, '1');
assert.equal(r.jumlah, 10);

r = parse('masuk atk 001 sepuluh', sel);
assert.equal(r.barangId, '1', 'kode via data-kode');
assert.equal(r.jumlah, 10, 'angka di kode bukan jumlah');

r = parse('keluar amplop putih b5 dua', sel);
assert.equal(r.barangId, '2');
assert.equal(r.jumlah, 2, 'B5 bukan jumlah');

r = parse('masuk usb flash drive 32gb', sel);
assert.equal(r.barangId, '3');
assert.equal(r.jumlah, null, '32GB bukan jumlah');

console.log('voice parse OK');

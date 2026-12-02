---
name: "Sistem Informasi Manajemen Gudang"
description: "Andon lantai gudang — silver, charcoal, dan marker-coral presisi untuk scan cepat di lorong rak."
colors:
  amber: "#EF8354"
  amber-dim: "#D96F45"
  amber-glow: "rgba(239,131,84,0.18)"
  ink: "#2D3142"
  navy: "#4F5D75"
  navy-deep: "#2D3142"
  bg: "#BFC0C0"
  surface: "#FFFFFF"
  surface-soft: "#F8FAFC"
  surface-muted: "#F5F5F5"
  line: "#D4D5D5"
  line-strong: "#A7A9AA"
  muted: "#4F5D75"
  faint: "#667085"
  red: "#C24132"
  red-surface: "#FFF1EE"
  green: "#3F7D58"
  green-surface: "#EEF7F0"
  saas-indigo: "#4F5D75"
  saas-indigo-surface: "#E8EBEF"
  saas-indigo-border: "#B8C0CB"
  saas-teal: "#5F7C83"
  saas-teal-surface: "#EAF1F2"
  saas-teal-border: "#B9CDD0"
typography:
  display:
    fontFamily: "'Instrument Sans', ui-sans-serif, system-ui, sans-serif"
    fontSize: "clamp(1.375rem, 4vw, 1.75rem)"
    fontWeight: 800
    lineHeight: 0.95
    letterSpacing: "-0.04em"
  headline:
    fontFamily: "'Instrument Sans', ui-sans-serif, system-ui, sans-serif"
    fontSize: "22px"
    fontWeight: 800
    lineHeight: 1.1
    letterSpacing: "-0.03em"
  title:
    fontFamily: "'Instrument Sans', ui-sans-serif, system-ui, sans-serif"
    fontSize: "13px"
    fontWeight: 700
    lineHeight: 1.3
    letterSpacing: "-0.02em"
  body:
    fontFamily: "'Instrument Sans', ui-sans-serif, system-ui, sans-serif"
    fontSize: "14px"
    fontWeight: 500
    lineHeight: 1.5
    letterSpacing: "-0.01em"
  label:
    fontFamily: "'Instrument Sans', ui-sans-serif, system-ui, sans-serif"
    fontSize: "11px"
    fontWeight: 800
    lineHeight: 1.2
    letterSpacing: "0.10em"
  mono:
    fontFamily: "'JetBrains Mono', ui-monospace, monospace"
    fontSize: "12px"
    fontWeight: 600
    lineHeight: 1.4
    letterSpacing: "0.02em"
rounded:
  sm: "10px"
  md: "14px"
  lg: "16px"
  xl: "20px"
  pill: "999px"
spacing:
  xs: "6px"
  sm: "10px"
  md: "16px"
  lg: "20px"
  xl: "24px"
components:
  button-primary:
    backgroundColor: "{colors.ink}"
    textColor: "{colors.surface}"
    rounded: "{rounded.sm}"
    padding: "0 16px"
    height: "38px"
  button-primary-hover:
    backgroundColor: "{colors.ink}"
    textColor: "{colors.surface}"
    rounded: "{rounded.sm}"
  button-amber:
    backgroundColor: "{colors.amber}"
    textColor: "{colors.ink}"
    rounded: "{rounded.sm}"
    padding: "0 16px"
    height: "38px"
  button-ghost:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.ink}"
    rounded: "{rounded.sm}"
    padding: "0 16px"
    height: "38px"
  card:
    backgroundColor: "{colors.surface}"
    rounded: "{rounded.xl}"
    padding: "16px"
  input:
    backgroundColor: "#FBFBFD"
    textColor: "{colors.ink}"
    rounded: "14px"
    padding: "11px 14px"
  badge-green:
    backgroundColor: "#ECFDF5"
    textColor: "#065F46"
    rounded: "{rounded.pill}"
    padding: "3px 9px"
  badge-red:
    backgroundColor: "#FEF2F2"
    textColor: "#991B1B"
    rounded: "{rounded.pill}"
    padding: "3px 9px"
---

# Design System: Sistem Informasi Manajemen Gudang

## Overview

**Creative North Star: "Andon Lantai Gudang"**

Sistem ini adalah lampu andon di lorong rak — bukan poster, bukan katalog. Latar **silver** (#BFC0C0) adalah lantai beton gudang: netral, terang, dan tidak bersaing dengan data. **Charcoal ink** (#2D3142) adalah struktur — teks, header, tombol primer, kartu scan. **Coral** (#EF8354) adalah marking tape presisi: garis tipis, dot, scan-line, dan satu tombol aksi yang menuntun mata ke langkah berikutnya. Putih hanya untuk permukaan yang diangkat: card, panel, header, input.

Foto ruangan nyata dipakai di dashboard: panel peran menampilkan `adminbg.jpg` / `staffbg.jpg` / `pimpinanbg.jpg` yang di-blur 3px di balik scrim putih bergradasi, supaya teks tetap terbaca tanpa kehilangan konteks "ini gudang". Kepadatan dijaga lapang: container 1120px (dashboard) / 1180px (halaman), gap 10–16px, card bernafas.

Estetika adalah operasional-presisi: Instrument Sans tegas (800 untuk judul, 500–700 untuk body), sudut membulat 10–20px yang ramah di thumb HP, dan bayangan halus ber-offset + blur. Kecepatan scan di atas dekorasi; setiap interaksi kritis (scan, cari, mutasi, opname) harus lolos uji satu-tangan di HP.

**Key Characteristics:**
- **Silver + Charcoal + Marker-Coral** — netral, tegas, high-contrast untuk lorong gudang
- **Marker Presisi** — coral sebagai garis tipis/dot/scan-line, jarang tapi wajib terlihat
- **Soft & Bulat** — radius 10–20px, border halus, card-stack ramah thumb
- **Scan-First** — jalur barcode adalah jalur utama; UI mengundang scan sebelum ketik
- **Operational, bukan dekoratif** — bayangan punya offset+blur; blur hanya untuk permukaan mengambang dan foto peran
- **Foto ruang nyata** — panel peran memakai foto gudang blur + scrim putih, bukan ilustrasi

## Colors

Silver untuk alas, charcoal/blue-slate untuk struktur, coral presisi sebagai satu-satunya marker; status memakai pasangan tint green/red yang terpisah dari coral.

### Marker
- **Andon Coral** (#EF8354 — token `--andon-amber`, juga `--coral-glow`): Satu-satunya marker. Dipakai sebagai bar header 3px solid, dash 14px/14px di atas role panel, scan-line 2px, dot 8px + ring glow, bottom marker 2px pada quick-card, rail aktif 3px di side-nav, underline 2px di bottom-nav, border-top 2px tile, tombol `.btn--amber`, dan lingkaran scan 58px. Tidak pernah sebagai background luas. Halo lembutnya `rgba(239,131,84,.18)` (token `--andon-amber-glow`).
- **Coral Dim** (#D96F45): Border pendamping coral pada tombol marker dan state hover.

### Structure
- **Charcoal Ink** (#2D3142): Warna struktur utama — teks, button primary, scan card, avatar, FAB, tile navy (ujung gradient). Juga `--andon-amber-ink` untuk teks di atas coral.
- **Blue Slate** (#4F5D75 — token `--andon-navy`, alias `--andon-muted`): Link, focus ring, ujung gradient tile navy, teks sekunder. Sama nilainya dengan `muted`, jadi link dan label sekunder berbagi warna.
- **Ink Deep** (#2D3142 — token `--andon-navy-2`): Sama dengan ink; dipakai untuk hover button primary, sehingga hover mengandalkan lift + shadow, bukan perubahan warna.

### Neutral
- **Silver Bg** (#BFC0C0): Background halaman. Jangan diganti putih.
- **Surface** (#FFFFFF): Card, panel, header, input saat fokus.
- **Surface Soft** (#F8FAFC): Row hover, icon well, badge gray.
- **Surface Muted** (#F5F5F5 — token `--andon-surface-2`): Hover header, pill jam, icon tile.
- **Surface 3** (#E7E8E8 — token `--andon-surface-3`): Layering tipis, dipakai jarang.
- **Line** (#D4D5D5) / **Line Strong** (#A7A9AA): Border, divider, scrollbar, pagination.
- **Muted** (#4F5D75): Teks sekunder, label.
- **Faint** (#667085): Placeholder, timestamp, meta, nav idle.

### Status
- **Signal Red** (#C24132) + **Red Surface** (#FFF1EE): Stok menipis/keluar, badge merah, alert error.
- **Signal Green** (#3F7D58) + **Green Surface** (#EEF7F0): Stok masuk/sukses, dot online.
- **Catatan tint:** badge dan alert masih memakai tint hard-coded di `app.css` — green `#ECFDF5 / #065F46 / #A7F3D0`, red `#FEF2F2 / #991B1B / #FECACA`, blue `#EFF6FF / #1E3A5F / #DBEAFE`, yellow `#FEFCE8 / #854D0E / #FDE68A`. Ini bagian dari token debt, bukan palet baru.

### Secondary — SaaS (tambahan, bukan marker Andon)
- **SaaS Indigo** (#4F5D75) + **Indigo Surface** (#E8EBEF) / **Border** (#B8C0CB): Badge/status sekunder, kategori SaaS — `.badge-indigo`.
- **SaaS Teal** (#5F7C83) + **Teal Surface** (#EAF1F2) / **Border** (#B9CDD0): Aksen sekunder alternatif (info/teal) — `.badge-teal`.
- **Aturan:** Coral tetap satu-satunya marker presisi (garis ≤3px / dot / scan-line). Indigo/teal hanya untuk status/kategori sekunder, tidak untuk bar header / scan-line / marker.

### Named Rules
**The Marker-Only Coral Rule.** Coral hanya sebagai marker presisi (garis ≤3px, dot 6–8px, scan-line, marker 2px) dan tombol aksi primer `.btn--amber`. Jangan pakai coral sebagai fill luas, background section, atau border tebal — raritasnya adalah fungsinya.
**The Silver-Is-The-Page Rule.** Halaman selalu silver (#BFC0C0), bukan putih. Putih hanya untuk permukaan yang diangkat (card/panel/header/input fokus).
**The Blur-Is-For-Floating-Surfaces Rule.** `backdrop-filter` hanya untuk permukaan yang benar-benar mengambang (dropdown header, side-nav, bottom-nav, role panel) dan foto peran; jangan taburkan blur sebagai dekorasi di card biasa.

## Typography

**Display Font:** Instrument Sans (500, 600, 700, 800) — diimpor di `dashboard.css` via Google Fonts, fallback `ui-sans-serif, system-ui`
**Body Font:** Instrument Sans (same stack, `--font-sans` di `app.css`)
**Label/Mono Font:** JetBrains Mono (600) untuk numerik tabular, jam header, dan kode

**Character:** Tegas-operasional tapi ramah. Judul extra-bold dengan tracking negatif (-0.03 s/d -0.05em) untuk kehadiran; body 13–14px longgar (1.5) untuk scan cepat; label 10–11px uppercase dengan tracking lebar (.06–.14em) sebagai penanda seksi, bukan hiasan.

### Hierarchy
- **Display** (800, clamp 1.375rem–1.75rem / 22–28px, 0.95, -0.04em): Hero `.andon-hero__copy h1` dan `.andon-role-panel__copy h1` — satu per halaman, di atas silver.
- **Headline** (800, 22px, 1.1, -0.03em): Judul halaman `.andon-page-title`.
- **Title** (700, 13px, 1.3, -0.02em): Nama barang / label tile — `strong` di row & card.
- **Body** (500–600, 14px desktop / 15px input mobile, 1.5, -0.01em): Paragraf, deskripsi, isi tabel. Measure ideal 44–48ch di copy hero.
- **Label** (800, 10–11px, 1.2, 0.10–0.14em, uppercase): Kicker, tile label, panel head h2, form label `.andon-label` (700, 0.06em).
- **Mono/Numeric** (600 JetBrains Mono, tabular-nums): Nilai tile `.andon-tile__value` (28–36px, -0.05em), jam header, kode/SKU.

### Named Rules
**The One Display Rule.** Hanya satu Display (hero h1) per viewport. Semua judul lain turun ke Headline/Title — tidak ada kompetisi ukuran.
**The Label-Is-Signal Rule.** Label uppercase hanya untuk penanda struktur (kicker, panel head, tile label), bukan untuk body copy.

## Layout

Grid longgar-modular: container 1120px (`.andon-dashboard`) hingga 1180px (`.site-main`), padding 20–24px desktop / 14px mobile. Rhythm berbasis 6–8px (gap 10, 12, 14, 16, 20px). Section grouping ketat di dalam card (padding 14–22px), separation lega antar section (20px).

Hero adalah 1.35fr + 0.9fr (copy + scan card) di desktop. Role panel dashboard adalah 0.92fr + 1.08fr (copy + 2×2 aksi) dengan padding 18px, collapse ke 1 kolom di ≤980px, lalu jadi blok dengan rail aksi horizontal di ≤560px. Tiles adalah satu strip 4 kolom (kolom pertama 1.35fr) yang jadi 2 kolom di ≤980px dan 1 kolom penuh di ≤560px. Quick actions 6 kolom (admin) / 5 kolom (staff), turun ke 3 kolom di ≤980px dan tetap 3 kolom (gap 10px) di ≤560px, lalu 2 kolom di ≤380px. Content grid 1.15fr + 0.85fr (ringkasan + mutasi), collapse ke 1 kolom.

Desktop memakai **side-nav mengambang**: 88px lebar, fixed kiri 12px, atas 70px, bawah 12px, radius 20px; `.site-main` memberi `margin-left: 112px`. Di ≤640px side-nav hilang, bottom-nav muncul.

Mobile adalah warga utama: bottom-nav mengambang (inset 12px, bottom 10px, item 52px + safe-area), inputs 48px min-height / font 15px, buttons 44px, tabel flip ke card-stack (thead hidden, td jadi flex row dengan `data-label` 10px/700 uppercase di kiri). Semua interaksi kritis harus reachable thumb.

## Elevation & Depth

Sistem memakai **shadow halus ber-offset + blur**, bukan flat murni dan bukan halo dekoratif. Kedalaman datang dari bayangan lembut di atas silver, bukan dari border tebal.

### Shadow Vocabulary
- **Soft Lift** (`0 4px 16px rgba(45,49,66,.08), 0 1px 2px rgba(45,49,66,.05)` — `--andon-shadow`): Default panel, hero copy, role panel, quick-card hover.
- **Strong Lift** (`0 10px 24px rgba(45,49,66,.14), 0 2px 5px rgba(45,49,66,.08)` — `--andon-shadow-strong`): Scan card dan hover back-link.
- **Card Lift** (`0 6px 24px rgba(15,23,42,.06), 0 1px 2px rgba(15,23,42,.04)`): `.andon-card`, naik ke `0 10px 28px rgba(15,23,42,.08), 0 2px 6px rgba(15,23,42,.05)` saat hover.
- **Quick Shadow** (`0 2px 12px rgba(15,23,42,.04)`): Quick-card `.andon-q` dan role action, hampir flat.
- **Tile Stack** (`0 0 0 1px #D4D5D5, 0 2px 0 #FFFFFF, 0 4px 0 #A7A9AA, 0 8px 20px rgba(15,23,42,.06)`): Strip tile terasa seperti tumpukan kertas kerja.
- **Nav Float** (`0 8px 32px rgba(15,23,42,.10)` + inset `0 1px 0 rgba(255,255,255,.6)`): Side-nav. Bottom-nav: `0 -2px 0 rgba(15,23,42,.03), 0 8px 32px rgba(15,23,42,.12)`. Dropdown: `0 8px 28px rgba(15,23,42,.12)`.
- **Coral Halo** (`0 4px 16px rgba(239,131,84,.18)` — token `--andon-amber-glow`): Hanya tombol coral dan ring dot.

### Named Rules
**The Offset-Plus-Blur Rule.** Setiap shadow wajib punya offset Y dan blur — zero-offset halo atau hard block shadow tidak ada di sistem ini (kecuali lapisan tile-stack yang disengaja).
**The Hover-Lifts Rule.** Hover mengangkat 1–3px (`translateY(-1px..-3px)`) dan memperdalam shadow; tidak ada perubahan warna besar — gerak + bayangan, bukan repaint.

## Shapes

Bahasa bentuk adalah **soft & bulat presisi**: sudut besar tapi tidak playful, border tipis, dan underline marker tipis sebagai aksen.

- **Radius Scale:** sm 10px (button, side-nav item, pagination, row icon), md 14px (input, panel, role panel, scan card, alert), lg 16px (quick-card, tile strip, dropdown, role action), xl 20px (`.andon-card`, side-nav, bottom-nav), pill 999px (badge, dot, avatar, back-link, scan FAB).
- **Input Radius:** 14px — sama dengan panel, lebih kecil dari card.
- **Border:** 1px solid Line (#D4D5D5) default; card ringkas memakai #EDEEF2; Line-Strong (#A7A9AA) untuk hover/focus. Tidak ada border-left tebal sebagai aksen — aksen hanya via hairline top, bottom marker, atau rail tipis.
- **Clipping:** Tidak ada mask geometrik organik; sudut konsisten rounded, tidak ada cutout atau polygon.
- **Marker Geometry:** Bar header 3px solid coral, dash role panel 14px/14px, scan-stripe diagonal 10px (rotated -8deg, coral 20% opacity), scan-line 2px gradient, dot 8px + ring 4px, bottom marker 2px, rail aktif 3px, border-top tile 2px.

## Components

### Buttons
Potongan presisi dengan radius lembut, hover naik 1px + shadow.

- **Shape:** Rounded 10px, min-height 38px (44px di ≤640px), padding 0 16px, gap 6px, font 13px/700, transition 140–160ms.
- **Primary** (Charcoal): `bg #2D3142, text #fff, border #2D3142`. Hover → tetap charcoal, `lift -1px`, `--andon-shadow`.
- **Ghost** (Surface): `bg #fff, text ink, border #A7A9AA`. Hover → `border #2D3142, lift + shadow`.
- **Coral** (Marker): `bg #EF8354, text #2D3142, border #D96F45, shadow rgba(239,131,84,.18)`. Hover → `brightness .98, lift`. Dipakai hemat — satu per hero.
- **Danger** (Red tint): `bg #FFF1EE, text #C24132, border #FECACA`. Hover → `bg #FEE2E2, border #FCA5A5`.
- **Focus:** `outline 2px solid #4F5D75, offset 2px, radius 4px`.
- **Back Link:** pill 40px (44px mobile), border line-strong, shadow soft; hover border ink + strong lift.

### Chips & Alerts
Badge dipakai sebagai status pill, bukan filter system.

- **Badge Style:** Pill 999px, padding 3px 9px, font 11px/700, border 1px solid tint. Blue/Purple `#EFF6FF / #1E3A5F / #DBEAFE`, Green `#ECFDF5 / #065F46 / #A7F3D0`, Red `#FEF2F2 / #991B1B / #FECACA`, Yellow `#FEFCE8 / #854D0E / #FDE68A`, Gray/Cyan `#F8FAFC / #4F5D75 / #D4D5D5`, Indigo/Teal memakai surface+border token SaaS (teks masih #3730A3 / #134E4A).
- **State:** Static — tidak ada selected/unselected; warna mengkode status stok/mutasi.
- **Alert:** radius 12px, padding 11px 14px, 13px/600; success green tint, error red tint.

### Cards / Panels
Bidang putih lembut yang mengapung di silver.

- **`.andon-card`:** white, border 1px #EDEEF2, radius 20px, Card Lift; hover memperdalam shadow tanpa mengubah warna.
- **`.andon-panel`:** white, border 1px #D4D5D5, radius 14px, Soft Lift; `.andon-panel__head` padding 12px 16px, bg #FCFCF9, border-bottom line, judul 11px/800 uppercase tracking .10em warna muted.
- **Rows:** padding 11px 16px, border-bottom #F1F5F9, hover #F8FAFC; icon 34px radius 10px dengan tint status.
- **Quick Card (`.andon-q`):** radius 16px (14px di ≤560px), border #EDEEF2, padding 18px 12px 14px (14px 10px di mobile), Quick Shadow, icon 44px radius 12px bg #F8FAFC (40px/10px di mobile). Hover → lift -3px, border line-strong, icon invert ke charcoal + coral, bottom marker 2px coral.

### Inputs / Fields
Field lembut dengan background tint dan focus charcoal.

- **Style:** `bg #FBFBFD, border 1px #E8EAF0, radius 14px, padding 11px 14px, font 14px, color ink` — select punya custom chevron SVG di kanan.
- **Focus:** `bg #fff, border #2D3142, shadow 0 0 0 3px rgba(15,23,42,.06)` — tanpa glow coral.
- **Placeholder:** `#667085`.
- **Label:** 11px/700, tracking .06em, uppercase, muted #4F5D75, margin-bottom 6px.
- **Error / Disabled:** Alert error `#FEF2F2 / #991B1B`; disabled belum bertoken — fallback `opacity .55, pointer-events none`.
- **Mobile:** min-height 48px, font 15px untuk cegah zoom iOS.

### Navigation
- **Site Header:** Fixed top (body padding-top 58px), `bg #FFFFFF, border-bottom 1px #D4D5D5`, shadow `0 1px 0 rgba(15,23,42,.04)`, inner 1180px padding 10px 20px. Bar 3px **solid coral** di paling atas. Avatar 36px pill `bg #2D3142, color #EF8354`, name 13px/700, meta 10–11px/700 tracking .10em faint uppercase. Dropdown: white 96%, blur 14px saturate 1.15, radius 16px, shadow 0 8px 28px .12.
- **Side Nav (desktop >640px):** Fixed kiri, width 88px, top 70px, bottom 12px, radius 20px, `rgba(255,255,255,.82)` + blur 18px saturate 1.2, border `rgba(226,232,240,.82)`, Nav Float + inset highlight. Item 68×62 radius 12px, icon 22px, label 11px/700 .04em. Active → ink + rail 3px coral di kanan. Admin scan: lingkaran 58px coral, border 3px putih, shadow `0 6px 20px rgba(45,49,66,.20)`.
- **Bottom Nav (≤640px):** Mengambang (left/right 12px, bottom 10px), radius 20px, `rgba(255,255,255,.88)` + blur 18px, border line, shadow `0 -2px 0 .03 / 0 8px 32px .12`, safe-area aware. Item 52px, icon 22px, label 11px/700. Active → ink + underline 2px coral. Scan (admin): 58px coral, border 3px putih, `margin-top -18px`.
- **FAB Tambah Barang:** 56px pill charcoal, fixed kanan 16px di atas bottom-nav; hover lift -2px + shadow lebih dalam.
- **Pagination:** 34px min, radius 10px, border line, bg surface. Hover → surface-soft + line-strong; active `bg #2D3142, text #fff, border ink`.
- **Print:** navigasi, FAB, back-link disembunyikan; background putih; card tanpa shadow.

### Role Panel & Tiles (Dashboard)
Panel peran adalah wajah dashboard: konteks gudang + aksi cepat.

- **Role Panel:** grid 0.92fr/1.08fr, padding 18px, radius 14px (18px di ≤560px), border `rgba(226,232,240,.82)`, Soft Lift, overflow hidden. Dashed coral 3px (14px on/14px off) di atas. Latar: foto `adminbg.jpg` / `staffbg.jpg` / `pimpinanbg.jpg` cover center, `filter: blur(3px) scale(1.02)`; scrim putih bergradasi di sisi copy (kiri→kanan; atas→bawah saat ≤980px) + text-shadow putih tipis agar terbaca. Copy h1 clamp 22–28px/800/-.04em (16px di ≤560px), p 13px/1.5 muted (disembunyikan di ≤560px).
- **Role Actions:** 2×2 grid, gap 12px, dipisah garis silang coral 2px (opacity .8). Tiap aksi: min-height 110px, padding 14px, radius 16px, putih, border `rgba(226,232,240,.9)`, Quick Shadow, badge angka melayang dan ikon besar samar di kanan. Hover → lift 2px, border line-strong, shimmer 110deg melintas, bottom marker 2px coral, badge angka invert ke charcoal + coral, ikon besar menguat ke ink. ≤560px jadi rail horizontal scroll-snap berisi pill 44px (badge kecil, deskripsi disembunyikan).
- **Tiles Strip:** satu kontainer radius 16px, border line, Tile Stack shadow; tile min-height 108px, padding 16px 16px 12px, dipisah border line-strong. Kolom pertama flex 1.35 dan value 36px; lainnya 28px/800/-.05em. Tile navy = gradient 135deg charcoal → blue-slate (hover dibalik), tile coral = border-top 2px coral, tile red = border-top 2px red + value red.
- **Quick Grid:** 6 kolom (admin) / 5 (staff); kartu quick dengan marker coral saat hover (lihat Cards).

### Scan Card (Signature Component)
Kartu charcoal magnetik untuk aksi scan.

- **Style:** `bg #2D3142, text #fff, radius 14px, padding 18px, Shadow Strong`, overflow hidden, `min-height: 100%`.
- **Marker:** `::after` repeating coral stripe 10px/10px (`rgba(239,131,84,.2)`, rotate -8deg) di corner; `::before` scan-line 2px gradient coral yang sweep sekali (2.2s, delay 1.2s, forwards) — respects `prefers-reduced-motion`.
- **Label:** 10px/800 tracking .14em coral + 8px dot + ring `rgba(239,131,84,.18)`.
- **CTA:** 12px/800 tracking .06em coral, gap melebar 8→12px saat hover. Hover card lift -2px.
- **Light variant (`.andon-scan--light`):** putih + border line; stripe coral 35% opacity; CTA blue-slate.

### Motion
- **Entrance:** `andon-in` / `andon-page-in` — translateY 6px → 0, opacity 0 → 1, 0.35–0.45s `cubic-bezier(.16,1,.3,1)`, stagger 0.05–0.06s per tile/quick item.
- **State:** 140–180ms untuk background/border/transform/shadow.
- **Scan line:** 2.2s sekali, delay 1.2s.
- **Reduced motion:** semua entrance, shimmer, dan scan-line dimatikan (`prefers-reduced-motion: reduce`).

## Do's and Don'ts

### Do:
- **Do** pakai coral hanya sebagai marker presisi (≤3px line / 6–8px dot / scan-line / 2px bottom marker) — raritasnya adalah sinyal.
- **Do** jaga halaman di silver #BFC0C0; putih hanya untuk permukaan terangkat.
- **Do** pertahankan radius 10–20px dan shadow dengan offset+blur — soft & bulat, bukan kotak keras.
- **Do** buat input 48px di mobile dan button 44px — thumb-friendly di lorong rak.
- **Do** pakai Instrument Sans 800 dengan tracking negatif untuk judul; body 1.5 untuk scan cepat.
- **Do** blok teks tetap terbaca di atas foto peran: blur 3px + scrim putih + text-shadow putih.
- **Do** pakai blur hanya di dropdown, side-nav, bottom-nav, role panel, dan hover quick-card.
- **Do** hormati `prefers-reduced-motion` — matikan entrance, shimmer, dan scan-line.

### Don't:
- **Don't** pakai coral sebagai background luas, fill section, atau border tebal — itu menghancurkan hierarki marker.
- **Don't** pakai `border-left` atau `border-right` tebal (>1px) sebagai aksen pada card/list — aksen hanya hairline top, bottom marker, atau rail tipis.
- **Don't** buat shadow tanpa offset atau tanpa blur (halo dekoratif / hard 4px block) — kecuali lapisan tile-stack yang disengaja.
- **Don't** tambah kicker/eyebrow di atas heading di luar `.andon-kicker` hero yang sudah ada — heading harus berdiri sendiri.
- **Don't** pakai gradient text, glass/blur dekoratif di card biasa, atau shadow berwarna selain coral glow.
- **Don't** pakai monospace untuk gaya "teknis" di luar kode/numerik tabular — Instrument Sans adalah voice sistem.
- **Don't** invent warna di luar palet (coral/charcoal/blue-slate/green/red + indigo/teal sekunder) — sekunder baru harus lewat DESIGN.md.
- **Don't** kembalikan palet lama parchment `#F6F1E8` + amber `#F7D60A`; keduanya sudah tidak dipakai kode.

## Known Token Debt

Dokumen ini mengikuti **nilai yang benar-benar berjalan** di `resources/css/app.css` dan `dashboard.css`. Beberapa nama/angka masih warisan dan sengaja tidak diubah agar tidak memicu refactor CSS besar:

- Nama token tetap `--andon-amber` (nilai coral #EF8354) dan `--andon-navy` (nilai blue-slate #4F5D75). Dokumentasi menyebut "coral" untuk nilai visualnya.
- Nama `--coral-glow` justru menyimpan coral solid (#EF8354), sedangkan halo transparan ada di `--andon-amber-glow` — namanya tertukar secara semantik.
- Sebagian shadow (card, quick, nav) masih memakai `rgba(15,23,42,…)` meski ink sekarang #2D3142.
- Badge dan alert masih memakai tint Tailwind lama (#ECFDF5, #FEF2F2, #EFF6FF, #FEFCE8) alih-alih `--andon-green-surface` / `--andon-red-surface`; teks `.badge-indigo`/`.badge-teal` juga masih #3730A3 / #134E4A.
- `dashboard.css` masih menyebut dirinya "light clean" — nama internal, bukan palet.

Jalur upgrade: saat CSS dirapikan, ganti nama token + samakan rgb shadow + tokenisasi tint badge/alert dalam satu PR, lalu perbarui DESIGN.md dan `.impeccable/design.json` bersamaan.

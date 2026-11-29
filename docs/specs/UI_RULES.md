# UI_RULES.md

## Prinsip UI PuskesMap

Tujuan: antarmuka **PuskesMap** yang rapi, lega, enak dipandang (*Civic-Health Soft Bento*, *OneMap WebGIS*, dan *Landing Page* Kota Bogor), sekaligus tetap aksesibel dan mudah dipakai di desktop maupun seluler.

Aturan dibagi menjadi dua bagian sederhana:
1. **Standar Wajib (Kegunaan & Aksesibilitas / WCAG 2.2):** tidak dikorbankan saat mengeksplorasi gaya visual.
2. **Panduan Kreativitas & Estetika (Fleksibel):** memberi ruang penuh untuk gradien halus, kartu bento tanpa border (*borderless soft-shadow*), *glass/backdrop-blur* secukupnya, komposisi asimetris, dan aksen warna terukur selama tidak menjadi *AI slop* atau berantakan.

---

### 1. Standar Wajib: Kegunaan & Aksesibilitas (WCAG 2.2)
- Kontras teks terbaca (minimal `4.5:1` untuk teks normal, `3:1` untuk teks besar dan batas komponen interaktif).
- Fokus keyboard selalu terlihat (`outline` aksen `2px`, `offset` `2px`) dan tidak tertutup elemen lain.
- Status tidak hanya mengandalkan warna — selalu sertakan teks label (contoh: `IGD 24 Jam`, `Padat`, `Sedang`, `Rendah`, `Buka`).
- Target sentuh tombol dan input interaktif nyaman dipakai (`>= 44px` pada kontrol utama, dengan jarak yang cukup agar tidak salah ketuk).
- Setiap field form memiliki `<label>` permanen; *placeholder* tidak menggantikan label.
- Pesan error validasi menjelaskan masalah secara jelas, ditaruh langsung di bawah field terkait, dan terhubung dengan `aria-invalid` + `aria-describedby`.
- Umpan balik dinamis (sukses, error, memuat) memakai `role="alert"` atau `aria-live="polite"`.
- Semua fungsi utama dapat diakses via keyboard dengan HTML semantik (`<button>` untuk aksi, `<a>` untuk navigasi, urutan heading logis, `lang="id"`).
- Layout responsif mulai `320px–360px` tanpa *horizontal overflow* halaman; ukuran huruf memakai `rem`.
- Hormati `prefers-reduced-motion` pada animasi dan transisi.
- Form login mendukung paste dan *password manager* (`autocomplete="username"` dan `"current-password"`).

---

### 2. Kebebasan Visual & Anti-Slop (Ruang Kreatif)
Bagian ini menggantikan larangan kaku sebelumnya agar kreativitas desain Bento, WebGIS, dan Landing Page tidak terkekang:

- **Tema Terang & Konsisten:** gunakan *light mode* yang sejuk (seperti kanvas `#EEF3F2` / `#F4F7F6` di balik kartu putih `#FFFFFF`), bukan dark mode acak.
- **Bento *Borderless* & Elevasi Lembut Diperbolehkan:** kartu bento, sidebar kapsul, dan search pill boleh tampil bersih tanpa garis border kaku (`shadow-[0_8px_24px_rgba(0,121,121,0.05)]` / `--shadow-soft`) atau memakai garis tipis 1px bila membantu keterbacaan tabel/input.
- **Gradien & Aksen Hangat Diperbolehkan Secara Terukur:** gradien khas PuskesMap (mis. `from-primary to-primary-dark` / `from-[#138282] via-primary to-primary-dark`) dan aksen hangat (`--warm`, `card-peach`, `#E37434` pada Landing Page) bebas digunakan untuk kartu sorotan utama, tombol CTA, dan *sparkline* agar halaman tidak terlihat datar/generik.
- **Transparansi & *Backdrop Blur* Halus Diperbolehkan:** elemen melayang seperti topbar mobile sticky, panel peta OneMap, chip di atas peta, dan overlay wash lembut (`bg-white/95 backdrop-blur-md`, `bg-surface-mint/60`, `bg-primary/10`) diperbolehkan selama kontras teks tetap terjaga.
- **Banner Notifikasi & Kartu Info Rapi Diperbolehkan:** pesan status sukses/error atau ringkasan boleh tampil sebagai banner/kartu yang menyatu dengan gaya Bento, bukan dipaksa menjadi teks polos yang terasa mentah.
- **Ikon & Visual Pendukung:** gunakan satu set ikon konsisten (`Lucide Icons` lewat `mallardduck/blade-lucide-icons` / `lucide` atau ikon SVG ringkas yang seragam) bersama lingkaran tint (`bg-surface-mint`), *mini sparkline*, dan visualisasi `Chart.js` jika membantu pemahaman cepat.
- **Hindari *AI Slop*:**
  - Dilarang memakai emoji di UI maupun kode.
  - Jangan membuat ilustrasi/stiker SVG dekoratif rumit buatan AI atau menautkan URL gambar eksternal acak.
  - Jangan menampilkan catatan teknis/metodologi internal (seperti komentar kode, referensi query PostGIS mentah, atau jejak percakapan AI) sebagai teks mentah di antarmuka pengguna kecuali memang diminta khusus sebagai fitur halaman.
  - Pertahankan ritme dan *whitespace* yang lega agar layar tetap tenang (*not cluttered*).

---

### 3. Komposisi, Skala & Token Desain
- **Lebar Container Fleksibel Sesuai Konteks:**
  - Shell dashboard analitik/admin: nyaman hingga `max-w-[1440px]` agar grid Bento asimetris (seperti `6 + 3 + 3` dan `7 + 5`) bernapas lega.
  - Peta interaktif `/peta`: penuh viewport (`100dvh`) dengan drawer/panel fokus peta yang tidak menghalangi titik puskesmas.
  - Halaman publik/baca: `max-w-[1120px]`–`max-w-[1200px]` dengan teks bacaan tetap nyaman.
- **Tipografi & Angka:** `Plus Jakarta Sans` (`resources/css/app.css`). Kolom angka, skor PSW, jarak, dan persentase memakai `tabular-nums` agar lurus vertikal.
- **Radius Ramah:** kontrol form dan input (`rounded-xl` / `12px`), kartu bento dan panel (`rounded-[20px]`–`rounded-[28px]`), serta kapsul pill (`rounded-full`) untuk tombol aksi, *search bar*, tab mode, dan *filter chip*.
- **Palet Warna PuskesMap:** tersedia dalam dua lapisan yang saling melengkapi di [`resources/css/app.css`](../../resources/css/app.css) dan [`DESIGN_SPEC.md`](./DESIGN_SPEC.md):
  - **Token Utilitas `@theme` (Landing Page & Bento `HEAD`):** `primary` (`#007979`), `primary-dark` (`#0b5c5c`), `accent` (`#e37434`), `ink` (`#1d2b2b`), `surface-mint` (`#e8f4f2`), `card-peach` (`#ffe2af`), `card-mint` (`#cfedea`), `muted` (`#616f6f`), `input` (`#f7f7f7`).
  - **Variabel Semantik CSS (`:root`):** `--base` (`#FFFFFF`), `--surface` (`#F4F7F6`), `--text` (`#111C24`), `--text-muted` (`#4E5D6C`), `--border` (`#E1E7EC`), `--border-control` (`#7B8A97`), `--accent` (`#0A6663`), `--accent-hover` (`#074E4C`), `--accent-tint` (`#E8F4F2`), `--warm` (`#B54708`), `--warm-tint` (`#FEF3E6`), `--error` (`#B42318`), `--success` (`#157347`), `--warning` (`#B54708`), `--shadow-soft`, `--shadow`.
  - Gunakan variabel CSS atau kelas `@theme` PuskesMap di atas secara konsisten; hindari warna hardcode acak di luar palet proyek.

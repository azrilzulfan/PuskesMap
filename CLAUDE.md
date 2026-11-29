# Panduan Agen AI — PuskesMap

Repositori Laravel ini adalah bagian dari workspace **PuskesMap** (`../`).

Sebelum melakukan perubahan kode apa pun, patuhi secara berurutan:
1. [`../AGENTS.md`](../AGENTS.md) — SOP kerja 4 langkah, klasifikasi task, dan standar penulisan kode.
2. [`../PROJECT_STATE.md`](../PROJECT_STATE.md) — Status task fokus aktif per anggota tim.
3. [`../TASK_LIST.md`](../TASK_LIST.md) — Rencana task aktif & acceptance criteria.
4. [`./docs/TEAM_GUIDE.md`](./docs/TEAM_GUIDE.md) — Pembagian area tim dan kontrak data 2025–2026.
5. [`./docs/specs/TECH_SPEC.md`](./docs/specs/TECH_SPEC.md) & [`./docs/specs/UI_RULES.md`](./docs/specs/UI_RULES.md) — Spesifikasi teknis & aturan UI.

Catatan lingkungan lokal:
- Di Windows PowerShell, gunakan `npm.cmd` (bukan `npm`).
- Pengujian Pest (`php artisan test`) terisolasi ke database PostgreSQL/PostGIS lokal `puskesmap_test` lewat `.env.testing` (jangan ubah `phpunit.xml`).

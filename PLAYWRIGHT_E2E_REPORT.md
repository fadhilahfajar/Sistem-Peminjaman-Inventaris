# Playwright E2E Test Report

**Proyek**: Sistem Peminjaman & Inventaris Barang Tim IT
**Tanggal**: 2026-12-02
**Durasi total**: 67,2 detik (1m 7s)
**Browser**: Chromium (headless)
**Mode**: Serial (1 worker)

## Ringkasan Eksekusi

| Metrik | Nilai |
|--------|-------|
| Total tes | 17 |
| Lulus (passed) | 17 |
| Gagal (failed) | 0 |
| Dilewati (skipped) | 0 |
| Flaky | 0 |

## Detail Tes

### Kiosk (1-kiosk.spec.js) — 11 tes

| # | Tes | Durasi | Status |
|---|-----|--------|--------|
| 1 | UI-01: beranda kiosk menampilkan tiga aksi utama | 4.3s | ✅ |
| 2 | BUG: popup pemilih barang /pinjam menampilkan daftar barang | 3.8s | ✅ |
| 3 | T-02 + UI-01: alur pinjam via UI, stok turun, kode tersimpan di halaman selesai | 7.5s | ✅ |
| 4 | UI-02: tekan Ajukan Peminjaman dua kali cepat hanya satu transaksi | 3.4s | ✅ |
| 5 | T-35: teks `<script>` tampil sebagai teks, bukan dieksekusi | 6.5s | ✅ |
| 6 | T-16: kartu peminjaman menampilkan batas kembali dan status sisa | 1.8s | ✅ |
| 7 | UI-03: kode pinjam tidak pernah di URL, storage, cookie, atau riwayat | 2.5s | ✅ |
| 8 | UI-05: layout 360px dan 768px tidak ada overflow horizontal | 2.1s | ✅ |
| 9 | UI-07: keadaan memuat dan keadaan kosong tampil | 2.0s | ✅ |
| 10 | T-07: alur klaim pengembalian sebagian lalu admin verifikasi | 3.3s | ✅ |
| 11 | T-06: kode salah tidak membocorkan data; 5x gagal mengunci pencarian | 3.2s | ✅ |

### Admin (2-admin.spec.js) — 6 tes

| # | Tes | Durasi | Status |
|---|-----|--------|--------|
| 12 | T-01: rute admin tanpa sesi dialihkan ke login; API admin membalas 401 | 1.1s | ✅ |
| 13 | T-41: laporan PDF admin (4 jenis) membalas PDF | 9.1s | ✅ |
| 14 | T-30: form barang admin menolak tanpa kategori aktif | 2.8s | ✅ |
| 15 | T-32: tipe peminjam kiosk hanya menerima karyawan atau magang | 1.1s | ✅ |
| 16 | T-33: halaman stok rusak admin render daftar tanpa crash | 2.5s | ✅ |
| 17 | T-13 + UI-04: admin verifikasi klaim lalu kartu kiosk menampilkan catatan admin | 5.9s | ✅ |

## Perbaikan yang Dilakukan

1. **BUG test**: Tambah `.first()` pada locator `getByRole('button', { name: '+ Pilih' })` (strict mode violation, 5 elemen).
2. **T-06**: Ganti percobaan format salah `PJM-AAAAA0` → 6 percobaan `PJM-BBBBB${i}` supaya lockout benar (5 gagal + 1 kunci).
3. **T-13**: 
   - Locator klik kode klaim: `getByText()` → `getByRole('cell')` (visibilitas).
   - Tambah klik konfirmasi "Ya, Simpan" pada modal.
   - Ganti assert toast (transien) → assert status permanen `/Diverifikasi.*oleh/`.
   - Tambah `test.beforeAll` panggil endpoint test-only `POST /api/kiosk/test/clear-kiosk-lock` untuk bersihkan lockout sisa T-06.
   - Verifikasi manual dengan mismatch (Rusak=1) supaya field catatan admin muncul, isi catatan, verifikasi catatan tampil di kiosk card.
4. **Backend**: Tambah route test-only `POST /api/kiosk/test/clear-kiosk-lock` (hanya env `local`/`testing`) untuk clear rate limiter kiosk lookup.

## Environment

- Backend: Laravel 13, PHP 8.4, MySQL 8.4 (dev DB `inventaris_it_dev`)
- Frontend: Vue + Vite + Tailwind, port 5173 (proxy `/api`, `/sanctum` → backend 8000)
- Akun E2E admin: `uji-e2e` / `password123`
- K-x defaults: `kiosk_lookup_maks_gagal=5`, `kiosk_lookup_kunci_menit=5`

## Artefak

- JSON hasil: `frontend/test-results/hasil.json`
- Screenshot/trace gagal: `frontend/test-results/*-chromium/`
- State antar tes: `frontend/test-results/state.json`
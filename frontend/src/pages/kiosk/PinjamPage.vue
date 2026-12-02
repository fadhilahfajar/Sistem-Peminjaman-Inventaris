<script setup>
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { kioskApi } from '@/api'
import FormField from '@/components/FormField.vue'
import InputJumlah from '@/components/InputJumlah.vue'
import Memuat from '@/components/Memuat.vue'
import PemilihBarang from '@/components/kiosk/PemilihBarang.vue'
import PesanGalat from '@/components/PesanGalat.vue'
import StatusKosong from '@/components/StatusKosong.vue'
import TombolBesar from '@/components/TombolBesar.vue'
import { useGalat } from '@/composables/useGalat'
import { useKioskStore } from '@/stores/kiosk'
import { useNotifikasiStore } from '@/stores/notifikasi'
import { gabungkanKeKeranjang } from '@/utils/pemilihBarang'
import { hariIniYmd, tambahHariYmd } from '@/utils/tanggal'
import { normalisasiTelepon, validasiFormPinjam } from '@/utils/validasiPinjam'

const route = useRoute()
const router = useRouter()
const kioskStore = useKioskStore()
const notifikasi = useNotifikasiStore()
const { errors, pesanGalat, memuat: sedangKirim, tanganiGalat, bersihkan } = useGalat()

// Kunci Idempotensi UUID dibuat saat formulir dibuka (DESAIN 10.6, FR-K-02)
const idempotencyKey = ref(crypto.randomUUID())

// Data konfigurasi & referensi
const sedangMemuatAwal = ref(true)
const daftarDivisi = ref([])
const daftarBarang = ref([])
const maksDurasiAwal = ref(7)
const maksBookingHari = ref(7)

// Popup pemilih barang (pilihan sementara hidup di dalam komponen popup)
const modalPilihBarangTerbuka = ref(false)

// Keranjang barang: list of { item_id, nama, tersedia, qty }
const keranjang = ref([])

// Isian formulir
const form = ref({
  nama_peminjam: '',
  division_id: '',
  tipe_peminjam: 'karyawan',
  telepon: '',
  keperluan: '',
  tanggal_pinjam: hariIniYmd(),
  batas_kembali: tambahHariYmd(hariIniYmd(), 7),
})

const ringkasanKurang = ref('')

const hariIni = computed(() => hariIniYmd())
const tanggalPinjamMaks = computed(() => tambahHariYmd(hariIni.value, maksBookingHari.value))
const batasKembaliMaks = computed(() =>
  tambahHariYmd(form.value.tanggal_pinjam || hariIni.value, maksDurasiAwal.value),
)

const configValidasi = computed(() => ({
  hariIni: hariIni.value,
  maks_booking_hari: maksBookingHari.value,
  maks_durasi_awal_hari: maksDurasiAwal.value,
}))
const galatForm = computed(() =>
  validasiFormPinjam({ ...form.value, items: keranjang.value }, configValidasi.value),
)
const formValid = computed(() => Object.keys(galatForm.value).length === 0)
const panjangKeperluan = computed(() => [...form.value.keperluan.trim()].length)

const apakahPemesanan = computed(() => {
  return form.value.tanggal_pinjam && form.value.tanggal_pinjam > hariIni.value
})

const totalUnitKeranjang = computed(() => {
  return keranjang.value.reduce((total, item) => total + (Number(item.qty) || 0), 0)
})

// Sinkronkan batas_kembali saat tanggal_pinjam berubah
watch(
  () => form.value.tanggal_pinjam,
  (tglBaru) => {
    if (!tglBaru) return
    if (form.value.batas_kembali < tglBaru) {
      form.value.batas_kembali = tglBaru
    } else {
      const maks = tambahHariYmd(tglBaru, maksDurasiAwal.value)
      if (form.value.batas_kembali > maks) {
        form.value.batas_kembali = maks
      }
    }
  },
)

async function muatDataAwal() {
  sedangMemuatAwal.value = true
  bersihkan()

  try {
    const [resConfig, resDivisi, resBarang] = await Promise.all([
      kioskApi.getConfig().catch(() => ({ data: {} })),
      kioskApi.getDivisions(),
      kioskApi.getItems(),
    ])

    if (resConfig.data?.data) {
      const cfg = resConfig.data.data
      maksDurasiAwal.value = Number(cfg.maks_durasi_awal_hari) || 7
      maksBookingHari.value = Number(cfg.maks_booking_hari) || 7
    }

    form.value.batas_kembali = tambahHariYmd(form.value.tanggal_pinjam, maksDurasiAwal.value)
    daftarDivisi.value = resDivisi.data?.data || []
    daftarBarang.value = resBarang.data?.data || []

    // Pre-fill barang dari query parameter ?item_id=X (misal dari katalog)
    const itemIdParam = Number(route.query.item_id)
    if (itemIdParam) {
      const barangTarget = daftarBarang.value.find((b) => b.id === itemIdParam)
      if (barangTarget && barangTarget.tersedia > 0) {
        tambahKeKeranjang(barangTarget)
      }
    }
  } catch (err) {
    tanganiGalat(err)
  } finally {
    sedangMemuatAwal.value = false
  }
}

function tambahKeKeranjang(barang) {
  const ada = keranjang.value.find((k) => k.item_id === barang.id)
  if (!ada) {
    keranjang.value.push({
      item_id: barang.id,
      nama: barang.nama,
      tersedia: barang.tersedia,
      qty: 1,
    })
  }
}

function fotoBarang(itemId) {
  return daftarBarang.value.find((b) => b.id === itemId)?.foto_url || null
}

function hapusDariKeranjang(itemId) {
  keranjang.value = keranjang.value.filter((k) => k.item_id !== itemId)
}

function bukaPemilihBarang() {
  modalPilihBarangTerbuka.value = true
}

function konfirmasiPilihBarang(barangDipilih) {
  const sebelum = keranjang.value.length
  keranjang.value = gabungkanKeKeranjang(keranjang.value, barangDipilih)
  const ditambah = keranjang.value.length - sebelum
  modalPilihBarangTerbuka.value = false
  if (ditambah > 0) notifikasi.tampilkan(`${ditambah} barang ditambahkan`)
}

// Kembalikan fokus ke formulir setelah popup ditutup (termasuk lewat Tutup/Esc).
watch(modalPilihBarangTerbuka, (buka, sebelumnya) => {
  if (sebelumnya && !buka) {
    nextTick(() => document.getElementById('tambah-barang')?.focus())
  }
})

// Urutan kolom dipakai untuk ringkasan dan fokus ke kolom pertama yang salah.
const URUTAN_KOLOM = [
  'items',
  'nama_peminjam',
  'division_id',
  'tipe_peminjam',
  'telepon',
  'keperluan',
  'tanggal_pinjam',
  'batas_kembali',
]
const LABEL_KOLOM = {
  items: 'barang',
  nama_peminjam: 'nama',
  division_id: 'divisi',
  tipe_peminjam: 'tipe peminjam',
  telepon: 'Nomor WhatsApp',
  keperluan: 'keperluan',
  tanggal_pinjam: 'tanggal pinjam',
  batas_kembali: 'batas kembali',
}
const FOKUS_KOLOM = {
  items: 'tambah-barang',
  nama_peminjam: 'nama_peminjam',
  division_id: 'division_id',
  tipe_peminjam: 'tipe_karyawan',
  telepon: 'telepon',
  keperluan: 'keperluan',
  tanggal_pinjam: 'tanggal_pinjam',
  batas_kembali: 'batas_kembali',
}

function urutanGalat(galat) {
  return Object.keys(galat).sort(
    (a, b) => URUTAN_KOLOM.indexOf(a) - URUTAN_KOLOM.indexOf(b),
  )
}

function labelKolom(kunci) {
  if (kunci.startsWith('items.')) return 'jumlah barang'
  return LABEL_KOLOM[kunci] || kunci
}

function fokusKolom(kunci) {
  const id = kunci.startsWith('items.')
    ? `qty-${kunci.split('.')[1]}`
    : FOKUS_KOLOM[kunci]

  if (id) document.getElementById(id)?.focus()
}

function tampilkanRingkasanDanFokus(galat) {
  const kunci = urutanGalat(galat)
  if (kunci.length === 0) {
    ringkasanKurang.value = ''
    return
  }

  ringkasanKurang.value = `Lengkapi dulu: ${kunci.map(labelKolom).join(', ')}`
  fokusKolom(kunci[0])
}

function validasiKlien() {
  bersihkan()
  errors.value = { ...galatForm.value }

  if (Object.keys(errors.value).length === 0) {
    ringkasanKurang.value = ''
    return true
  }

  tampilkanRingkasanDanFokus(errors.value)
  return false
}

watch(
  [form, keranjang],
  () => {
    if (ringkasanKurang.value || Object.keys(errors.value).length > 0) {
      bersihkan()
      ringkasanKurang.value = ''
    }
  },
  { deep: true },
)

// Aksi "Batalkan & Keluar": buang isian/sesi kiosk seperti idle reset sebelum pulang.
function batalkanDanKeluar() {
  kioskStore.resetSesi()
  router.replace('/')
}

async function kirimForm() {
  if (sedangKirim.value) return
  if (!validasiKlien()) return

  sedangKirim.value = true

  const payload = {
    nama_peminjam: form.value.nama_peminjam.trim(),
    division_id: Number(form.value.division_id),
    tipe_peminjam: form.value.tipe_peminjam.trim(),
    telepon: normalisasiTelepon(form.value.telepon),
    keperluan: form.value.keperluan.trim(),
    tanggal_pinjam: form.value.tanggal_pinjam.trim(),
    batas_kembali: form.value.batas_kembali.trim(),
    items: keranjang.value.map((k) => ({
      item_id: k.item_id,
      qty: Number(k.qty),
    })),
    idempotency_key: idempotencyKey.value,
  }

  try {
    const res = await kioskApi.buatLoan(payload)
    const dataHasil = res.data?.data

    // Simpan hasil ke store kiosk (dalam memori)
    kioskStore.setPinjamSelesai(dataHasil)

    // Arahkan ke halaman selesai
    await router.push('/pinjam/selesai')
  } catch (err) {
    tanganiGalat(err)

    if (err.response?.status === 422) {
      tampilkanRingkasanDanFokus(errors.value)
    } else {
      ringkasanKurang.value = ''
    }

    // Jika terjadi konflik stok (409), muat ulang daftar barang agar stok terbaru tampil
    if (err.response?.status === 409) {
      try {
        const resBarang = await kioskApi.getItems()
        daftarBarang.value = resBarang.data?.data || []
        // Perbarui ketersediaan di keranjang
        for (const item of keranjang.value) {
          const fresh = daftarBarang.value.find((b) => b.id === item.item_id)
          if (fresh) {
            item.tersedia = fresh.tersedia
          }
        }
      } catch {
        // Abaikan kegagalan refresh
      }
    }
  } finally {
    sedangKirim.value = false
  }
}

onMounted(() => {
  muatDataAwal()
})
</script>

<template>
  <div class="space-y-6 max-w-4xl mx-auto py-2 md:py-4">
    <!-- Header Halaman -->
    <div class="pb-4 border-b border-[#E6E0D5]">
      <h1 class="text-2xl md:text-3xl font-medium text-[#1F1B16]">
        Formulir Peminjaman Barang
      </h1>
      <p class="text-sm text-[#5E554A] mt-1">
        Isi keranjang barang dan identitas peminjam secara mandiri
      </p>
    </div>

    <!-- Status Memuat Data Awal -->
    <div v-if="sedangMemuatAwal" class="py-12">
      <Memuat tipe="skeleton" :baris="6" teks="Menyiapkan formulir peminjaman..." />
    </div>

    <!-- Formulir Utama -->
    <form v-else class="space-y-6" @submit.prevent="kirimForm">
      <!-- Pesan Peringatan Galat Umum -->
      <PesanGalat
        v-if="pesanGalat"
        judul="Perhatian"
        :pesan="pesanGalat"
      />

      <p
        v-if="ringkasanKurang"
        class="p-4 rounded-xl bg-[#FBF5E6] border border-[#E6D4A8] text-[#8A5A0A] text-sm font-medium"
        role="status"
        aria-live="polite"
      >
        {{ ringkasanKurang }}
      </p>

      <!-- Bagian 1: Keranjang Barang -->
      <section class="bg-[#FDFBF7] p-6 md:p-8 rounded-2xl border border-[#E6E0D5] shadow-[0_1px_2px_rgba(31,27,22,0.03)] space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-[#E6E0D5]">
          <div class="flex items-start gap-3">
            <span class="mt-0.5 inline-flex items-center justify-center min-w-[28px] h-7 px-1.5 rounded-lg bg-[#EFEAE1] border border-[#E6E0D5] font-mono tabular-nums text-xs font-medium text-[#5E554A] shrink-0">
              01
            </span>
            <div>
              <h2 class="text-lg md:text-xl font-medium text-[#1F1B16]">
                Keranjang Barang Inventaris
              </h2>
              <p class="text-xs md:text-sm text-[#5E554A] mt-0.5">
                Pilih perangkat dan tentukan jumlah unit yang dibutuhkan
              </p>
            </div>
          </div>

          <TombolBesar
            id="tambah-barang"
            varian="aksen"
            ukuran="sedang"
            class="self-start sm:self-auto"
            :dinonaktifkan="sedangKirim"
            @click="bukaPemilihBarang"
          >
            + Tambah Barang
          </TombolBesar>
        </div>

        <!-- Daftar Barang di Keranjang -->
        <div v-if="keranjang.length > 0" class="divide-y divide-[#E6E0D5]">
          <div
            v-for="(item, idx) in keranjang"
            :key="item.item_id"
            class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
          >
            <div class="flex items-center gap-4 min-w-0">
              <!-- Thumbnail Foto Barang -->
              <div class="w-14 h-14 rounded-xl overflow-hidden bg-[#EFEAE1] border border-[#E6E0D5] shrink-0 flex items-center justify-center">
                <img
                  v-if="fotoBarang(item.item_id)"
                  :src="fotoBarang(item.item_id)"
                  :alt="item.nama"
                  width="56"
                  height="56"
                  class="w-full h-full object-cover"
                  loading="lazy"
                />
                <svg v-else class="w-5 h-5 text-[#7B7266]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
              </div>

              <div class="space-y-1 min-w-0">
                <h3 class="font-medium text-[#1F1B16] text-base truncate">
                  {{ item.nama }}
                </h3>
                <p class="text-xs text-[#5E554A] font-mono tabular-nums">
                  Stok tersedia: <strong class="font-medium text-[#1F1B16]">{{ item.tersedia }}</strong> unit
                </p>
                <p
                  v-if="errors[`items.${idx}.qty`]"
                  class="text-xs font-medium text-[#B9382C]"
                >
                  {{ errors[`items.${idx}.qty`][0] }}
                </p>
              </div>
            </div>

            <!-- Stepper Jumlah & Tombol Hapus -->
            <div class="flex items-center gap-3 self-end sm:self-auto">
              <InputJumlah
                :id="`qty-${idx}`"
                v-model="item.qty"
                :min="1"
                :max="item.tersedia"
                :dinonaktifkan="sedangKirim"
              />

              <button
                type="button"
                :disabled="sedangKirim"
                class="min-h-[44px] min-w-[44px] flex items-center justify-center text-[#7B7266] hover:text-[#B9382C] hover:bg-[#FDF1EF] rounded-xl transition-colors duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] cursor-pointer disabled:opacity-50 focus-visible:outline-2 focus-visible:outline-[#A35A18]"
                aria-label="Hapus barang dari keranjang"
                @click="hapusDariKeranjang(item.item_id)"
              >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
              </button>
            </div>
          </div>

          <div class="pt-4 flex justify-between items-center text-xs font-mono tabular-nums text-[#5E554A]">
            <span>Total barang: {{ keranjang.length }} jenis</span>
            <span class="text-sm text-[#1F1B16] font-medium">Total: {{ totalUnitKeranjang }} unit</span>
          </div>
        </div>

        <!-- Keranjang Kosong -->
        <div v-else class="py-6">
          <StatusKosong
            judul="Keranjang Masih Kosong"
            pesan="Belum ada barang inventaris yang dipilih. Tekan tombol di bawah untuk memilih dari katalog."
          >
            <TombolBesar
              varian="aksen"
              ukuran="sedang"
              :dinonaktifkan="sedangKirim"
              @click="bukaPemilihBarang"
            >
              Pilih Barang dari Katalog
            </TombolBesar>
          </StatusKosong>
          <p v-if="errors.items" class="text-xs font-medium text-[#B9382C] text-center mt-2">
            {{ errors.items[0] }}
          </p>
        </div>
      </section>

      <!-- Bagian 2: Data Diri Peminjam -->
      <section class="bg-[#FDFBF7] p-6 md:p-8 rounded-2xl border border-[#E6E0D5] shadow-[0_1px_2px_rgba(31,27,22,0.03)] space-y-6">
        <div class="flex items-start gap-3 pb-4 border-b border-[#E6E0D5]">
          <span class="mt-0.5 inline-flex items-center justify-center min-w-[28px] h-7 px-1.5 rounded-lg bg-[#EFEAE1] border border-[#E6E0D5] font-mono tabular-nums text-xs font-medium text-[#5E554A] shrink-0">
            02
          </span>
          <div>
            <h2 class="text-lg md:text-xl font-medium text-[#1F1B16]">
              Identitas Peminjam
            </h2>
            <p class="text-xs md:text-sm text-[#5E554A] mt-0.5">
              Data peminjam yang bertanggung jawab atas perangkat inventaris
            </p>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
          <!-- Nama Lengkap -->
          <FormField
            id="nama_peminjam"
            label="Nama Lengkap"
            wajib
            :galat="errors.nama_peminjam?.[0]"
          >
            <input
              id="nama_peminjam"
              v-model="form.nama_peminjam"
              type="text"
              maxlength="100"
              placeholder="Contoh: Budi Santoso"
              :disabled="sedangKirim"
              class="w-full min-h-[44px] px-4 bg-[#F7F4EE] focus:bg-[#FDFBF7] border border-[#E6E0D5] rounded-xl text-sm text-[#1F1B16] placeholder:text-[#7B7266] focus:outline-none focus:border-[#A35A18] focus:ring-2 focus:ring-[#A35A18]/15 transition-[background-color,border-color,box-shadow] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] font-sans"
            >
          </FormField>

          <!-- Divisi -->
          <FormField
            id="division_id"
            label="Divisi"
            wajib
            :galat="errors.division_id?.[0]"
          >
            <select
              id="division_id"
              v-model="form.division_id"
              :disabled="sedangKirim"
              class="w-full min-h-[44px] px-4 bg-[#F7F4EE] focus:bg-[#FDFBF7] border border-[#E6E0D5] rounded-xl text-sm text-[#1F1B16] focus:outline-none focus:border-[#A35A18] focus:ring-2 focus:ring-[#A35A18]/15 transition-[background-color,border-color,box-shadow] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] cursor-pointer font-sans"
            >
              <option value="" disabled>
                Pilih divisi
              </option>
              <option
                v-for="div in daftarDivisi"
                :key="div.id"
                :value="div.id"
              >
                {{ div.nama }}
              </option>
            </select>
          </FormField>

          <!-- Tipe Peminjam -->
          <FormField
            label="Tipe Peminjam"
            wajib
            :galat="errors.tipe_peminjam?.[0]"
          >
            <div class="grid grid-cols-2 gap-1 p-1 rounded-xl bg-[#EFEAE1] border border-[#E6E0D5]">
              <label
                :class="[
                  'min-h-[36px] px-4 py-1.5 flex items-center justify-center gap-2 rounded-lg text-sm font-medium cursor-pointer select-none transition-[background-color,color,border-color,box-shadow] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)]',
                  form.tipe_peminjam === 'karyawan'
                    ? 'bg-[#FDFBF7] text-[#1F1B16] border border-[#E6E0D5] shadow-[0_1px_2px_rgba(31,27,22,0.06)]'
                    : 'border border-transparent text-[#5E554A] hover:text-[#1F1B16]',
                  sedangKirim && 'opacity-50 cursor-not-allowed',
                ]"
              >
                <input
                  id="tipe_karyawan"
                  v-model="form.tipe_peminjam"
                  type="radio"
                  value="karyawan"
                  :disabled="sedangKirim"
                  class="sr-only"
                >
                <span
                  v-if="form.tipe_peminjam === 'karyawan'"
                  class="w-1.5 h-1.5 rounded-full bg-[#A35A18] shrink-0"
                  aria-hidden="true"
                />
                <span>Karyawan</span>
              </label>

              <label
                :class="[
                  'min-h-[36px] px-4 py-1.5 flex items-center justify-center gap-2 rounded-lg text-sm font-medium cursor-pointer select-none transition-[background-color,color,border-color,box-shadow] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)]',
                  form.tipe_peminjam === 'magang'
                    ? 'bg-[#FDFBF7] text-[#1F1B16] border border-[#E6E0D5] shadow-[0_1px_2px_rgba(31,27,22,0.06)]'
                    : 'border border-transparent text-[#5E554A] hover:text-[#1F1B16]',
                  sedangKirim && 'opacity-50 cursor-not-allowed',
                ]"
              >
                <input
                  v-model="form.tipe_peminjam"
                  type="radio"
                  value="magang"
                  :disabled="sedangKirim"
                  class="sr-only"
                >
                <span
                  v-if="form.tipe_peminjam === 'magang'"
                  class="w-1.5 h-1.5 rounded-full bg-[#A35A18] shrink-0"
                  aria-hidden="true"
                />
                <span>Magang</span>
              </label>
            </div>
          </FormField>

          <!-- Nomor WhatsApp -->
          <FormField
            id="telepon"
            label="Nomor WhatsApp"
            wajib
            bantuan="Hanya terlihat petugas IT, 8 sampai 15 digit angka"
            :galat="errors.telepon?.[0]"
          >
            <input
              id="telepon"
              v-model="form.telepon"
              type="tel"
              inputmode="tel"
              autocomplete="tel"
              maxlength="24"
              placeholder="081234567890"
              :disabled="sedangKirim"
              class="w-full min-h-[44px] px-4 bg-[#F7F4EE] focus:bg-[#FDFBF7] border border-[#E6E0D5] rounded-xl text-sm text-[#1F1B16] placeholder:text-[#7B7266] focus:outline-none focus:border-[#A35A18] focus:ring-2 focus:ring-[#A35A18]/15 transition-[background-color,border-color,box-shadow] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] font-mono tabular-nums"
            >
          </FormField>

          <!-- Keperluan -->
          <div class="md:col-span-2">
            <FormField
              id="keperluan"
              label="Keperluan Peminjaman"
              wajib
              bantuan="Minimal 3 karakter, maksimal 255 karakter"
              :galat="errors.keperluan?.[0]"
            >
              <textarea
                id="keperluan"
                v-model="form.keperluan"
                rows="3"
                maxlength="255"
                placeholder="Contoh: Membawa laptop ke rapat tim"
                :disabled="sedangKirim"
                class="w-full min-h-[84px] px-4 py-3 bg-[#F7F4EE] focus:bg-[#FDFBF7] border border-[#E6E0D5] rounded-xl text-sm text-[#1F1B16] placeholder:text-[#7B7266] focus:outline-none focus:border-[#A35A18] focus:ring-2 focus:ring-[#A35A18]/15 transition-[background-color,border-color,box-shadow] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] resize-y font-sans"
              />
              <p class="text-xs text-[#7B7266] text-right tabular-nums font-mono mt-1" aria-hidden="true">
                {{ panjangKeperluan }}/255
              </p>
            </FormField>
          </div>
        </div>
      </section>

      <!-- Bagian 3: Jadwal Peminjaman / Pemesanan -->
      <section class="bg-[#FDFBF7] p-6 md:p-8 rounded-2xl border border-[#E6E0D5] shadow-[0_1px_2px_rgba(31,27,22,0.03)] space-y-6">
        <div class="flex items-start gap-3 pb-4 border-b border-[#E6E0D5]">
          <span class="mt-0.5 inline-flex items-center justify-center min-w-[28px] h-7 px-1.5 rounded-lg bg-[#EFEAE1] border border-[#E6E0D5] font-mono tabular-nums text-xs font-medium text-[#5E554A] shrink-0">
            03
          </span>
          <div>
            <h2 class="text-lg md:text-xl font-medium text-[#1F1B16]">
              Jadwal Waktu
            </h2>
            <p class="text-xs md:text-sm text-[#5E554A] mt-0.5">
              Tentukan tanggal mulai dan batas waktu pengembalian barang
            </p>
          </div>
        </div>

        <!-- Banner Pemberitahuan Pemesanan (Booking) -->
        <div
          v-if="apakahPemesanan"
          class="p-4 rounded-xl bg-[#F6E9D8]/55 border border-[#E6D1B3] text-[#1F1B16] text-xs md:text-sm flex items-start gap-3"
        >
          <div class="w-8 h-8 rounded-lg bg-[#FDFBF7] text-[#A35A18] border border-[#E6D1B3] flex items-center justify-center shrink-0 mt-0.5">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
          </div>
          <div>
            <strong class="font-medium text-[#1F1B16]">Pemesanan Terjadwal</strong>
            <p class="mt-0.5 text-[#5E554A] leading-relaxed">
              Tanggal pinjam di masa depan (<span class="font-mono tabular-nums font-medium text-[#1F1B16]">{{ form.tanggal_pinjam }}</span>). Stok barang langsung ditahan untuk Anda sejak permohonan ini dibuat.
            </p>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
          <!-- Tanggal Pinjam -->
          <FormField
            id="tanggal_pinjam"
            label="Tanggal Pinjam"
            wajib
            :bantuan="`Bisa hari ini atau pesan hingga ${maksBookingHari} hari ke depan`"
            :galat="errors.tanggal_pinjam?.[0]"
          >
            <input
              id="tanggal_pinjam"
              v-model="form.tanggal_pinjam"
              type="date"
              :min="hariIni"
              :max="tanggalPinjamMaks"
              :disabled="sedangKirim"
              class="w-full min-h-[44px] px-4 bg-[#F7F4EE] focus:bg-[#FDFBF7] border border-[#E6E0D5] rounded-xl text-sm text-[#1F1B16] focus:outline-none focus:border-[#A35A18] focus:ring-2 focus:ring-[#A35A18]/15 transition-[background-color,border-color,box-shadow] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] cursor-pointer font-mono tabular-nums"
            >
          </FormField>

          <!-- Batas Kembali -->
          <FormField
            id="batas_kembali"
            label="Batas Kembali"
            wajib
            :bantuan="`Maksimal durasi awal ${maksDurasiAwal} hari dari tanggal pinjam`"
            :galat="errors.batas_kembali?.[0]"
          >
            <input
              id="batas_kembali"
              v-model="form.batas_kembali"
              type="date"
              :min="form.tanggal_pinjam || hariIni"
              :max="batasKembaliMaks"
              :disabled="sedangKirim"
              class="w-full min-h-[44px] px-4 bg-[#F7F4EE] focus:bg-[#FDFBF7] border border-[#E6E0D5] rounded-xl text-sm text-[#1F1B16] focus:outline-none focus:border-[#A35A18] focus:ring-2 focus:ring-[#A35A18]/15 transition-[background-color,border-color,box-shadow] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] cursor-pointer font-mono tabular-nums"
            >
          </FormField>
        </div>
      </section>

      <!-- Tombol Aksi Pengiriman (UI-02: Nonaktif saat proses) -->
      <div class="pt-2 flex flex-col-reverse sm:flex-row items-center justify-between gap-4">
        <TombolBesar
          varian="sekunder"
          ukuran="besar"
          class="w-full sm:w-auto"
          :dinonaktifkan="sedangKirim"
          @click="batalkanDanKeluar"
        >
          Batalkan & Keluar
        </TombolBesar>

        <TombolBesar
          tipe="submit"
          varian="aksen"
          ukuran="besar"
          class="w-full sm:w-auto sm:min-w-[260px]"
          :class="formValid ? '' : '!opacity-45 !cursor-not-allowed'"
          :aria-disabled="formValid ? undefined : 'true'"
          :memuat="sedangKirim"
          :dinonaktifkan="sedangKirim"
        >
          {{ apakahPemesanan ? 'Ajukan Pemesanan' : 'Ajukan Peminjaman' }}
        </TombolBesar>
      </div>
    </form>

    <!-- Popup Pemilih Barang: multi-pilih, konfirmasi sekali untuk semua -->
    <PemilihBarang
      v-model:terbuka="modalPilihBarangTerbuka"
      :barang="daftarBarang"
      :ids-di-keranjang="keranjang.map((k) => k.item_id)"
      :generasi-sesi="kioskStore.generasiSesi"
      @konfirmasi="konfirmasiPilihBarang"
    />
  </div>
</template>

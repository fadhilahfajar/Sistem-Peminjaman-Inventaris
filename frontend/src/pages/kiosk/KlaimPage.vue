<script setup>
import { computed, ref } from 'vue'
import { useRouter } from 'vue-router'
import { kioskApi } from '@/api'
import FormField from '@/components/FormField.vue'
import InputJumlah from '@/components/InputJumlah.vue'
import ModalKonfirmasi from '@/components/ModalKonfirmasi.vue'
import PesanGalat from '@/components/PesanGalat.vue'
import TombolBesar from '@/components/TombolBesar.vue'
import { useGalat } from '@/composables/useGalat'
import { useKioskStore } from '@/stores/kiosk'
import { useNotifikasiStore } from '@/stores/notifikasi'
import { bentukPayloadKlaim, pesanGalatKlaim } from '@/utils/klaim'
import { formatTanggalIndo } from '@/utils/tanggal'

const router = useRouter()
const kioskStore = useKioskStore()
const notifikasi = useNotifikasiStore()
const { errors, pesanGalat, memuat: sedangKirim, bersihkan } = useGalat()

const kartu = computed(() => kioskStore.kartuPinjam)

// Barang dengan sisa unit yang masih dapat dikembalikan (BR-04)
const barangSisa = computed(() => (kartu.value?.items || []).filter((i) => i.sisa > 0))

// Akses langsung / reload / Back: tanpa kartu di memori kembali ke Cek (DESAIN 10.1).
// Dilakukan di setup, sebelum render pertama, agar template tidak membaca data kosong.
if (!kartu.value || !kartu.value.kode_pinjam) {
  router.replace({ path: '/cek', query: { perlu_kode: '1' } })
}

// Map item_id -> { baik, rusak, hilang }. Diisi sinkron: render pertama
// langsung membaca isian[item_id] lewat v-model (penyebab layar putih sebelumnya).
function buatIsianAwal() {
  const awal = {}
  for (const item of barangSisa.value) {
    awal[item.item_id] = { baik: 0, rusak: 0, hilang: 0 }
  }
  return awal
}

const isian = ref(buatIsianAwal())
const idempotencyKey = ref(crypto.randomUUID())

const bolehKlaim = computed(() => kartu.value?.aksi?.klaim?.boleh === true)
const alasanTidakBoleh = computed(() => kartu.value?.aksi?.klaim?.alasan || '')

// Ringkasan total per kondisi
const totalBaik = computed(() => Object.values(isian.value).reduce((t, v) => t + (Number(v.baik) || 0), 0))
const totalRusak = computed(() => Object.values(isian.value).reduce((t, v) => t + (Number(v.rusak) || 0), 0))
const totalHilang = computed(() => Object.values(isian.value).reduce((t, v) => t + (Number(v.hilang) || 0), 0))
const totalSemua = computed(() => totalBaik.value + totalRusak.value + totalHilang.value)

// Modal konfirmasi (ringkasan sebelum kirim)
const modalTerbuka = ref(false)
const catatan = ref('')

// Validasi klien FR-K-05: total per barang ≤ sisa, minimal satu unit dikembalikan
function validasiKlien() {
  bersihkan()
  const galatKlien = {}

  let adaYangDiisi = false

  for (const item of barangSisa.value) {
    const isi = isian.value[item.item_id] || { baik: 0, rusak: 0, hilang: 0 }
    const total = (Number(isi.baik) || 0) + (Number(isi.rusak) || 0) + (Number(isi.hilang) || 0)

    if (total > 0) {
      adaYangDiisi = true
    }

    if (total > item.sisa) {
      galatKlien[`item_${item.item_id}`] = `Total pengembalian melebihi sisa unit (${item.sisa}).`
    }
  }

  if (!adaYangDiisi) {
    galatKlien.umum = 'Isi minimal satu unit barang yang dikembalikan.'
  }

  const catatanBersih = catatan.value.trim()
  if (catatanBersih.length > 500) {
    galatKlien.catatan = 'Catatan maksimal 500 karakter.'
  }

  if (Object.keys(galatKlien).length > 0) {
    errors.value = galatKlien
    pesanGalat.value = 'Mohon periksa kembali isian formulir.'
    return false
  }

  return true
}

function bukaKonfirmasi() {
  if (!validasiKlien()) return
  modalTerbuka.value = true
}

async function muatUlangKartu() {
  const kode = kioskStore.kode || kartu.value?.kode_pinjam
  if (!kode) return

  try {
    const res = await kioskApi.lookupLoan({ kode })
    kioskStore.setKartuPinjam(res.data?.data)
    for (const item of barangSisa.value) {
      if (!isian.value[item.item_id]) {
        isian.value[item.item_id] = { baik: 0, rusak: 0, hilang: 0 }
      }
    }
  } catch {
    // Pesan 409 tetap tampil; gagal memuat ulang tidak boleh mengosongkan layar.
  }
}

async function kirimKlaim() {
  if (sedangKirim.value || !kartu.value?.kode_pinjam) return

  const payload = bentukPayloadKlaim({
    kode: kartu.value.kode_pinjam,
    barang: barangSisa.value,
    isian: isian.value,
    catatan: catatan.value,
    idempotencyKey: idempotencyKey.value,
  })

  if (payload.lines.length === 0) {
    pesanGalat.value = 'Isi minimal satu unit barang yang dikembalikan.'
    return
  }

  modalTerbuka.value = false
  sedangKirim.value = true

  try {
    // Axios menganggap 201 (baru) dan 200 (replay idempotensi) sebagai sukses.
    const res = await kioskApi.buatReturnClaim(payload)
    kioskStore.setKlaimSelesai(res.data?.data)
    notifikasi.tampilkan('Pengembalian berhasil diajukan')
    await router.replace('/klaim/selesai')
  } catch (err) {
    bersihkan()
    const info = pesanGalatKlaim(err)
    pesanGalat.value = info.pesan
    if (info.muatUlangKartu) {
      await muatUlangKartu()
    }
  } finally {
    sedangKirim.value = false
  }
}
</script>

<template>
  <div v-if="kartu" class="space-y-6 max-w-3xl mx-auto py-2">
    <!-- Header -->
    <div class="flex items-center justify-between gap-4 pb-2 border-b border-[#E2E4DD]">
      <div>
        <h2 class="text-2xl md:text-3xl font-extrabold text-[#151815] tracking-tight">
          Klaim Pengembalian Barang
        </h2>
        <p class="text-xs md:text-sm text-[#5C6159] mt-0.5">
          Kode {{ kartu.kode_pinjam }} &middot; Batas kembali {{ formatTanggalIndo(kartu.batas_kembali) }}
        </p>
      </div>

      <TombolBesar varian="sekunder" ukuran="sedang" @click="router.push('/cek/kartu')">
        &larr; Kartu
      </TombolBesar>
    </div>

    <!-- Banner terlambat -->
    <div
      v-if="kartu.hitung_mundur?.hari_terlambat > 0"
      class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-950 text-sm shadow-2xs"
    >
      <strong>Terlambat {{ kartu.hitung_mundur.hari_terlambat }} hari.</strong>
      Jumlah hari keterlambatan akan dicatat pada pengajuan klaim pengembalian ini.
    </div>

    <!-- Pesan Galat -->
    <PesanGalat v-if="pesanGalat" :pesan="pesanGalat" />

    <!-- Aksi tidak berlaku -->
    <div
      v-if="!bolehKlaim"
      class="p-4 rounded-2xl bg-amber-50 border border-amber-200/90 text-amber-950 text-sm shadow-2xs"
    >
      <strong>Klaim tidak dapat diajukan:</strong> {{ alasanTidakBoleh }}
    </div>

    <form v-else class="space-y-6" @submit.prevent="bukaKonfirmasi">
      <!-- Galat umum isian -->
      <p v-if="errors.umum" class="text-sm font-semibold text-rose-600">
        {{ errors.umum }}
      </p>

      <!-- Daftar barang (FR-K-05: per barang Baik, Rusak, Hilang, total ≤ sisa) -->
      <section class="bg-white p-5 md:p-6 rounded-3xl border border-[#E2E4DD] shadow-2xs space-y-4">
        <div class="pb-3 border-b border-[#E2E4DD]">
          <h3 class="text-lg md:text-xl font-bold text-[#151815]">Barang yang Masih Dipinjam</h3>
          <p class="text-xs md:text-sm text-[#5C6159]">
            Tentukan jumlah unit per kondisi: baik, rusak, atau hilang. Total tidak boleh melebihi sisa.
          </p>
        </div>

        <div
          v-for="item in barangSisa"
          :key="item.item_id"
          class="rounded-2xl border border-[#E2E4DD] p-4 space-y-3 bg-[#F3F4F0]/40"
          :class="errors[`item_${item.item_id}`] ? 'border-rose-300 bg-rose-50/40' : ''"
        >
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <span class="font-bold text-[#151815]">{{ item.nama }}</span>
            <span class="text-xs font-semibold text-[#5C6159] font-mono">
              Sisa: {{ item.sisa }} unit
              <template v-if="item.qty_dipinjam > item.sisa">
                (dipinjam {{ item.qty_dipinjam }})
              </template>
            </span>
          </div>

          <p
            v-if="errors[`item_${item.item_id}`]"
            class="text-xs font-semibold text-rose-600"
          >
            {{ errors[`item_${item.item_id}`] }}
          </p>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
              <span class="text-xs font-semibold text-emerald-800 block mb-1.5 font-mono">Baik</span>
              <InputJumlah
                v-model="isian[item.item_id].baik"
                :min="0"
                :max="item.sisa"
                :dinonaktifkan="sedangKirim"
              />
            </div>
            <div>
              <span class="text-xs font-semibold text-amber-800 block mb-1.5 font-mono">Rusak</span>
              <InputJumlah
                v-model="isian[item.item_id].rusak"
                :min="0"
                :max="item.sisa"
                :dinonaktifkan="sedangKirim"
              />
            </div>
            <div>
              <span class="text-xs font-semibold text-rose-800 block mb-1.5 font-mono">Hilang</span>
              <InputJumlah
                v-model="isian[item.item_id].hilang"
                :min="0"
                :max="item.sisa"
                :dinonaktifkan="sedangKirim"
              />
            </div>
          </div>
        </div>

        <!-- Ringkasan -->
        <div class="pt-3 border-t border-[#E2E4DD] flex flex-wrap items-center justify-between gap-2 text-sm font-semibold text-[#5C6159]">
          <span>
            Total dilaporkan:
            <span class="text-emerald-800">{{ totalBaik }} baik</span>,
            <span class="text-amber-800">{{ totalRusak }} rusak</span>,
            <span class="text-rose-800">{{ totalHilang }} hilang</span>
          </span>
          <span class="text-[#151815] font-bold font-mono">{{ totalSemua }} unit</span>
        </div>
      </section>

      <!-- Catatan opsional -->
      <section class="bg-white p-5 md:p-6 rounded-3xl border border-[#E2E4DD] shadow-2xs">
        <FormField
          id="catatan"
          label="Catatan (Opsional)"
          bantuan="Jelaskan kondisi barang bila perlu. Maksimal 500 karakter."
          :galat="errors.catatan"
        >
          <textarea
            id="catatan"
            v-model="catatan"
            rows="3"
            maxlength="500"
            placeholder="Contoh: Adaptor tidak ikut dikembalikan karena dipakai rapat."
            :disabled="sedangKirim"
            class="w-full px-3.5 py-3 bg-[#F3F4F0] focus:bg-white border border-[#E2E4DD] rounded-xl text-sm md:text-base text-[#151815] placeholder:text-[#8E938A] focus:outline-none focus:border-[#151815] transition-colors font-sans"
          ></textarea>
        </FormField>
      </section>

      <!-- Aksi -->
      <div class="flex flex-col-reverse sm:flex-row items-center justify-between gap-4">
        <TombolBesar
          varian="sekunder"
          ukuran="besar"
          class="w-full sm:w-auto"
          :dinonaktifkan="sedangKirim"
          @click="router.push('/cek/kartu')"
        >
          Kembali ke Kartu
        </TombolBesar>

        <TombolBesar
          tipe="submit"
          varian="aksen"
          ukuran="besar"
          class="w-full sm:w-auto sm:min-w-[260px]"
          :memuat="sedangKirim"
          :dinonaktifkan="sedangKirim || totalSemua === 0"
        >
          Ajukan Klaim
        </TombolBesar>
      </div>
    </form>

    <!-- Modal Konfirmasi Ringkasan -->
    <ModalKonfirmasi
      :terbuka="modalTerbuka"
      judul="Ringkasan Klaim Pengembalian"
      :pesan="`Melaporkan ${totalSemua} unit: ${totalBaik} baik, ${totalRusak} rusak, ${totalHilang} hilang. Lanjutkan?`"
      teks-batal="Periksa Lagi"
      teks-konfirmasi="Ya, Ajukan Klaim"
      varian-konfirmasi="aksen"
      :memuat="sedangKirim"
      @update:terbuka="modalTerbuka = $event"
      @konfirmasi="kirimKlaim"
    >
      <div class="text-xs text-[#5C6159] bg-[#F3F4F0] p-3 rounded-xl border border-[#E2E4DD] leading-relaxed">
        Setelah dikirim, status unit berubah menjadi <strong class="text-[#151815]">Menunggu Verifikasi</strong>.
        Serahkan barang fisik ke petugas IT untuk diperiksa.
      </div>
    </ModalKonfirmasi>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { adminApi } from '@/api'
import BadgeStatus from '@/components/BadgeStatus.vue'
import FormField from '@/components/FormField.vue'
import InputJumlah from '@/components/InputJumlah.vue'
import ModalKonfirmasi from '@/components/ModalKonfirmasi.vue'
import Memuat from '@/components/Memuat.vue'
import PesanGalat from '@/components/PesanGalat.vue'
import StatusKosong from '@/components/StatusKosong.vue'
import TombolBesar from '@/components/TombolBesar.vue'
import { useGalat } from '@/composables/useGalat'
import { useToast } from '@/composables/useToast'
import { formatTanggalIndo, formatWaktuIndo } from '@/utils/tanggal'

const route = useRoute()
const router = useRouter()
const { errors, pesanGalat, memuat: sedangKirim, tanganiGalat, bersihkan } = useGalat()
const { tampil: toast } = useToast()

const id = computed(() => Number(route.params.id))
const data = ref(null)
const sedangMuat = ref(false)

// { [line_id]: { qty_baik, qty_rusak, qty_hilang, qty_ditolak } }
const isian = ref({})

const menunggu = computed(() => data.value?.status === 'menunggu')

async function muat() {
  sedangMuat.value = true
  bersihkan()
  try {
    const res = await adminApi.getReturnClaim(id.value)
    data.value = res.data?.data || null
    isian.value = Object.fromEntries(
      (data.value?.lines || []).map((l) => [
        l.line_id,
        l.hasil
          ? { qty_baik: l.hasil.qty_baik, qty_rusak: l.hasil.qty_rusak, qty_hilang: l.hasil.qty_hilang, qty_ditolak: l.hasil.qty_ditolak }
          : { qty_baik: 0, qty_rusak: 0, qty_hilang: 0, qty_ditolak: 0 },
      ]),
    )
  } catch (err) {
    tanganiGalat(err)
  } finally {
    sedangMuat.value = false
  }
}

onMounted(async () => {
  await muat()
  if (!data.value) {
    router.replace('/admin/verifikasi')
  }
})

// Selisih tiap baris: qty laporan dikurangi total empat kotak. 0 = sudah pas.
function selisih(l) {
  const i = isian.value[l.line_id]
  if (!i) return l.qty
  return l.qty - (i.qty_baik + i.qty_rusak + i.qty_hilang + i.qty_ditolak)
}

const semuaPas = computed(() =>
  (data.value?.lines || []).every((l) => selisih(l) === 0),
)

// BR-06: catatan wajib bila hasil beda dari kondisi dilaporkan atau ada unit ditolak.
function hasilBedaLaporan(l) {
  const i = isian.value[l.line_id]
  if (!i) return false
  const peta = { baik: 'qty_baik', rusak: 'qty_rusak', hilang: 'qty_hilang' }
  const kunci = peta[l.kondisi_dilaporkan]
  const cocok = i[kunci] === l.qty
  const lainnya = Object.entries(i).some(([k, v]) => k !== kunci && Number(v) > 0)
  return !(cocok && !lainnya)
}

const perluCatatan = computed(() =>
  (data.value?.lines || []).some((l) => hasilBedaLaporan(l)),
)

const catatanAdmin = ref('')

// Aksi cepat: semua baris sesuai laporan peminjam.
function setujuiSesuaiLaporan() {
  const peta = { baik: 'qty_baik', rusak: 'qty_rusak', hilang: 'qty_hilang' }
  for (const l of data.value.lines || []) {
    const kunci = peta[l.kondisi_dilaporkan]
    isian.value[l.line_id] = { qty_baik: 0, qty_rusak: 0, qty_hilang: 0, qty_ditolak: 0 }
    isian.value[l.line_id][kunci] = l.qty
  }
}

const modalKonfirmasi = ref(false)

function mintaSimpan() {
  bersihkan()
  if (!semuaPas.value) {
    errors.value = { lines: ['Ada baris yang jumlahnya belum sama dengan dilaporkan.'] }
    return
  }
  if (perluCatatan.value && !catatanAdmin.value.trim()) {
    errors.value = { catatan_admin: ['Catatan admin wajib diisi bila hasil pemeriksaan berbeda dari laporan atau ada unit yang ditolak.'] }
    return
  }
  modalKonfirmasi.value = true
}

async function simpan() {
  modalKonfirmasi.value = false
  sedangKirim.value = true
  try {
    await adminApi.verifyReturnClaim(id.value, {
      lines: (data.value.lines || []).map((l) => ({ line_id: l.line_id, ...isian.value[l.line_id] })),
      catatan_admin: catatanAdmin.value.trim() || null,
    })
    toast('Klaim diverifikasi. Stok sudah diperbarui.')
    await muat()
  } catch (err) {
    tanganiGalat(err)
    toast(pesanGalat.value || 'Verifikasi ditolak server.', 'galat')
  } finally {
    sedangKirim.value = false
  }
}
</script>

<template>
  <section class="space-y-6 max-w-4xl">
    <div class="flex flex-wrap items-center justify-between gap-4 pb-4 border-b border-[#E6E0D5]">
      <div class="flex flex-wrap items-center gap-2.5">
        <h2 class="text-xl md:text-2xl font-mono font-semibold text-[#1F1B16] tracking-tight">
          {{ data?.kode_klaim }}
        </h2>
        <BadgeStatus
          v-if="data"
          :status="data.status === 'menunggu' ? 'menunggu_verifikasi' : 'selesai'"
          :hari-terlambat="Number(data.hari_terlambat) || 0"
          ukuran="besar"
        />
      </div>
      <TombolBesar varian="sekunder" ukuran="sedang" @click="router.push('/admin/verifikasi')">Kembali ke Antrean</TombolBesar>
    </div>

    <PesanGalat v-if="pesanGalat" :pesan="pesanGalat" />
    <Memuat v-if="sedangMuat && !data" tipe="skeleton" :baris="4" />
    <StatusKosong v-if="!data && !sedangMuat && !pesanGalat" judul="Klaim tidak ditemukan" />

    <template v-if="data">
      <!-- Konteks klaim -->
      <section class="bg-[#FDFBF7] p-6 rounded-2xl border border-[#E6E0D5] shadow-[0_1px_2px_rgba(31,27,22,0.03)]">
        <h3 class="text-base font-medium text-[#1F1B16] pb-3 mb-4 border-b border-[#E6E0D5]">Konteks Klaim</h3>
        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3.5 text-sm">
          <div class="flex justify-between sm:block"><dt class="text-xs text-[#7B7266] font-medium">Peminjam</dt><dd class="font-medium text-[#1F1B16] mt-0.5">{{ data.peminjaman?.nama_peminjam }}</dd></div>
          <div class="flex justify-between sm:block"><dt class="text-xs text-[#7B7266] font-medium">Kode Pinjam</dt><dd class="font-mono font-medium text-[#1F1B16] mt-0.5">{{ data.peminjaman?.kode_pinjam }}</dd></div>
          <div class="flex justify-between sm:block"><dt class="text-xs text-[#7B7266] font-medium">Telepon</dt><dd class="font-mono font-medium text-[#1F1B16] mt-0.5">{{ data.peminjaman?.telepon || '-' }}</dd></div>
          <div class="flex justify-between sm:block"><dt class="text-xs text-[#7B7266] font-medium">Divisi</dt><dd class="font-medium text-[#1F1B16] mt-0.5">{{ data.peminjaman?.divisi?.nama ?? '-' }}</dd></div>
          <div class="flex justify-between sm:block"><dt class="text-xs text-[#7B7266] font-medium">Tanggal Pinjam</dt><dd class="font-medium text-[#1F1B16] tabular-nums mt-0.5">{{ formatTanggalIndo(data.peminjaman?.tanggal_pinjam) }}</dd></div>
          <div class="flex justify-between sm:block"><dt class="text-xs text-[#7B7266] font-medium">Batas Kembali</dt><dd class="font-medium text-[#1F1B16] tabular-nums mt-0.5">{{ formatTanggalIndo(data.peminjaman?.batas_kembali) }}</dd></div>
          <div class="flex justify-between sm:block"><dt class="text-xs text-[#7B7266] font-medium">Diklaim</dt><dd class="font-medium text-[#1F1B16] tabular-nums mt-0.5">{{ formatWaktuIndo(data.diklaim_pada) }}</dd></div>
          <div class="flex justify-between sm:block">
            <dt class="text-xs text-[#7B7266] font-medium">Terlambat saat klaim</dt>
            <dd class="font-medium mt-0.5" :class="Number(data.hari_terlambat) > 0 ? 'text-[#B9382C] font-mono tabular-nums' : 'text-[#1F1B16]'">
              {{ Number(data.hari_terlambat) > 0 ? `${data.hari_terlambat} hari` : 'Tidak' }}
            </dd>
          </div>
        </dl>

        <p v-if="data.catatan_peminjam" class="text-sm text-[#5E554A] bg-[#FBF5E6] border border-[#E6D4A8] rounded-xl px-4 py-3 mt-4">
          <span class="font-medium text-[#8A5A0A]">Catatan peminjam (disorot):</span> {{ data.catatan_peminjam }}
        </p>
      </section>

      <!-- Isi klaim -->
      <section class="bg-[#FDFBF7] p-6 rounded-2xl border border-[#E6E0D5] shadow-[0_1px_2px_rgba(31,27,22,0.03)] space-y-4">
        <div class="pb-3 border-b border-[#E6E0D5]">
          <h3 class="text-base font-medium text-[#1F1B16]">
            Isi Klaim (<span class="font-mono tabular-nums">{{ data.jumlah_unit }}</span> unit)
          </h3>
          <p class="text-xs text-[#5E554A] mt-0.5">
            <template v-if="menunggu">Tentukan kondisi fisik unit (Baik, Rusak, Hilang, Ditolak). Total unit harus sesuai dengan jumlah yang dilaporkan.</template>
            <template v-else>Hasil verifikasi (baca saja).</template>
          </p>
        </div>

        <p v-if="errors.lines?.[0]" class="text-sm font-medium text-[#B9382C]">{{ errors.lines[0] }}</p>

        <div
          v-for="l in data.lines"
          :key="l.line_id"
          class="rounded-xl bg-[#F7F4EE] border border-[#E6E0D5] p-4 space-y-3"
        >
          <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="font-medium text-[#1F1B16]">{{ l.nama }}</p>
            <p class="text-xs text-[#5E554A]">
              Dilaporkan <span class="font-medium capitalize text-[#1F1B16]">{{ l.kondisi_dilaporkan }}</span> &middot;
              <span class="font-mono tabular-nums font-medium text-[#1F1B16]">{{ l.qty }} unit</span>
            </p>
          </div>

          <div v-if="menunggu" class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <FormField v-for="k in ['qty_baik', 'qty_rusak', 'qty_hilang', 'qty_ditolak']" :key="k" :id="`v-${l.line_id}-${k}`" :label="({ qty_baik: 'Baik', qty_rusak: 'Rusak', qty_hilang: 'Hilang', qty_ditolak: 'Ditolak' })[k]">
              <InputJumlah
                :id="`v-${l.line_id}-${k}`"
                v-model="isian[l.line_id][k]"
                :min="0"
                :max="l.qty"
              />
            </FormField>
          </div>

          <div v-else class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-sm">
            <div class="px-3 py-2.5 rounded-xl bg-[#FDFBF7] border border-[#E6E0D5]">
              <p class="text-[11px] font-medium text-[#7B7266]">Baik</p>
              <p class="font-mono font-semibold tabular-nums text-[#2E6A4E] mt-0.5">{{ l.hasil?.qty_baik ?? 0 }}</p>
            </div>
            <div class="px-3 py-2.5 rounded-xl bg-[#FDFBF7] border border-[#E6E0D5]">
              <p class="text-[11px] font-medium text-[#7B7266]">Rusak</p>
              <p class="font-mono font-semibold tabular-nums text-[#8A5A0A] mt-0.5">{{ l.hasil?.qty_rusak ?? 0 }}</p>
            </div>
            <div class="px-3 py-2.5 rounded-xl bg-[#FDFBF7] border border-[#E6E0D5]">
              <p class="text-[11px] font-medium text-[#7B7266]">Hilang</p>
              <p class="font-mono font-semibold tabular-nums text-[#B9382C] mt-0.5">{{ l.hasil?.qty_hilang ?? 0 }}</p>
            </div>
            <div class="px-3 py-2.5 rounded-xl bg-[#FDFBF7] border border-[#E6E0D5]">
              <p class="text-[11px] font-medium text-[#7B7266]">Ditolak</p>
              <p class="font-mono font-semibold tabular-nums text-[#5E554A] mt-0.5">{{ l.hasil?.qty_ditolak ?? 0 }}</p>
            </div>
          </div>

          <template v-if="menunggu">
            <p class="text-xs">
              <span v-if="selisih(l) === 0" class="font-medium text-[#2E6A4E]">Jumlah pas.</span>
              <span v-else class="font-medium text-[#B9382C]">Selisih {{ selisih(l) > 0 ? `${selisih(l)} belum dibagi` : `${-selisih(l)} kelebihan` }}.</span>
            </p>
            <p v-if="hasilBedaLaporan(l) && !catatanAdmin.trim()" class="text-xs font-medium text-[#8A5A0A]">
              Hasil berbeda dari laporan: catatan admin wajib diisi.
            </p>
          </template>
        </div>

        <!-- Catatan admin -->
        <FormField
          v-if="menunggu"
          id="v-catatan"
          label="Catatan Admin"
          :wajib="perluCatatan"
          bantuan="Wajib diisi bila hasil pemeriksaan berbeda dari laporan atau terdapat unit yang ditolak"
          :galat="errors.catatan_admin?.[0]"
        >
          <textarea
            id="v-catatan"
            v-model="catatanAdmin"
            rows="3"
            maxlength="500"
            class="w-full px-3.5 py-2.5 bg-[#F7F4EE] border border-[#E6E0D5] rounded-xl text-sm text-[#1F1B16] focus:bg-[#FDFBF7] focus:border-[#A35A18] focus:outline-none focus:ring-2 focus:ring-[#A35A18]/15"
          ></textarea>
        </FormField>
        <p v-else-if="data.catatan_admin" class="text-sm text-[#1F1B16] bg-[#EFEAE1] border border-[#E6E0D5] rounded-xl px-4 py-3">
          <span class="font-medium text-[#5E554A]">Catatan admin:</span> {{ data.catatan_admin }}
        </p>

        <p v-if="!menunggu" class="text-xs text-[#7B7266]">
          Diverifikasi {{ formatWaktuIndo(data.diverifikasi_pada) }} oleh {{ data.verifikator?.nama ?? '-' }}
        </p>
      </section>

      <!-- Aksi -->
      <section v-if="menunggu" class="flex flex-wrap items-center gap-2.5">
        <TombolBesar varian="sekunder" ukuran="sedang" :dinonaktifkan="sedangKirim" @click="setujuiSesuaiLaporan">
          Setujui sesuai laporan
        </TombolBesar>
        <TombolBesar varian="aksen" ukuran="sedang" :memuat="sedangKirim" :dinonaktifkan="!semuaPas" @click="mintaSimpan">
          Simpan Verifikasi
        </TombolBesar>
        <p class="w-full text-xs text-[#7B7266]">
          Simpan aktif setelah semua baris dibagi pas. Stok berubah sesuai hasil (Baik, Rusak, Hilang); Ditolak tidak mengubah stok.
        </p>
      </section>
    </template>

    <!-- Konfirmasi simpan verifikasi -->
    <ModalKonfirmasi
      :terbuka="modalKonfirmasi"
      judul="Simpan Verifikasi"
      pesan="Simpan hasil verifikasi ini? Stok langsung berubah sesuai hasil dan klaim tidak bisa diverifikasi ulang."
      teks-batal="Periksa Lagi"
      teks-konfirmasi="Ya, Simpan"
      :memuat="sedangKirim"
      @update:terbuka="modalKonfirmasi = $event"
      @konfirmasi="simpan"
    />
  </section>
</template>

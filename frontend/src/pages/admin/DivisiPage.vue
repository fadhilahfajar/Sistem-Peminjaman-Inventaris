<script setup>
import { onMounted, ref } from 'vue'
import { adminApi } from '@/api'
import FormField from '@/components/FormField.vue'
import ModalKonfirmasi from '@/components/ModalKonfirmasi.vue'
import PesanGalat from '@/components/PesanGalat.vue'
import StatusKosong from '@/components/StatusKosong.vue'
import Memuat from '@/components/Memuat.vue'
import TombolBesar from '@/components/TombolBesar.vue'
import { useGalat } from '@/composables/useGalat'
import { useToast } from '@/composables/useToast'

const { errors, pesanGalat, memuat: sedangKirim, tanganiGalat, bersihkan } = useGalat()
const { tampil: toast } = useToast()

const daftar = ref([])
const sedangMuat = ref(false)

const modeForm = ref('tutup') // tutup | tambah | ubah
const sedangUbah = ref(null)
const nama = ref('')

const targetToggle = ref(null)
const modalKonfirmasi = ref(false)
const modalNonaktif = ref(false)

const targetHapus = ref(null)
const modalHapus = ref(false)
const sedangHapus = ref(false)

async function muat() {
  sedangMuat.value = true
  try {
    const res = await adminApi.getDivisions()
    daftar.value = res.data?.data || []
  } catch (err) {
    tanganiGalat(err)
  } finally {
    sedangMuat.value = false
  }
}

onMounted(muat)

function bukaTambah() {
  bersihkan()
  sedangUbah.value = null
  nama.value = ''
  modeForm.value = 'tambah'
}

function bukaUbah(divisi) {
  bersihkan()
  sedangUbah.value = divisi
  nama.value = divisi.nama
  modeForm.value = 'ubah'
}

async function simpan() {
  bersihkan()
  const teks = nama.value.trim()
  if (teks.length < 2 || teks.length > 100) {
    errors.value = { nama: ['Nama minimal 2 dan maksimal 100 karakter.'] }
    return
  }

  sedangKirim.value = true
  try {
    if (modeForm.value === 'tambah') {
      await adminApi.createDivision({ nama: teks })
      toast(`Divisi "${teks}" ditambahkan.`)
    } else {
      await adminApi.updateDivision(sedangUbah.value.id, { nama: teks })
      toast('Nama divisi diubah.')
    }
    modeForm.value = 'tutup'
    await muat()
  } catch (err) {
    tanganiGalat(err)
  } finally {
    sedangKirim.value = false
  }
}

function mintaToggle(divisi) {
  bersihkan()
  targetToggle.value = divisi
  if (divisi.aktif) {
    modalKonfirmasi.value = true
  } else {
    jalankanToggle()
  }
}

// BR-27: divisi selalu boleh dinonaktifkan.
async function jalankanToggle() {
  modalKonfirmasi.value = false
  const divisi = targetToggle.value
  if (!divisi) return

  modalNonaktif.value = true
  try {
    await adminApi.updateDivision(divisi.id, { aktif: !divisi.aktif })
    toast(divisi.aktif ? `Divisi "${divisi.nama}" dinonaktifkan.` : `Divisi "${divisi.nama}" diaktifkan.`)
    await muat()
  } catch (err) {
    tanganiGalat(err)
    toast(pesanGalat.value || 'Gagal mengubah status divisi.', 'galat')
  } finally {
    modalNonaktif.value = false
    targetToggle.value = null
  }
}

function mintaHapus(divisi) {
  bersihkan()
  targetHapus.value = divisi
  modalHapus.value = true
}

async function jalankanHapus() {
  if (!targetHapus.value) return
  sedangHapus.value = true
  try {
    await adminApi.deleteDivision(targetHapus.value.id)
    toast(`Divisi "${targetHapus.value.nama}" berhasil dihapus.`)
    modalHapus.value = false
    targetHapus.value = null
    await muat()
  } catch (err) {
    modalHapus.value = false
    tanganiGalat(err)
    toast(pesanGalat.value || 'Gagal menghapus divisi.', 'galat')
  } finally {
    sedangHapus.value = false
  }
}
</script>

<template>
  <section class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4 pb-4 border-b border-[#E5E7EB]">
      <div>
        <h2 class="text-xl md:text-2xl font-semibold tracking-[-0.025em] text-[#0B0C0E]">Divisi</h2>
        <p class="text-sm text-[#565B64] mt-0.5">Kelola data divisi tim: tambah baru, ubah nama, atau nonaktifkan divisi</p>
      </div>
      <TombolBesar varian="aksen" ukuran="sedang" @click="bukaTambah">Tambah Divisi</TombolBesar>
    </div>

    <PesanGalat v-if="pesanGalat" :pesan="pesanGalat" />

    <Memuat v-if="sedangMuat" tipe="skeleton" :baris="3" />
    <StatusKosong v-else-if="daftar.length === 0" judul="Belum ada divisi" />

    <div v-else class="bg-white rounded-2xl border border-[#E5E7EB] shadow-[0_1px_2px_rgba(11,12,14,0.04)] divide-y divide-[#E5E7EB]">
      <div
        v-for="d in daftar"
        :key="d.id"
        class="flex flex-wrap items-center gap-3 px-5 py-3.5"
      >
        <div class="flex-1 min-w-0">
          <p class="font-semibold text-[#0B0C0E] truncate">{{ d.nama }}</p>
        </div>

        <span
          :class="[
            'inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-medium border whitespace-nowrap',
            d.aktif ? 'bg-[#ECFDF3] text-[#166534] border-[#BBF7D0]' : 'bg-[#F3F4F6] text-[#565B64] border-[#E5E7EB]',
          ]"
        >
          {{ d.aktif ? 'Aktif' : 'Nonaktif' }}
        </span>

        <div class="flex items-center gap-2">
          <TombolBesar varian="sekunder" ukuran="sedang" @click="bukaUbah(d)">Ubah</TombolBesar>
          <TombolBesar
            varian="sekunder"
            ukuran="sedang"
            :dinonaktifkan="modalNonaktif"
            @click="mintaToggle(d)"
          >
            {{ d.aktif ? 'Nonaktifkan' : 'Aktifkan' }}
          </TombolBesar>
          <TombolBesar varian="bahaya" ukuran="sedang" @click="mintaHapus(d)">Hapus</TombolBesar>
        </div>
      </div>
    </div>

    <!-- Form tambah/ubah nama -->
    <div
      v-if="modeForm !== 'tutup'"
      class="fixed inset-0 z-50 bg-[#0B0C0E]/60 backdrop-blur-xs flex items-center justify-center p-4"
      role="dialog"
      aria-modal="true"
      @click.self="modeForm = 'tutup'"
      @keydown.esc="modeForm = 'tutup'"
    >
      <div class="bg-white rounded-3xl p-6 max-w-md w-full shadow-[0_1px_2px_rgba(11,12,14,0.12),0_16px_48px_-12px_rgba(11,12,14,0.28)] border border-[#E5E7EB] space-y-4">
        <h3 class="text-lg font-semibold text-[#0B0C0E]">
          {{ modeForm === 'tambah' ? 'Tambah Divisi' : 'Ubah Divisi' }}
        </h3>

        <FormField id="nama" label="Nama Divisi" wajib :galat="errors.nama?.[0]">
          <input
            id="nama"
            v-model="nama"
            type="text"
            maxlength="100"
            class="w-full min-h-[44px] px-3.5 bg-[#F8F8F9] border border-[#E5E7EB] rounded-xl text-sm text-[#0B0C0E] focus:bg-white focus:border-[#1F4FE0] focus:outline-none focus:ring-2 focus:ring-[#1F4FE0]/15"
          >
        </FormField>

        <div class="flex justify-end gap-2 pt-3 border-t border-[#E5E7EB]">
          <TombolBesar varian="sekunder" ukuran="sedang" @click="modeForm = 'tutup'">Batal</TombolBesar>
          <TombolBesar varian="aksen" ukuran="sedang" :memuat="sedangKirim" @click="simpan">
            {{ modeForm === 'tambah' ? 'Tambah' : 'Simpan' }}
          </TombolBesar>
        </div>
      </div>
    </div>

    <!-- Konfirmasi nonaktif -->
    <ModalKonfirmasi
      :terbuka="modalKonfirmasi"
      judul="Nonaktifkan Divisi"
      :pesan="`Nonaktifkan divisi &quot;${targetToggle?.nama}&quot;? Divisi yang nonaktif tidak bisa dipilih peminjam.`"
      teks-batal="Jangan"
      teks-konfirmasi="Ya, Nonaktifkan"
      :memuat="modalNonaktif"
      @update:terbuka="modalKonfirmasi = $event"
      @konfirmasi="jalankanToggle"
    />

    <!-- Konfirmasi hapus -->
    <ModalKonfirmasi
      :terbuka="modalHapus"
      judul="Hapus Divisi"
      :pesan="`Hapus divisi &quot;${targetHapus?.nama}&quot; secara permanen? Tindakan ini hanya dapat dilakukan bila divisi belum pernah memiliki riwayat peminjaman.`"
      teks-batal="Batal"
      teks-konfirmasi="Ya, Hapus"
      varian-konfirmasi="bahaya"
      :memuat="sedangHapus"
      @update:terbuka="modalHapus = $event"
      @konfirmasi="jalankanHapus"
    />
  </section>
</template>

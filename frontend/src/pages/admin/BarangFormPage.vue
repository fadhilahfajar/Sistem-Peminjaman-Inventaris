<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { adminApi } from '@/api'
import FormField from '@/components/FormField.vue'
import InputJumlah from '@/components/InputJumlah.vue'
import PesanGalat from '@/components/PesanGalat.vue'
import TombolBesar from '@/components/TombolBesar.vue'
import { useGalat } from '@/composables/useGalat'
import { useToast } from '@/composables/useToast'

const route = useRoute()
const router = useRouter()
const { errors, pesanGalat, memuat: sedangKirim, tanganiGalat, bersihkan } = useGalat()
const { tampil: toast } = useToast()

// Bila ada param id, halaman berubah menjadi mode ubah.
const idUbah = computed(() => (route.params.id ? Number(route.params.id) : null))

const nama = ref('')
const deskripsi = ref('')
const kategoriId = ref('')
const bolehDiperpanjang = ref(true)
const jumlahAwal = ref(0)

// Foto barang
const inputBerkasRef = ref(null)
const berkasFoto = ref(null)
const previewFoto = ref(null)
const fotoUrlServer = ref(null)
const hapusFoto = ref(false)

const kategoriDaftar = ref([])
const sedangMuat = ref(false)

function onPilihFoto(e) {
  const file = e.target.files?.[0]
  if (!file) return

  // Validasi tipe file
  const tipeValid = ['image/jpeg', 'image/png', 'image/webp']
  if (!tipeValid.includes(file.type)) {
    errors.value = { foto: ['Format file harus JPEG, PNG, atau WebP.'] }
    e.target.value = ''
    return
  }

  // Validasi ukuran maks 2MB
  if (file.size > 2 * 1024 * 1024) {
    errors.value = { foto: ['Ukuran file foto maksimal 2 MB.'] }
    e.target.value = ''
    return
  }

  berkasFoto.value = file
  hapusFoto.value = false
  previewFoto.value = URL.createObjectURL(file)
}

function buangFoto() {
  berkasFoto.value = null
  previewFoto.value = null
  fotoUrlServer.value = null
  hapusFoto.value = true
  if (inputBerkasRef.value) {
    inputBerkasRef.value.value = ''
  }
}

async function muatKategori() {
  try {
    const res = await adminApi.getCategories()
    kategoriDaftar.value = (res.data?.data || []).filter((k) => k.aktif)
  } catch (err) {
    tanganiGalat(err)
  }
}

async function muatBarang() {
  sedangMuat.value = true
  try {
    const res = await adminApi.getItem(idUbah.value)
    const barang = res.data?.data

    if (!barang) {
      toast('Barang tidak ditemukan. Mungkin sudah dihapus.', 'galat')
      router.replace('/admin/barang')
      return
    }

    nama.value = barang.nama
    deskripsi.value = barang.deskripsi || ''
    kategoriId.value = String(barang.kategori?.id ?? '')
    bolehDiperpanjang.value = Boolean(barang.boleh_diperpanjang)
    fotoUrlServer.value = barang.foto_url || null
  } catch (err) {
    tanganiGalat(err)
  } finally {
    sedangMuat.value = false
  }
}

onMounted(async () => {
  await muatKategori()
  if (idUbah.value) {
    await muatBarang()
  }
})

async function simpan() {
  bersihkan()
  const teks = nama.value.trim()
  const galatKlien = {}

  if (teks.length < 2 || teks.length > 150) {
    galatKlien.nama = ['Nama minimal 2 dan maksimal 150 karakter.']
  }
  if (!kategoriId.value) {
    galatKlien.kategori_id = ['Kategori wajib dipilih.']
  }
  if (idUbah.value === null && Number(jumlahAwal.value) < 0) {
    galatKlien.jumlah_awal = ['Jumlah awal tidak boleh negatif.']
  }

  if (Object.keys(galatKlien).length > 0) {
    errors.value = galatKlien
    pesanGalat.value = 'Mohon periksa kembali isian formulir.'
    return
  }

  sedangKirim.value = true
  try {
    const formData = new FormData()
    formData.append('nama', teks)
    if (deskripsi.value.trim()) {
      formData.append('deskripsi', deskripsi.value.trim())
    }
    formData.append('kategori_id', String(kategoriId.value))
    formData.append('boleh_diperpanjang', bolehDiperpanjang.value ? '1' : '0')

    if (idUbah.value === null) {
      formData.append('jumlah_awal', String(Number(jumlahAwal.value) || 0))
      if (berkasFoto.value) {
        formData.append('foto', berkasFoto.value)
      }
      await adminApi.createItem(formData)
      toast('Barang ditambahkan.')
    } else {
      if (berkasFoto.value) {
        formData.append('foto', berkasFoto.value)
      } else if (hapusFoto.value) {
        formData.append('hapus_foto', '1')
      }
      await adminApi.updateItem(idUbah.value, formData)
      toast('Barang diubah.')
    }
    router.push('/admin/barang')
  } catch (err) {
    tanganiGalat(err)
  } finally {
    sedangKirim.value = false
  }
}
</script>

<template>
  <section class="space-y-6 max-w-2xl">
    <div class="flex items-center justify-between gap-4 pb-4 border-b border-[#E5E7EB]">
      <div>
        <h2 class="text-xl md:text-2xl font-semibold tracking-[-0.025em] text-[#0B0C0E]">
          {{ idUbah ? 'Ubah Barang' : 'Tambah Barang' }}
        </h2>
        <p class="text-sm text-[#565B64] mt-0.5">
          {{ idUbah ? 'Perubahan angka stok dilakukan lewat menu penyesuaian stok di daftar barang' : 'Masukkan data dasar barang baru dan stok awal yang tersedia' }}
        </p>
      </div>
      <TombolBesar varian="sekunder" ukuran="sedang" @click="router.push('/admin/barang')">Kembali</TombolBesar>
    </div>

    <PesanGalat v-if="pesanGalat" :pesan="pesanGalat" />

    <form class="bg-white p-6 rounded-2xl border border-[#E5E7EB] shadow-[0_1px_2px_rgba(11,12,14,0.04)] space-y-5" @submit.prevent="simpan">
      <FormField id="b-nama" label="Nama Barang" wajib :galat="errors.nama?.[0]">
        <input
          id="b-nama"
          v-model="nama"
          type="text"
          maxlength="150"
          placeholder="Contoh: Proyektor Epson EB-X51"
          :disabled="sedangKirim || sedangMuat"
          class="w-full min-h-[44px] px-3.5 bg-[#F8F8F9] border border-[#E5E7EB] rounded-xl text-sm text-[#0B0C0E] placeholder:text-[#636973] focus:bg-white focus:border-[#1F4FE0] focus:outline-none focus:ring-2 focus:ring-[#1F4FE0]/15 transition-[background-color,border-color,box-shadow] duration-150"
        >
      </FormField>

      <FormField id="b-deskripsi" label="Deskripsi" bantuan="Opsional">
        <textarea
          id="b-deskripsi"
          v-model="deskripsi"
          rows="3"
          maxlength="500"
          :disabled="sedangKirim || sedangMuat"
          class="w-full px-3.5 py-2.5 bg-[#F8F8F9] border border-[#E5E7EB] rounded-xl text-sm text-[#0B0C0E] placeholder:text-[#636973] focus:bg-white focus:border-[#1F4FE0] focus:outline-none focus:ring-2 focus:ring-[#1F4FE0]/15 transition-[background-color,border-color,box-shadow] duration-150"
        ></textarea>
      </FormField>

      <!-- Foto Barang -->
      <FormField id="b-foto" label="Foto Barang" bantuan="Format JPG, PNG, atau WebP (maksimal 2 MB)" :galat="errors.foto?.[0]">
        <div class="space-y-3">
          <div v-if="previewFoto || fotoUrlServer" class="flex items-center gap-4 p-3 bg-[#F8F8F9] border border-[#E5E7EB] rounded-xl">
            <img
              :src="previewFoto || fotoUrlServer"
              alt="Preview Foto Barang"
              class="w-20 h-20 object-cover rounded-lg border border-[#E5E7EB] shrink-0"
            />
            <div class="space-y-1">
              <p class="text-xs font-semibold text-[#0B0C0E]">
                {{ previewFoto ? 'Foto baru dipilih' : 'Foto barang saat ini' }}
              </p>
              <button
                type="button"
                class="text-xs text-[#B91C1C] hover:text-[#991B1B] font-medium underline cursor-pointer"
                :disabled="sedangKirim || sedangMuat"
                @click="buangFoto"
              >
                Hapus Foto
              </button>
            </div>
          </div>

          <input
            id="b-foto"
            ref="inputBerkasRef"
            type="file"
            accept="image/jpeg,image/png,image/webp"
            :disabled="sedangKirim || sedangMuat"
            class="block w-full text-xs text-[#565B64] file:mr-4 file:py-2 file:px-4 file:rounded-full file:border file:border-[#E5E7EB] file:text-xs file:font-medium file:bg-[#F3F4F6] file:text-[#0B0C0E] hover:file:bg-[#E5E7EB] cursor-pointer"
            @change="onPilihFoto"
          />
        </div>
      </FormField>

      <FormField id="b-kategori" label="Kategori" wajib bantuan="Hanya kategori aktif yang dapat dipilih" :galat="errors.kategori_id?.[0]">
        <select
          id="b-kategori"
          v-model="kategoriId"
          :disabled="sedangKirim || sedangMuat"
          class="w-full min-h-[44px] px-3.5 bg-[#F8F8F9] border border-[#E5E7EB] rounded-xl text-sm text-[#0B0C0E] focus:bg-white focus:border-[#1F4FE0] focus:outline-none focus:ring-2 focus:ring-[#1F4FE0]/15 transition-[background-color,border-color,box-shadow] duration-150"
        >
          <option value="">Pilih kategori</option>
          <option v-for="k in kategoriDaftar" :key="k.id" :value="String(k.id)">{{ k.nama }}</option>
        </select>
      </FormField>

      <FormField v-if="idUbah === null" id="b-jumlah" label="Jumlah Awal" bantuan="0 sampai 100.000, bawaan 0" :galat="errors.jumlah_awal?.[0]">
        <InputJumlah id="b-jumlah" v-model="jumlahAwal" :min="0" :max="100000" :dinonaktifkan="sedangKirim || sedangMuat" />
      </FormField>

      <label class="flex items-center gap-3 cursor-pointer select-none">
        <input
          v-model="bolehDiperpanjang"
          type="checkbox"
          :disabled="sedangKirim || sedangMuat"
          class="w-4 h-4 rounded border-[#D1D5DB] accent-[#1F4FE0]"
        >
        <span class="text-sm font-medium text-[#0B0C0E]">Boleh diperpanjang oleh peminjam</span>
      </label>

      <div class="flex justify-end gap-2 pt-4 border-t border-[#E5E7EB]">
        <TombolBesar varian="sekunder" ukuran="sedang" :dinonaktifkan="sedangKirim" @click="router.push('/admin/barang')">Batal</TombolBesar>
        <TombolBesar tipe="submit" varian="aksen" ukuran="sedang" :memuat="sedangKirim" :dinonaktifkan="sedangKirim || sedangMuat">
          {{ idUbah ? 'Simpan Perubahan' : 'Tambah Barang' }}
        </TombolBesar>
      </div>
    </form>
  </section>
</template>

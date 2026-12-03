<script setup>
import { onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { adminApi } from '@/api'
import FilterBar from '@/components/FilterBar.vue'
import FormField from '@/components/FormField.vue'
import InputJumlah from '@/components/InputJumlah.vue'
import ModalKonfirmasi from '@/components/ModalKonfirmasi.vue'
import TombolBesar from '@/components/TombolBesar.vue'
import TabelData from '@/components/TabelData.vue'
import { useGalat } from '@/composables/useGalat'
import { useToast } from '@/composables/useToast'

const router = useRouter()
const { pesanGalat, memuat: sedangKirim, tanganiGalat, bersihkan } = useGalat()
const { tampil: toast } = useToast()

// --- Preview foto besar ---
const modalPreviewFoto = ref(false)
const previewSrc = ref('')
const previewJudul = ref('')

function bukaPreviewFoto(url, judul) {
  previewSrc.value = url
  previewJudul.value = judul
  modalPreviewFoto.value = true
}

// --- Daftar barang ---
const kolom = [
  { kunci: 'foto', label: 'Foto' },
  { kunci: 'nama', label: 'Nama' },
  { kunci: 'kategori', label: 'Kategori' },
  { kunci: 'total', label: 'Total' },
  { kunci: 'tersedia', label: 'Tersedia' },
  { kunci: 'rusak', label: 'Rusak' },
  { kunci: 'sedang_keluar', label: 'Dipinjam' },
  { kunci: 'kondisi', label: 'Kondisi' },
  { kunci: 'aksi', label: 'Aksi' },
]

const baris = ref([])
const meta = ref(null)
const sedangMuat = ref(false)

const q = ref('')
const kategori = ref('')
const kategoriDaftar = ref([])

async function muat(halaman = 1) {
  sedangMuat.value = true
  bersihkan()
  try {
    const res = await adminApi.getItems({
      q: q.value.trim() || undefined,
      kategori: kategori.value || undefined,
      page: halaman,
    })
    baris.value = res.data?.data || []
    meta.value = res.data?.meta || null
  } catch (err) {
    tanganiGalat(err)
  } finally {
    sedangMuat.value = false
  }
}

async function muatKategori() {
  try {
    const res = await adminApi.getCategories()
    kategoriDaftar.value = (res.data?.data || []).filter((k) => k.aktif)
  } catch {
    // Filter kategori kosong saja bila gagal
  }
}

onMounted(() => {
  muat()
  muatKategori()
})

function terapkan() {
  muat(1)
}

function aturUlang() {
  q.value = ''
  kategori.value = ''
  muat(1)
}

function namaKategori(baris) {
  return baris.kategori?.nama ?? '-'
}

function labelKondisi(kondisi) {
  return { baik: 'Baik', sebagian_rusak: 'Sebagian Rusak', semua_rusak: 'Semua Rusak' }[kondisi] || kondisi
}

// --- Hapus (soft-delete, BR-14/BR-33) ---
const targetHapus = ref(null)
const modalHapus = ref(false)

function mintaHapus(baris) {
  bersihkan()
  targetHapus.value = baris
  modalHapus.value = true
}

async function jalankanHapus() {
  modalHapus.value = false
  if (!targetHapus.value) return

  sedangKirim.value = true
  try {
    await adminApi.deleteItem(targetHapus.value.id)
    toast(`Barang "${targetHapus.value.nama}" dihapus.`)
    targetHapus.value = null
    await muat(meta.value?.current_page ?? 1)
  } catch (err) {
    tanganiGalat(err)
    toast(pesanGalat.value || 'Gagal menghapus barang.', 'galat')
  } finally {
    sedangKirim.value = false
  }
}

// --- Modal Edit Terpadu (Data, Foto, Penyesuaian Stok, Tandai Rusak) ---
const modalEdit = ref(false)
const targetEdit = ref(null)

// Data barang & foto
const namaEdit = ref('')
const kategoriIdEdit = ref('')
const deskripsiEdit = ref('')
const bolehDiperpanjangEdit = ref(true)

const inputBerkasEditRef = ref(null)
const berkasFotoEdit = ref(null)
const previewFotoEdit = ref(null)
const fotoUrlEdit = ref(null)
const hapusFotoEdit = ref(false)

// Penyesuaian stok (FR-A-10, T-05)
const modeStok = ref('tidak') // 'tidak' | 'kurang' | 'tambah'
const arah = ref('kurang')
const jumlah = ref(1)
const alasan = ref('')

// Tandai rusak (FR-A-09)
const modeRusak = ref(false)
const jumlahRusak = ref(1)
const alasanRusak = ref('')

const galatEdit = ref({})

function onPilihFotoEdit(e) {
  const file = e.target.files?.[0]
  if (!file) return

  const tipeValid = ['image/jpeg', 'image/png', 'image/webp']
  if (!tipeValid.includes(file.type)) {
    galatEdit.value.foto = 'Format berkas foto harus JPEG, PNG, atau WebP.'
    e.target.value = ''
    return
  }

  if (file.size > 2 * 1024 * 1024) {
    galatEdit.value.foto = 'Ukuran berkas foto maksimal 2 MB.'
    e.target.value = ''
    return
  }

  delete galatEdit.value.foto
  berkasFotoEdit.value = file
  hapusFotoEdit.value = false
  previewFotoEdit.value = URL.createObjectURL(file)
}

function buangFotoEdit() {
  berkasFotoEdit.value = null
  previewFotoEdit.value = null
  fotoUrlEdit.value = null
  hapusFotoEdit.value = true
  if (inputBerkasEditRef.value) {
    inputBerkasEditRef.value.value = ''
  }
}

function bukaEdit(baris) {
  bersihkan()
  targetEdit.value = baris
  galatEdit.value = {}

  // Isi data barang saat ini
  namaEdit.value = baris.nama || ''
  kategoriIdEdit.value = String(baris.kategori?.id ?? '')
  deskripsiEdit.value = baris.deskripsi || ''
  bolehDiperpanjangEdit.value = Boolean(baris.boleh_diperpanjang)

  // Foto
  fotoUrlEdit.value = baris.foto_url || null
  berkasFotoEdit.value = null
  previewFotoEdit.value = null
  hapusFotoEdit.value = false
  if (inputBerkasEditRef.value) {
    inputBerkasEditRef.value.value = ''
  }

  // Stok
  modeStok.value = 'tidak'
  arah.value = 'kurang'
  jumlah.value = 1
  alasan.value = ''

  // Rusak
  modeRusak.value = false
  jumlahRusak.value = 1
  alasanRusak.value = ''

  modalEdit.value = true
}

async function simpanSemuaEdit() {
  if (!targetEdit.value) return
  bersihkan()
  galatEdit.value = {}

  const itemId = targetEdit.value.id
  const teksNama = namaEdit.value.trim()

  if (teksNama.length < 2 || teksNama.length > 150) {
    galatEdit.value.nama = 'Nama minimal 2 dan maksimal 150 karakter.'
  }
  if (!kategoriIdEdit.value) {
    galatEdit.value.kategori_id = 'Kategori wajib dipilih.'
  }

  // Validasi stok jika aktif
  const jmlStok = Number(jumlah.value)
  if (modeStok.value !== 'tidak') {
    if (!jmlStok || jmlStok < 1) {
      galatEdit.value.jumlah = 'Jumlah unit penyesuaian minimal 1.'
    }
    if (modeStok.value === 'kurang' && jmlStok > (targetEdit.value.tersedia || 0)) {
      galatEdit.value.jumlah = `Maksimal pengurangan ${targetEdit.value.tersedia} unit (stok tersedia).`
    }
    if (!alasan.value.trim()) {
      galatEdit.value.alasan = 'Alasan penyesuaian stok wajib diisi.'
    }
  }

  // Validasi rusak jika aktif
  const jmlRusak = Number(jumlahRusak.value)
  if (modeRusak.value) {
    if (!jmlRusak || jmlRusak < 1) {
      galatEdit.value.jumlahRusak = 'Jumlah unit rusak minimal 1.'
    }
    if (jmlRusak > (targetEdit.value.tersedia || 0)) {
      galatEdit.value.jumlahRusak = `Maksimal ${targetEdit.value.tersedia} unit (stok tersedia).`
    }
    if (!alasanRusak.value.trim()) {
      galatEdit.value.alasanRusak = 'Alasan atau gejala kerusakan wajib diisi.'
    }
  }

  // Validasi gabungan bila kurang stok dan tandai rusak sama-sama mengurangi unit tersedia
  if (modeStok.value === 'kurang' && modeRusak.value) {
    if (jmlStok + jmlRusak > (targetEdit.value.tersedia || 0)) {
      galatEdit.value.jumlah = `Total unit dikurangi dan ditandai rusak (${jmlStok + jmlRusak}) melebihi stok tersedia (${targetEdit.value.tersedia}).`
    }
  }

  if (Object.keys(galatEdit.value).length > 0) {
    return
  }

  sedangKirim.value = true

  try {
    // 1. Simpan perubahan data barang dan foto jika ada perubahan
    const dataBerubah = (
      teksNama !== targetEdit.value.nama ||
      kategoriIdEdit.value !== String(targetEdit.value.kategori?.id ?? '') ||
      deskripsiEdit.value.trim() !== (targetEdit.value.deskripsi || '') ||
      bolehDiperpanjangEdit.value !== Boolean(targetEdit.value.boleh_diperpanjang) ||
      berkasFotoEdit.value !== null ||
      hapusFotoEdit.value
    )

    if (dataBerubah) {
      const formData = new FormData()
      formData.append('nama', teksNama)
      if (deskripsiEdit.value.trim()) {
        formData.append('deskripsi', deskripsiEdit.value.trim())
      }
      formData.append('kategori_id', String(kategoriIdEdit.value))
      formData.append('boleh_diperpanjang', bolehDiperpanjangEdit.value ? '1' : '0')
      if (berkasFotoEdit.value) {
        formData.append('foto', berkasFotoEdit.value)
      } else if (hapusFotoEdit.value) {
        formData.append('hapus_foto', '1')
      }
      await adminApi.updateItem(itemId, formData)
    }

    // 2. Simpan penyesuaian stok jika aktif
    if (modeStok.value !== 'tidak') {
      arah.value = modeStok.value
      await adminApi.adjustStock(itemId, {
        arah: arah.value,
        jumlah: jmlStok,
        alasan: alasan.value.trim(),
      })
    }

    // 3. Simpan tandai rusak jika aktif
    if (modeRusak.value) {
      await adminApi.markDamaged(itemId, {
        jumlah: jmlRusak,
        alasan: alasanRusak.value.trim(),
      })
    }

    toast(`Perubahan barang "${teksNama}" berhasil disimpan.`)
    modalEdit.value = false
    targetEdit.value = null
    await muat(meta.value?.current_page ?? 1)
  } catch (err) {
    tanganiGalat(err)
    toast(pesanGalat.value || 'Gagal menyimpan perubahan barang.', 'galat')
  } finally {
    sedangKirim.value = false
  }
}

// Ulangi muat bila kembali dari halaman form
watch(() => router.currentRoute.value.path, () => {
  if (router.currentRoute.value.path === '/admin/barang') {
    muat(meta.value?.current_page ?? 1)
  }
})
</script>

<template>
  <section class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4 pb-4 border-b border-[#E5E7EB]">
      <div>
        <h2 class="text-xl md:text-2xl font-semibold tracking-[-0.025em] text-[#0B0C0E]">Barang</h2>
        <p class="text-sm text-[#565B64] mt-0.5">Kelola katalog inventaris dan pantau ketersediaan unit barang</p>
      </div>
      <TombolBesar varian="aksen" ukuran="sedang" @click="router.push('/admin/barang/baru')">Tambah Barang</TombolBesar>
    </div>

    <FilterBar :memuat="sedangMuat" @terapkan="terapkan" @atur-ulang="aturUlang">
      <FormField id="f-q" label="Cari Nama">
        <input
          id="f-q"
          v-model="q"
          type="search"
          placeholder="Contoh: Proyektor"
          class="w-full min-h-[44px] px-3.5 bg-[#F8F8F9] border border-[#E5E7EB] rounded-xl text-sm text-[#0B0C0E] placeholder:text-[#636973] focus:bg-white focus:border-[#1F4FE0] focus:outline-none focus:ring-2 focus:ring-[#1F4FE0]/15 transition-[background-color,border-color,box-shadow] duration-150"
        >
      </FormField>

      <FormField id="f-kategori" label="Kategori">
        <select
          id="f-kategori"
          v-model="kategori"
          class="w-full min-h-[44px] px-3.5 bg-[#F8F8F9] border border-[#E5E7EB] rounded-xl text-sm text-[#0B0C0E] focus:bg-white focus:border-[#1F4FE0] focus:outline-none focus:ring-2 focus:ring-[#1F4FE0]/15 transition-[background-color,border-color,box-shadow] duration-150"
        >
          <option value="">Semua kategori</option>
          <option v-for="k in kategoriDaftar" :key="k.id" :value="k.id">{{ k.nama }}</option>
        </select>
      </FormField>
    </FilterBar>

    <TabelData
      :kolom="kolom"
      :baris="baris"
      :meta="meta"
      :memuat="sedangMuat"
      pesan-kosong="Belum ada barang"
      @ubah-halaman="muat($event)"
    >
      <template #cell-foto="{ baris: b }">
        <div class="flex items-center justify-center">
          <img
            v-if="b.foto_url"
            :src="b.foto_url"
            :alt="b.nama"
            class="w-10 h-10 object-cover rounded-lg border border-[#E5E7EB] cursor-pointer hover:opacity-90 transition-opacity duration-150"
            @click="bukaPreviewFoto(b.foto_url, b.nama)"
          />
          <div
            v-else
            class="w-10 h-10 rounded-lg bg-[#F3F4F6] border border-[#E5E7EB] flex items-center justify-center text-[#636973]"
            title="Tidak ada foto"
          >
            <svg class="w-4 h-4 text-[#636973]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
          </div>
        </div>
      </template>
      <template #cell-kategori="{ baris: b }">{{ namaKategori(b) }}</template>
      <template #cell-kondisi="{ baris: b }">
        <span
          :class="[
            'inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-medium border whitespace-nowrap',
            b.kondisi === 'baik' ? 'bg-[#ECFDF3] text-[#166534] border-[#BBF7D0]'
              : b.kondisi === 'semua_rusak' ? 'bg-[#FEF2F2] text-[#B91C1C] border-[#FECACA]'
              : 'bg-[#FFF7ED] text-[#C2410C] border-[#FED7AA]',
          ]"
        >
          {{ labelKondisi(b.kondisi) }}
        </span>
      </template>
      <template #cell-aksi="{ baris: b }">
        <div class="flex items-center gap-2">
          <TombolBesar varian="sekunder" ukuran="sedang" @click="bukaEdit(b)">Edit</TombolBesar>
          <TombolBesar varian="bahaya" ukuran="sedang" @click="mintaHapus(b)">Hapus</TombolBesar>
        </div>
      </template>
    </TabelData>

    <!-- Modal Edit Terpadu: Foto & Data Barang, Penyesuaian Stok, Tandai Rusak -->
    <div
      v-if="modalEdit"
      class="fixed inset-0 z-50 bg-[#0B0C0E]/60 flex items-center justify-center p-3 sm:p-4 backdrop-blur-xs overflow-y-auto"
      role="dialog"
      aria-modal="true"
      @click.self="modalEdit = false"
      @keydown.esc="modalEdit = false"
    >
      <div class="bg-white rounded-3xl max-w-2xl w-full shadow-[0_1px_2px_rgba(11,12,14,0.12),0_20px_56px_-12px_rgba(11,12,14,0.28)] border border-[#E5E7EB] overflow-hidden my-auto max-h-[92vh] flex flex-col">
        <!-- Header Modal Edit -->
        <div class="px-6 py-4 border-b border-[#E5E7EB] flex items-center justify-between bg-[#F8F8F9] shrink-0">
          <div class="flex items-center gap-3 min-w-0">
            <div class="w-10 h-10 rounded-lg overflow-hidden bg-[#F3F4F6] border border-[#E5E7EB] shrink-0 flex items-center justify-center">
              <img
                v-if="previewFotoEdit || fotoUrlEdit"
                :src="previewFotoEdit || fotoUrlEdit"
                :alt="namaEdit"
                class="w-full h-full object-cover"
              />
              <svg v-else class="w-5 h-5 text-[#636973]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
              </svg>
            </div>
            <div class="min-w-0">
              <h3 class="text-base sm:text-lg font-semibold text-[#0B0C0E] truncate">
                Edit Barang: {{ targetEdit?.nama }}
              </h3>
              <p class="text-xs text-[#565B64] font-mono tabular-nums truncate mt-0.5">
                {{ namaKategori(targetEdit) }} &middot; Total {{ targetEdit?.total }} / Tersedia {{ targetEdit?.tersedia }} / Rusak {{ targetEdit?.rusak }}
              </p>
            </div>
          </div>
          <button
            type="button"
            class="p-1.5 rounded-full text-[#636973] hover:text-[#0B0C0E] hover:bg-[#E5E7EB] transition-colors duration-150 shrink-0 cursor-pointer"
            aria-label="Tutup modal edit"
            @click="modalEdit = false"
          >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>

        <!-- Scrollable Form Body -->
        <div class="p-6 overflow-y-auto space-y-6 text-sm">
          <!-- 1. Bagian Foto & Data Pokok Barang -->
          <div class="space-y-4">
            <div class="flex items-center justify-between pb-1.5 border-b border-[#E5E7EB]">
              <h4 class="text-xs font-semibold text-[#565B64]">
                1. Foto &amp; Data Barang
              </h4>
            </div>

            <!-- Upload Foto Langsung -->
            <div>
              <label class="block text-xs font-medium text-[#0B0C0E] mb-1.5">Foto Barang</label>
              <div class="flex items-start gap-4">
                <div class="relative w-20 h-20 rounded-xl overflow-hidden bg-[#F3F4F6] border border-[#E5E7EB] shrink-0 flex items-center justify-center">
                  <img
                    v-if="previewFotoEdit || fotoUrlEdit"
                    :src="previewFotoEdit || fotoUrlEdit"
                    :alt="namaEdit"
                    class="w-full h-full object-cover"
                  />
                  <svg v-else class="w-8 h-8 text-[#9CA3AF]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                  </svg>
                </div>

                <div class="space-y-1.5 min-w-0">
                  <input
                    ref="inputBerkasEditRef"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    class="hidden"
                    @change="onPilihFotoEdit"
                  />
                  <div class="flex flex-wrap items-center gap-2">
                    <button
                      type="button"
                      class="px-3.5 py-1.5 rounded-full text-xs font-medium bg-[#0B0C0E] text-white hover:bg-[#1E2128] transition-colors duration-150 cursor-pointer"
                      @click="inputBerkasEditRef?.click()"
                    >
                      {{ (previewFotoEdit || fotoUrlEdit) ? 'Ganti Foto' : 'Unggah Foto' }}
                    </button>
                    <button
                      v-if="previewFotoEdit || fotoUrlEdit"
                      type="button"
                      class="px-3.5 py-1.5 rounded-full text-xs font-medium bg-[#FEF2F2] text-[#B91C1C] border border-[#FECACA] hover:bg-[#FEE2E2] transition-colors duration-150 cursor-pointer"
                      @click="buangFotoEdit"
                    >
                      Hapus Foto
                    </button>
                  </div>
                  <p class="text-[11px] text-[#636973]">
                    Format berkas: JPEG, PNG, atau WebP (maksimal 2 MB)
                  </p>
                  <p v-if="galatEdit.foto" class="text-xs text-[#B91C1C] font-medium">
                    {{ galatEdit.foto }}
                  </p>
                </div>
              </div>
            </div>

            <!-- Nama & Kategori -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <FormField id="edit-nama" label="Nama Barang" wajib :galat="galatEdit.nama">
                <input
                  id="edit-nama"
                  v-model="namaEdit"
                  type="text"
                  maxlength="150"
                  placeholder="Nama barang inventaris"
                  class="w-full min-h-[42px] px-3.5 bg-[#F8F8F9] border border-[#E5E7EB] rounded-xl text-sm text-[#0B0C0E] placeholder:text-[#636973] focus:bg-white focus:border-[#1F4FE0] focus:outline-none focus:ring-2 focus:ring-[#1F4FE0]/15 transition-[background-color,border-color,box-shadow] duration-150"
                />
              </FormField>

              <FormField id="edit-kategori" label="Kategori" wajib :galat="galatEdit.kategori_id">
                <select
                  id="edit-kategori"
                  v-model="kategoriIdEdit"
                  class="w-full min-h-[42px] px-3.5 bg-[#F8F8F9] border border-[#E5E7EB] rounded-xl text-sm text-[#0B0C0E] focus:bg-white focus:border-[#1F4FE0] focus:outline-none focus:ring-2 focus:ring-[#1F4FE0]/15 transition-[background-color,border-color,box-shadow] duration-150"
                >
                  <option value="" disabled>Pilih Kategori</option>
                  <option v-for="k in kategoriDaftar" :key="k.id" :value="String(k.id)">
                    {{ k.nama }}
                  </option>
                </select>
              </FormField>
            </div>

            <!-- Deskripsi -->
            <FormField id="edit-deskripsi" label="Deskripsi" bantuan="Opsional">
              <textarea
                id="edit-deskripsi"
                v-model="deskripsiEdit"
                rows="2"
                maxlength="500"
                placeholder="Keterangan tambahan barang"
                class="w-full px-3.5 py-2.5 bg-[#F8F8F9] border border-[#E5E7EB] rounded-xl text-sm text-[#0B0C0E] placeholder:text-[#636973] focus:bg-white focus:border-[#1F4FE0] focus:outline-none focus:ring-2 focus:ring-[#1F4FE0]/15 transition-[background-color,border-color,box-shadow] duration-150"
              ></textarea>
            </FormField>

            <!-- Boleh Diperpanjang -->
            <div class="flex items-center gap-2.5">
              <input
                id="edit-perpanjang"
                v-model="bolehDiperpanjangEdit"
                type="checkbox"
                class="w-4 h-4 rounded border-[#D1D5DB] accent-[#1F4FE0]"
              />
              <label for="edit-perpanjang" class="text-xs text-[#565B64] cursor-pointer select-none">
                Izinkan peminjaman barang ini diperpanjang oleh peminjam
              </label>
            </div>
          </div>

          <!-- 2. Bagian Penyesuaian Stok -->
          <div class="space-y-3 pt-3 border-t border-[#E5E7EB]">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-1">
              <h4 class="text-xs font-semibold text-[#565B64]">
                2. Penyesuaian Stok (Kurang / Tambah Stok)
              </h4>
              <div class="flex items-center gap-1.5 text-xs font-mono tabular-nums">
                <span class="px-2 py-0.5 rounded-md bg-[#F3F4F6] text-[#565B64] font-medium">Total: {{ targetEdit?.total }}</span>
                <span class="px-2 py-0.5 rounded-md bg-[#ECFDF3] text-[#166534] font-medium border border-[#BBF7D0]">Tersedia: {{ targetEdit?.tersedia }}</span>
                <span class="px-2 py-0.5 rounded-md bg-[#FEF2F2] text-[#B91C1C] font-medium border border-[#FECACA]">Rusak: {{ targetEdit?.rusak }}</span>
              </div>
            </div>

            <div class="p-4 bg-[#F8F8F9] border border-[#E5E7EB] rounded-xl space-y-3">
              <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <span class="text-xs font-semibold text-[#0B0C0E]">Pilih Aksi Stok:</span>
                <div class="inline-flex rounded-full border border-[#E5E7EB] p-0.5 bg-[#F3F4F6] text-xs">
                  <button
                    type="button"
                    :class="[
                      'px-3 py-1.5 rounded-full font-medium transition-colors duration-150 cursor-pointer',
                      modeStok === 'tidak' ? 'bg-white text-[#0B0C0E] shadow-2xs' : 'text-[#565B64] hover:text-[#0B0C0E]'
                    ]"
                    @click="modeStok = 'tidak'"
                  >
                    Tidak Berubah
                  </button>
                  <button
                    type="button"
                    :disabled="!targetEdit || targetEdit.tersedia < 1"
                    :class="[
                      'px-3 py-1.5 rounded-full font-medium transition-colors duration-150 cursor-pointer',
                      modeStok === 'kurang' ? 'bg-[#1F4FE0] text-white' : 'text-[#565B64] hover:text-[#1F4FE0]',
                      (!targetEdit || targetEdit.tersedia < 1) ? 'opacity-50 cursor-not-allowed' : ''
                    ]"
                    @click="if (targetEdit && targetEdit.tersedia >= 1) { modeStok = 'kurang'; arah = 'kurang' }"
                  >
                    Kurang Stok (-)
                  </button>
                  <button
                    type="button"
                    :class="[
                      'px-3 py-1.5 rounded-full font-medium transition-colors duration-150 cursor-pointer',
                      modeStok === 'tambah' ? 'bg-[#166534] text-white' : 'text-[#565B64] hover:text-[#166534]'
                    ]"
                    @click="modeStok = 'tambah'; arah = 'tambah'"
                  >
                    Tambah Stok (+)
                  </button>
                </div>
              </div>

              <!-- Input Kurang / Tambah Stok -->
              <div v-if="modeStok !== 'tidak'" class="pt-3 border-t border-[#E5E7EB] space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-start">
                  <FormField
                    id="stok-jumlah"
                    :label="modeStok === 'kurang' ? 'Jumlah Unit Dikurangi' : 'Jumlah Unit Ditambah'"
                    wajib
                    :galat="galatEdit.jumlah"
                    :bantuan="modeStok === 'kurang' ? `Maksimal ${targetEdit?.tersedia} unit (stok tersedia)` : 'Jumlah unit fisik barang masuk'"
                  >
                    <InputJumlah
                      id="stok-jumlah"
                      v-model="jumlah"
                      :min="1"
                      :max="modeStok === 'kurang' ? (targetEdit?.tersedia || 1) : 999"
                    />
                  </FormField>

                  <FormField
                    id="stok-alasan"
                    label="Alasan Penyesuaian"
                    wajib
                    :galat="galatEdit.alasan"
                    bantuan="Wajib diisi untuk catatan mutasi stok"
                  >
                    <input
                      id="stok-alasan"
                      v-model="alasan"
                      type="text"
                      maxlength="500"
                      :placeholder="modeStok === 'kurang' ? 'Contoh: Koreksi fisik barang hilang / rusak parah' : 'Contoh: Pengadaan unit baru oleh tim IT'"
                      class="w-full min-h-[42px] px-3.5 bg-white border border-[#E5E7EB] rounded-xl text-sm text-[#0B0C0E] placeholder:text-[#636973] focus:border-[#1F4FE0] focus:outline-none focus:ring-2 focus:ring-[#1F4FE0]/15"
                    />
                  </FormField>
                </div>
              </div>
            </div>
          </div>

          <!-- 3. Bagian Tandai Unit Rusak -->
          <div class="space-y-3 pt-3 border-t border-[#E5E7EB]">
            <div class="flex items-center justify-between pb-1">
              <h4 class="text-xs font-semibold text-[#565B64]">
                3. Tandai Barang Rusak
              </h4>
              <span class="text-xs text-[#636973]">
                Unit dipindahkan ke antrean perbaikan
              </span>
            </div>

            <div class="p-4 bg-[#F8F8F9] border border-[#E5E7EB] rounded-xl space-y-3">
              <div class="flex items-center justify-between">
                <label class="flex items-center gap-2.5 cursor-pointer select-none">
                  <input
                    v-model="modeRusak"
                    type="checkbox"
                    :disabled="!targetEdit || targetEdit.tersedia < 1"
                    class="w-4 h-4 rounded border-[#D1D5DB] accent-[#B91C1C]"
                  />
                  <span class="text-xs font-medium text-[#0B0C0E]">
                    Tandai unit saat ini sebagai rusak
                  </span>
                </label>
                <span v-if="targetEdit && targetEdit.tersedia < 1" class="text-[11px] text-[#C2410C] bg-[#FFF7ED] px-2 py-0.5 rounded-md border border-[#FED7AA]">
                  Stok tersedia 0
                </span>
              </div>

              <!-- Input Tandai Rusak -->
              <div v-if="modeRusak" class="pt-3 border-t border-[#E5E7EB] space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-start">
                  <FormField
                    id="rusak-jumlah"
                    label="Jumlah Unit Rusak"
                    wajib
                    :galat="galatEdit.jumlahRusak"
                    :bantuan="`Maksimal ${targetEdit?.tersedia} unit (stok tersedia saat ini)`"
                  >
                    <InputJumlah
                      id="rusak-jumlah"
                      v-model="jumlahRusak"
                      :min="1"
                      :max="targetEdit?.tersedia || 1"
                    />
                  </FormField>

                  <FormField
                    id="rusak-alasan"
                    label="Alasan / Gejala Kerusakan"
                    wajib
                    :galat="galatEdit.alasanRusak"
                    bantuan="Wajib diisi untuk antrean perbaikan"
                  >
                    <input
                      id="rusak-alasan"
                      v-model="alasanRusak"
                      type="text"
                      maxlength="500"
                      placeholder="Contoh: Layar retak / port kabel longgar"
                      class="w-full min-h-[42px] px-3.5 bg-white border border-[#E5E7EB] rounded-xl text-sm text-[#0B0C0E] placeholder:text-[#636973] focus:border-[#1F4FE0] focus:outline-none focus:ring-2 focus:ring-[#1F4FE0]/15"
                    />
                  </FormField>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Footer Modal Edit -->
        <div class="px-6 py-4 border-t border-[#E5E7EB] bg-[#F8F8F9] flex items-center justify-between shrink-0">
          <div class="text-xs text-[#B91C1C] font-medium">
            <span v-if="pesanGalat">{{ pesanGalat }}</span>
          </div>
          <div class="flex items-center gap-2">
            <TombolBesar varian="sekunder" ukuran="sedang" @click="modalEdit = false">
              Batal
            </TombolBesar>
            <TombolBesar
              varian="aksen"
              ukuran="sedang"
              :memuat="sedangKirim"
              @click="simpanSemuaEdit"
            >
              Simpan Perubahan
            </TombolBesar>
          </div>
        </div>
      </div>
    </div>

    <!-- Konfirmasi hapus -->
    <ModalKonfirmasi
      :terbuka="modalHapus"
      judul="Hapus Barang"
      :pesan="`Hapus barang &quot;${targetHapus?.nama}&quot;? Barang tidak akan tampil di katalog dan tabel (soft-delete).`"
      teks-batal="Jangan Hapus"
      teks-konfirmasi="Ya, Hapus"
      varian-konfirmasi="bahaya"
      :memuat="sedangKirim"
      @update:terbuka="modalHapus = $event"
      @konfirmasi="jalankanHapus"
    />

    <!-- Modal Preview Foto Besar -->
    <div
      v-if="modalPreviewFoto"
      class="fixed inset-0 z-50 bg-[#0B0C0E]/65 backdrop-blur-xs flex items-center justify-center p-4"
      role="dialog"
      aria-modal="true"
      @click.self="modalPreviewFoto = false"
      @keydown.esc="modalPreviewFoto = false"
    >
      <div class="bg-white rounded-3xl p-4 max-w-lg w-full shadow-[0_1px_2px_rgba(11,12,14,0.12),0_20px_56px_-12px_rgba(11,12,14,0.3)] border border-[#E5E7EB] space-y-3">
        <div class="flex items-center justify-between pb-2.5 border-b border-[#E5E7EB]">
          <h3 class="text-sm font-semibold text-[#0B0C0E] truncate">{{ previewJudul }}</h3>
          <button
            type="button"
            class="text-[#636973] hover:text-[#0B0C0E] hover:bg-[#F3F4F6] rounded-full p-1.5 transition-colors duration-150 cursor-pointer"
            aria-label="Tutup pratinjau foto"
            @click="modalPreviewFoto = false"
          >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>
        <div class="flex items-center justify-center bg-[#F8F8F9] rounded-xl overflow-hidden max-h-[70vh] border border-[#E5E7EB]">
          <img :src="previewSrc" :alt="previewJudul" class="max-h-[65vh] object-contain rounded-lg" />
        </div>
      </div>
    </div>
  </section>
</template>

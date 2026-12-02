<script setup>
import { computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import BadgeLencana from '@/components/BadgeLencana.vue'
import BadgeStatus from '@/components/BadgeStatus.vue'
import TombolBesar from '@/components/TombolBesar.vue'
import { useKioskStore } from '@/stores/kiosk'
import { formatTanggalIndo, formatWaktuIndo } from '@/utils/tanggal'

const router = useRouter()
const kioskStore = useKioskStore()

const kartu = computed(() => kioskStore.kartuPinjam)

onMounted(() => {
  // Sesuai DESAIN 10.1: bila halaman kartu dimuat ulang dan tidak ada data di memori,
  // kembalikan peminjam ke layar Cek.
  if (!kartu.value || !kartu.value.kode_pinjam) {
    router.replace('/cek')
  }
})

function kembaliKeCek() {
  kioskStore.hapusKode()
  router.push('/cek')
}

function keHalamanKlaim() {
  router.push('/klaim')
}

function keHalamanPerpanjang() {
  router.push('/perpanjang')
}

function keHalamanBatal() {
  router.push('/batal')
}
</script>

<template>
  <div v-if="kartu" class="space-y-6 max-w-4xl mx-auto py-2">
    <!-- Navigasi Atas -->
    <div class="flex items-center justify-between gap-4 pb-4 border-b border-[#E5E7EB]">
      <div>
        <h2 class="text-2xl md:text-3xl font-semibold tracking-[-0.025em] text-[#0B0C0E]">
          Kartu Peminjaman
        </h2>
        <p class="text-sm text-[#565B64] mt-0.5">
          Informasi rincian transaksi dan status pengembalian barang
        </p>
      </div>

      <div class="flex items-center gap-2">
        <TombolBesar varian="sekunder" ukuran="sedang" @click="kembaliKeCek">
          Cek Kode Lain
        </TombolBesar>
      </div>
    </div>

    <!-- Kartu Utama Ringkasan Transaksi -->
    <section class="bg-white rounded-2xl border border-[#E5E7EB] p-6 shadow-[0_1px_2px_rgba(11,12,14,0.04)] space-y-5">
      <!-- Baris Atas: Kode Pinjam Besar & Badge Status -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-[#E5E7EB]">
        <div>
          <span class="text-xs font-medium text-[#565B64] block">
            {{ kartu.pemesanan ? 'Kode pemesanan' : 'Kode peminjaman' }}
          </span>
          <span class="text-2xl md:text-3xl font-mono font-semibold tracking-wider text-[#0B0C0E] tabular-nums">
            {{ kartu.kode_pinjam }}
          </span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <!-- Status Utama -->
          <BadgeStatus
            :status="kartu.status"
            :hari-terlambat="kartu.hitung_mundur?.hari_terlambat || 0"
            ukuran="besar"
          />

          <!-- Lencana Tambahan -->
          <BadgeLencana
            v-for="l in kartu.lencana"
            :key="l"
            :lencana="l"
            :diperpanjang-kali="kartu.perpanjangan?.terpakai || 0"
            ukuran="sedang"
          />
        </div>
      </div>

      <!-- Banner Status Khusus & Hitung Mundur (FR-K-04) -->
      <!-- Kasus 1: Pemesanan -->
      <div
        v-if="kartu.pemesanan"
        class="p-4 rounded-xl bg-[#F5F3FF] border border-[#DDD6FE] text-[#5B21B6] flex items-start gap-3"
      >
        <svg class="w-5 h-5 text-[#6D28D9] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
        </svg>
        <div>
          <h4 class="font-semibold text-base text-[#0B0C0E]">
            Dipesan, mulai {{ formatTanggalIndo(kartu.tanggal_pinjam) }}
          </h4>
          <p class="text-xs md:text-sm text-[#565B64] mt-0.5 leading-relaxed">
            Stok barang inventaris telah ditahan untuk Anda. Ambil barang pada tanggal mulai pemesanan atau batalkan sebelum tanggal tersebut bila batal digunakan.
          </p>
        </div>
      </div>

      <!-- Kasus 2: Terlambat -->
      <div
        v-else-if="kartu.hitung_mundur?.hari_terlambat > 0"
        class="p-4 rounded-xl bg-[#FEF2F2] border border-[#FECACA] text-[#991B1B] flex items-start gap-3"
      >
        <svg class="w-5 h-5 text-[#B91C1C] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <div>
          <h4 class="font-semibold text-base text-[#B91C1C] tabular-nums">
            Terlambat {{ kartu.hitung_mundur.hari_terlambat }} hari
          </h4>
          <p class="text-xs md:text-sm text-[#991B1B] mt-0.5 leading-relaxed">
            Batas pengembalian telah lewat sejak {{ formatTanggalIndo(kartu.batas_kembali) }}. Harap segera ajukan pengembalian dan serahkan unit barang ke petugas IT.
          </p>
        </div>
      </div>

      <!-- Kasus 3: Berjalan normal (sisa hari) -->
      <div
        v-else-if="kartu.status === 'dipinjam' && kartu.hitung_mundur?.sisa_hari !== null"
        class="p-4 rounded-xl bg-[#E9EEFD] border border-[#C7D6FA] text-[#0B0C0E] flex items-start gap-3"
      >
        <div class="w-8 h-8 rounded-lg bg-white text-[#1F4FE0] border border-[#C7D6FA] flex items-center justify-center shrink-0 mt-0.5">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
          </svg>
        </div>
        <div>
          <h4 class="font-semibold text-base text-[#0B0C0E] tabular-nums">
            Sisa {{ kartu.hitung_mundur.sisa_hari }} hari lagi
          </h4>
          <p class="text-xs md:text-sm text-[#565B64] mt-0.5 leading-relaxed">
            Batas pengembalian: <strong class="font-semibold text-[#0B0C0E]">{{ formatTanggalIndo(kartu.batas_kembali) }}</strong>. Anda dapat mengajukan perpanjangan batas waktu jika kuota masih tersedia.
          </p>
        </div>
      </div>

      <!-- Detail Grid Peminjam & Tanggal -->
      <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 text-xs md:text-sm pt-1">
        <div class="p-3.5 bg-[#F8F8F9] rounded-xl border border-[#E5E7EB] space-y-0.5">
          <span class="text-[#636973] font-medium block text-xs">Peminjam</span>
          <span class="font-semibold text-[#0B0C0E] block truncate">{{ kartu.nama_peminjam }}</span>
          <span class="text-[#565B64] text-xs capitalize block">{{ kartu.tipe_peminjam }}</span>
        </div>

        <div class="p-3.5 bg-[#F8F8F9] rounded-xl border border-[#E5E7EB] space-y-0.5">
          <span class="text-[#636973] font-medium block text-xs">Divisi</span>
          <span class="font-semibold text-[#0B0C0E] block truncate">{{ kartu.division?.nama || '-' }}</span>
        </div>

        <div class="p-3.5 bg-[#F8F8F9] rounded-xl border border-[#E5E7EB] space-y-0.5">
          <span class="text-[#636973] font-medium block text-xs">Tanggal Pinjam</span>
          <span class="font-semibold text-[#0B0C0E] tabular-nums block">{{ formatTanggalIndo(kartu.tanggal_pinjam) }}</span>
        </div>

        <div class="p-3.5 bg-[#F8F8F9] rounded-xl border border-[#E5E7EB] space-y-0.5">
          <span class="text-[#636973] font-medium block text-xs">Batas Kembali</span>
          <span class="font-semibold text-[#0B0C0E] tabular-nums block">{{ formatTanggalIndo(kartu.batas_kembali) }}</span>
          <span
            v-if="kartu.batas_kembali_awal && kartu.batas_kembali_awal !== kartu.batas_kembali"
            class="text-[11px] text-[#636973] block font-mono tabular-nums"
          >
            Awal: {{ formatTanggalIndo(kartu.batas_kembali_awal) }}
          </span>
        </div>
      </div>

      <div
        v-if="kartu.keperluan"
        class="p-4 bg-[#F8F8F9] rounded-xl border border-[#E5E7EB] space-y-1 text-xs md:text-sm"
      >
        <span class="text-[#636973] font-medium block text-xs">Keperluan</span>
        <span class="font-medium text-[#0B0C0E] block whitespace-pre-line">{{ kartu.keperluan }}</span>
      </div>

      <!-- Info Kuota Perpanjangan (FR-K-04) -->
      <div
        v-if="!kartu.pemesanan && kartu.status !== 'dibatalkan'"
        class="text-xs text-[#565B64] bg-[#F8F8F9] px-4 py-3 rounded-xl flex flex-wrap items-center justify-between gap-2 border border-[#E5E7EB]"
      >
        <span>
          Status perpanjangan: <strong class="font-semibold font-mono tabular-nums text-[#0B0C0E]">{{ kartu.perpanjangan?.terpakai || 0 }}</strong> dari <strong class="font-semibold font-mono tabular-nums text-[#0B0C0E]">{{ kartu.perpanjangan?.maks || 0 }}</strong> terpakai
        </span>
        <span class="font-semibold font-mono tabular-nums text-[#0B0C0E]">
          Sisa kuota: {{ kartu.perpanjangan?.sisa_kuota ?? 0 }} kali
        </span>
      </div>
    </section>

    <!-- Daftar Barang & Status Unit (FR-K-04) -->
    <section class="bg-white rounded-2xl border border-[#E5E7EB] p-6 shadow-[0_1px_2px_rgba(11,12,14,0.04)] space-y-4">
      <div class="border-b border-[#E5E7EB] pb-3">
        <h3 class="text-lg md:text-xl font-semibold text-[#0B0C0E]">
          Daftar Barang Inventaris
        </h3>
        <p class="text-xs md:text-sm text-[#565B64] mt-0.5">
          Rincian status unit per barang: dipinjam, menunggu verifikasi petugas, terverifikasi, dan sisa
        </p>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs md:text-sm border-collapse min-w-[550px]">
          <thead>
            <tr class="border-b border-[#E5E7EB] text-[#565B64] text-xs font-semibold bg-[#F8F8F9]">
              <th class="py-3 px-3 rounded-tl-lg">Nama Barang</th>
              <th class="py-3 px-3 text-center">Dipinjam</th>
              <th class="py-3 px-3 text-center">Menunggu</th>
              <th class="py-3 px-3 text-center">Terverifikasi</th>
              <th class="py-3 px-3 text-center rounded-tr-lg">Sisa</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-[#E5E7EB]">
            <tr
              v-for="item in kartu.items"
              :key="item.item_id"
              class="hover:bg-[#F8F8F9] transition-colors duration-150"
            >
              <td class="py-3.5 px-3">
                <span class="font-semibold text-[#0B0C0E] block text-sm">{{ item.nama }}</span>
                <span
                  v-if="!item.boleh_diperpanjang"
                  class="text-[11px] text-[#C2410C] bg-[#FFF7ED] px-2 py-0.5 rounded-md inline-block mt-1 border border-[#FED7AA]"
                >
                  Tidak boleh diperpanjang
                </span>
              </td>
              <td class="py-3.5 px-3 text-center font-mono tabular-nums font-semibold text-[#0B0C0E]">
                {{ item.qty_dipinjam }} unit
              </td>
              <td class="py-3.5 px-3 text-center">
                <span
                  :class="[
                    'font-mono tabular-nums font-medium px-2 py-0.5 rounded-lg text-xs',
                    item.menunggu > 0 ? 'bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]' : 'text-[#636973]',
                  ]"
                >
                  {{ item.menunggu }} unit
                </span>
              </td>
              <td class="py-3.5 px-3 text-center">
                <span
                  :class="[
                    'font-mono tabular-nums font-medium px-2 py-0.5 rounded-lg text-xs',
                    item.terverifikasi > 0 ? 'bg-[#ECFDF3] text-[#166534] border border-[#BBF7D0]' : 'text-[#636973]',
                  ]"
                >
                  {{ item.terverifikasi }} unit
                </span>
              </td>
              <td class="py-3.5 px-3 text-center">
                <span
                  :class="[
                    'font-mono tabular-nums font-semibold px-2.5 py-1 rounded-lg text-xs',
                    item.sisa > 0 ? 'bg-[#E9EEFD] text-[#1840BD] border border-[#C7D6FA]' : 'bg-[#F3F4F6] text-[#636973]',
                  ]"
                >
                  {{ item.sisa }} unit
                </span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <!-- Riwayat Klaim Pengembalian (FR-K-04 & FR-K-09) -->
    <section class="bg-white rounded-2xl border border-[#E5E7EB] p-6 shadow-[0_1px_2px_rgba(11,12,14,0.04)] space-y-4">
      <div class="border-b border-[#E5E7EB] pb-3">
        <h3 class="text-lg md:text-xl font-semibold text-[#0B0C0E]">
          Riwayat Pengembalian (Klaim)
        </h3>
        <p class="text-xs md:text-sm text-[#565B64] mt-0.5">
          Riwayat permohonan pengembalian barang dan hasil pemeriksaan fisik oleh petugas IT
        </p>
      </div>

      <!-- Jika Ada Klaim -->
      <div v-if="kartu.klaim && kartu.klaim.length > 0" class="space-y-4">
        <div
          v-for="c in kartu.klaim"
          :key="c.kode_klaim"
          class="border border-[#E5E7EB] rounded-xl p-4 md:p-5 space-y-3 bg-[#F8F8F9]"
        >
          <!-- Header Baris Klaim -->
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2.5 border-b border-[#E5E7EB]">
            <div class="flex items-center gap-2">
              <span class="font-mono font-semibold text-[#0B0C0E] text-sm px-2 py-0.5 rounded-lg bg-white border border-[#E5E7EB]">
                {{ c.kode_klaim }}
              </span>
              <span
                :class="[
                  'text-xs font-medium px-2.5 py-0.5 rounded-lg border',
                  c.status === 'diverifikasi'
                    ? 'bg-[#ECFDF3] text-[#166534] border-[#BBF7D0]'
                    : 'bg-[#FFF7ED] text-[#C2410C] border-[#FED7AA]',
                ]"
              >
                {{ c.status === 'diverifikasi' ? 'Diverifikasi' : 'Menunggu Verifikasi' }}
              </span>
            </div>

            <span class="text-xs text-[#565B64] font-mono tabular-nums">
              Diajukan: {{ formatWaktuIndo(c.diklaim_pada) }}
            </span>
          </div>

          <!-- Catatan Peminjam saat mengajukan -->
          <div v-if="c.catatan_peminjam" class="text-xs text-[#565B64] bg-white p-3 rounded-xl border border-[#E5E7EB]">
            <strong class="font-semibold text-[#0B0C0E]">Catatan Peminjam:</strong>
            <p class="mt-0.5 text-[#0B0C0E]">{{ c.catatan_peminjam }}</p>
          </div>

          <!-- Hasil Verifikasi Petugas IT (FR-K-09) -->
          <div v-if="c.status === 'diverifikasi'" class="space-y-3 pt-1">
            <!-- Rincian Hasil Barang -->
            <div v-if="c.hasil && c.hasil.length > 0" class="space-y-1.5">
              <span class="text-xs font-semibold text-[#0B0C0E] block">
                Hasil Pemeriksaan Fisik:
              </span>
              <div class="space-y-1.5">
                <div
                  v-for="(h, idx) in c.hasil"
                  :key="idx"
                  class="bg-white p-3 rounded-xl border border-[#E5E7EB] text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2"
                >
                  <div>
                    <span class="font-semibold text-[#0B0C0E] block">{{ h.nama }}</span>
                    <span class="text-[#565B64] text-[11px]">
                      Kondisi dilaporkan: <strong class="capitalize font-medium text-[#0B0C0E]">{{ h.kondisi_dilaporkan }}</strong> (<span class="font-mono tabular-nums">{{ h.qty }}</span> unit)
                    </span>
                  </div>

                  <!-- Hasil 4 Kategori -->
                  <div class="flex flex-wrap items-center gap-1.5 font-mono tabular-nums">
                    <span v-if="h.qty_baik > 0" class="px-2 py-0.5 rounded-md bg-[#ECFDF3] text-[#166534] border border-[#BBF7D0] font-medium text-[11px]">
                      Baik: {{ h.qty_baik }}
                    </span>
                    <span v-if="h.qty_rusak > 0" class="px-2 py-0.5 rounded-md bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA] font-medium text-[11px]">
                      Rusak: {{ h.qty_rusak }}
                    </span>
                    <span v-if="h.qty_hilang > 0" class="px-2 py-0.5 rounded-md bg-[#FEF2F2] text-[#B91C1C] border border-[#FECACA] font-medium text-[11px]">
                      Hilang: {{ h.qty_hilang }}
                    </span>
                    <span v-if="h.qty_ditolak > 0" class="px-2 py-0.5 rounded-md bg-[#F3F4F6] text-[#565B64] border border-[#E5E7EB] font-medium text-[11px]">
                      Ditolak: {{ h.qty_ditolak }}
                    </span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Catatan Admin Terlihat Peminjam (FR-K-09) -->
            <div
              v-if="c.catatan_admin"
              class="p-3 rounded-xl bg-white border border-[#E5E7EB] text-xs text-[#0B0C0E] space-y-1"
            >
              <div class="flex items-center gap-1.5 font-semibold text-[#0B0C0E]">
                <svg class="w-4 h-4 text-[#1F4FE0]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" />
                </svg>
                <span>Catatan Petugas IT:</span>
              </div>
              <p class="whitespace-pre-line text-[#565B64] pl-5">
                {{ c.catatan_admin }}
              </p>
            </div>
          </div>

          <!-- Petunjuk Jika Masih Menunggu Verifikasi -->
          <div v-else class="text-xs text-[#C2410C] bg-[#FFF7ED] p-3 rounded-xl border border-[#FED7AA] flex items-center gap-2">
            <svg class="w-4 h-4 shrink-0 text-[#FF6B1A]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <span>
              Segera serahkan unit fisik barang ke petugas IT di ruangan untuk diperiksa dan diverifikasi.
            </span>
          </div>
        </div>
      </div>

      <!-- Jika Belum Ada Klaim -->
      <div v-else class="text-center py-6 text-[#565B64] text-xs md:text-sm">
        Belum ada riwayat pengajuan pengembalian (klaim) untuk peminjaman ini
      </div>
    </section>

    <!-- Tombol Aksi Bawah (DESAIN 10.2) -->
    <section class="bg-white rounded-2xl border border-[#E5E7EB] p-6 shadow-[0_1px_2px_rgba(11,12,14,0.04)] space-y-4">
      <h3 class="text-base font-semibold text-[#0B0C0E]">
        Tindakan Peminjaman
      </h3>

      <!-- Opsi 1: Pemesanan -->
      <div v-if="kartu.pemesanan" class="space-y-2">
        <TombolBesar
          varian="bahaya"
          ukuran="besar"
          class="w-full sm:w-auto sm:min-w-[220px]"
          :dinonaktifkan="!kartu.aksi?.batal?.boleh"
          @click="keHalamanBatal"
        >
          Batalkan Pemesanan
        </TombolBesar>

        <p v-if="!kartu.aksi?.batal?.boleh && kartu.aksi?.batal?.alasan" class="text-xs text-[#B91C1C] font-medium">
          {{ kartu.aksi.batal.alasan }}
        </p>
      </div>

      <!-- Opsi 2: Bukan Pemesanan -->
      <div v-else class="flex flex-col sm:flex-row items-stretch sm:items-start gap-4">
        <div class="space-y-1.5 flex-1">
          <TombolBesar
            varian="aksen"
            ukuran="besar"
            lebar-penuh
            :dinonaktifkan="!kartu.aksi?.klaim?.boleh"
            @click="keHalamanKlaim"
          >
            Kembalikan Barang
          </TombolBesar>
          <p v-if="!kartu.aksi?.klaim?.boleh && kartu.aksi?.klaim?.alasan" class="text-xs text-[#565B64] text-center">
            {{ kartu.aksi.klaim.alasan }}
          </p>
        </div>

        <div class="space-y-1.5 flex-1">
          <TombolBesar
            varian="sekunder"
            ukuran="besar"
            lebar-penuh
            :dinonaktifkan="!kartu.aksi?.perpanjang?.boleh"
            @click="keHalamanPerpanjang"
          >
            Perpanjang Batas Waktu
          </TombolBesar>
          <p v-if="!kartu.aksi?.perpanjang?.boleh && kartu.aksi?.perpanjang?.alasan" class="text-xs text-[#565B64] text-center">
            {{ kartu.aksi.perpanjang.alasan }}
          </p>
        </div>
      </div>
    </section>
  </div>
</template>

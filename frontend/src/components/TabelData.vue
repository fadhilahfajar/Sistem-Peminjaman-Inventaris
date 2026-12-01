<script setup>
import StatusKosong from './StatusKosong.vue'

const props = defineProps({
  // [{ kunci, label, kelas?, urut? }]
  kolom: {
    type: Array,
    required: true,
  },
  baris: {
    type: Array,
    default: () => [],
  },
  // { current_page, last_page, per_page, total } dari meta Laravel paginator.
  meta: {
    type: Object,
    default: null,
  },
  memuat: {
    type: Boolean,
    default: false,
  },
  // { kunci, arah } arah: 'naik' | 'turun'. Terkendali oleh halaman pemakai.
  urutan: {
    type: Object,
    default: null,
  },
  pesanKosong: {
    type: String,
    default: 'Belum ada data',
  },
  // Bila true, baris dapat diklik (emit klik-baris) untuk membuka detail.
  barisDiklik: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['ubah-urutan', 'ubah-halaman', 'klik-baris'])

function klikUrut(kolom) {
  if (kolom.urut) {
    emit('ubah-urutan', kolom.kunci)
  }
}

function kelasUrut(kolom) {
  if (!kolom.urut) return ''
  return props.urutan?.kunci === kolom.kunci
    ? 'text-[#1F1B16] bg-[#EFEAE1] font-medium'
    : 'hover:bg-[#EFEAE1]/70 text-[#5E554A]'
}

function simbolUrut(kolom) {
  if (!kolom.urut || props.urutan?.kunci !== kolom.kunci) return ''
  return props.urutan.arah === 'naik' ? ' ↑' : ' ↓'
}

function teksAriaSort(kolom) {
  if (!kolom.urut || props.urutan?.kunci !== kolom.kunci) return undefined
  return props.urutan.arah === 'naik' ? 'ascending' : 'descending'
}

function goto(halaman) {
  if (!props.meta) return
  const target = Number(halaman)
  if (target >= 1 && target <= Number(props.meta.last_page) && target !== Number(props.meta.current_page)) {
    emit('ubah-halaman', target)
  }
}

function rentangTampil() {
  const m = props.meta
  if (!m || !m.total) return ''
  const dari = m.from ?? (m.current_page - 1) * m.per_page + 1
  const ke = m.to ?? Math.min(m.current_page * m.per_page, m.total)
  return `Menampilkan ${dari}–${ke} dari ${m.total} data`
}

// Baris selalu punya key stabil: prefer id, fallback indeks.
function kunciBaris(baris, i) {
  return baris?.id ?? i
}
</script>

<template>
  <div class="w-full">
    <!-- Keadaan memuat: skeleton -->
    <div v-if="memuat" class="space-y-2 py-2" role="status" aria-live="polite">
      <div
        v-for="i in 5"
        :key="i"
        class="h-10 bg-[#EFEAE1] border border-[#E6E0D5] rounded-xl animate-pulse w-full"
      />
      <span class="sr-only">Memuat data...</span>
    </div>

    <!-- Keadaan kosong -->
    <StatusKosong v-else-if="baris.length === 0" :judul="pesanKosong" />

    <template v-else>
      <!-- Mode kartu di layar sempit (UI-05, T-40) -->
      <div class="md:hidden space-y-3">
        <div
          v-for="(barisItem, i) in baris"
          :key="kunciBaris(barisItem, i)"
          class="bg-[#FDFBF7] rounded-2xl border border-[#E6E0D5] shadow-[0_1px_2px_rgba(31,27,22,0.04)] p-4 transition-[border-color,background-color] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)]"
          :class="barisDiklik ? 'cursor-pointer hover:border-[#D6CEC1] active:bg-[#F3EFE7]' : ''"
          @click="$emit('klik-baris', barisItem)"
        >
          <dl class="divide-y divide-[#E6E0D5] text-xs">
            <div
              v-for="k in kolom"
              :key="k.kunci"
              class="flex items-center justify-between py-2 gap-3"
            >
              <dt class="text-xs font-medium text-[#5E554A]">{{ k.label }}</dt>
              <dd class="text-[#1F1B16] font-normal text-right">
                <slot
                  :name="`cell-${k.kunci}`"
                  :nilai="barisItem[k.kunci]"
                  :baris="barisItem"
                >{{ barisItem[k.kunci] ?? '-' }}</slot>
              </dd>
            </div>
          </dl>
        </div>
      </div>

      <!-- Tabel di layar lebar -->
      <div class="hidden md:block bg-[#FDFBF7] rounded-2xl border border-[#E6E0D5] shadow-[0_1px_2px_rgba(31,27,22,0.04)] overflow-x-auto">
        <table class="w-full text-xs text-left">
          <thead>
            <tr class="border-b border-[#E6E0D5] bg-[#F3EFE7]">
              <th
                v-for="k in kolom"
                :key="k.kunci"
                scope="col"
                :aria-sort="teksAriaSort(k)"
                :class="[
                  'px-4 py-3 text-xs font-medium text-[#5E554A] whitespace-nowrap',
                  k.urut ? 'cursor-pointer select-none transition-colors duration-150' : '',
                  kelasUrut(k),
                  k.kelasTh || '',
                ]"
                @click="klikUrut(k)"
              >
                {{ k.label }}{{ simbolUrut(k) }}
              </th>
            </tr>
          </thead>
          <tbody class="divide-y divide-[#E6E0D5] font-sans">
            <tr
              v-for="(barisItem, i) in baris"
              :key="kunciBaris(barisItem, i)"
              :tabindex="barisDiklik ? 0 : undefined"
              class="transition-colors duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] focus-visible:outline-2 focus-visible:outline-inset focus-visible:outline-[#A35A18]"
              :class="barisDiklik ? 'hover:bg-[#F7F4EE] cursor-pointer' : 'hover:bg-[#F7F4EE]/60'"
              @click="$emit('klik-baris', barisItem)"
              @keydown.enter="barisDiklik ? $emit('klik-baris', barisItem) : null"
            >
              <td
                v-for="k in kolom"
                :key="k.kunci"
                :class="['px-4 py-3.5 align-middle text-[#1F1B16] font-normal', k.kelas || '']"
              >
                <slot
                  :name="`cell-${k.kunci}`"
                  :nilai="barisItem[k.kunci]"
                  :baris="barisItem"
                >{{ barisItem[k.kunci] ?? '-' }}</slot>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <nav
        v-if="meta && Number(meta.last_page) > 1"
        class="mt-4 flex flex-wrap items-center justify-between gap-3 px-1"
        aria-label="Navigasi halaman"
      >
        <span class="text-xs font-mono text-[#5E554A] tabular-nums">{{ rentangTampil() }}</span>
        <div class="flex items-center gap-2">
          <button
            type="button"
            :disabled="Number(meta.current_page) <= 1"
            class="min-h-[32px] px-3 rounded-lg border border-[#E6E0D5] text-xs font-mono text-[#1F1B16] bg-[#FDFBF7] hover:bg-[#F3EFE7] hover:border-[#D6CEC1] active:scale-[0.98] transition-[background-color,border-color,transform] duration-150 disabled:opacity-40 disabled:cursor-not-allowed disabled:transform-none cursor-pointer"
            @click="goto(Number(meta.current_page) - 1)"
          >
            &larr; Sebelumnya
          </button>
          <span class="text-xs font-mono font-medium px-2 text-[#5E554A] tabular-nums">
            {{ meta.current_page }} / {{ meta.last_page }}
          </span>
          <button
            type="button"
            :disabled="Number(meta.current_page) >= Number(meta.last_page)"
            class="min-h-[32px] px-3 rounded-lg border border-[#E6E0D5] text-xs font-mono text-[#1F1B16] bg-[#FDFBF7] hover:bg-[#F3EFE7] hover:border-[#D6CEC1] active:scale-[0.98] transition-[background-color,border-color,transform] duration-150 disabled:opacity-40 disabled:cursor-not-allowed disabled:transform-none cursor-pointer"
            @click="goto(Number(meta.current_page) + 1)"
          >
            Berikutnya &rarr;
          </button>
        </div>
      </nav>
    </template>
  </div>
</template>

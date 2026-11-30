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
    ? 'text-zinc-900 bg-zinc-200/70 font-semibold'
    : 'hover:bg-zinc-100/80 text-zinc-600'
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
    <div v-if="memuat" class="space-y-1.5 py-2" role="status" aria-live="polite">
      <div
        v-for="i in 5"
        :key="i"
        class="h-10 bg-zinc-100 border border-zinc-200/50 rounded-lg animate-pulse w-full"
      />
      <span class="sr-only">Memuat data...</span>
    </div>

    <!-- Keadaan kosong -->
    <StatusKosong v-else-if="baris.length === 0" :judul="pesanKosong" />

    <template v-else>
      <!-- Mode kartu di layar sempit (UI-05, T-40) -->
      <div class="md:hidden space-y-2.5">
        <div
          v-for="(barisItem, i) in baris"
          :key="kunciBaris(barisItem, i)"
          class="bg-white rounded-xl border border-zinc-200/90 shadow-2xs p-3.5 transition-all"
          :class="barisDiklik ? 'cursor-pointer hover:border-zinc-400 hover:shadow-xs active:bg-zinc-50' : ''"
          @click="$emit('klik-baris', barisItem)"
        >
          <dl class="divide-y divide-zinc-100 text-xs">
            <div
              v-for="k in kolom"
              :key="k.kunci"
              class="flex items-center justify-between py-1.5 gap-2"
            >
              <dt class="text-[11px] font-mono text-zinc-500 uppercase tracking-wider">{{ k.label }}</dt>
              <dd class="text-zinc-900 font-medium text-right">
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
      <div class="hidden md:block bg-white rounded-xl border border-zinc-200/90 shadow-2xs overflow-x-auto">
        <table class="w-full text-xs text-left">
          <thead>
            <tr class="border-b border-zinc-200/80 bg-zinc-50/70">
              <th
                v-for="k in kolom"
                :key="k.kunci"
                scope="col"
                :aria-sort="teksAriaSort(k)"
                :class="[
                  'px-3.5 py-2.5 text-[11px] font-mono font-medium uppercase tracking-wider text-zinc-500 whitespace-nowrap',
                  k.urut ? 'cursor-pointer select-none transition-colors' : '',
                  kelasUrut(k),
                  k.kelasTh || '',
                ]"
                @click="klikUrut(k)"
              >
                {{ k.label }}{{ simbolUrut(k) }}
              </th>
            </tr>
          </thead>
          <tbody class="divide-y divide-zinc-100 font-sans">
            <tr
              v-for="(barisItem, i) in baris"
              :key="kunciBaris(barisItem, i)"
              class="transition-colors duration-100"
              :class="barisDiklik ? 'hover:bg-zinc-50/80 cursor-pointer' : 'hover:bg-zinc-50/50'"
              @click="$emit('klik-baris', barisItem)"
            >
              <td
                v-for="k in kolom"
                :key="k.kunci"
                :class="['px-3.5 py-3 align-middle text-zinc-800 font-normal', k.kelas || '']"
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
        class="mt-3.5 flex flex-wrap items-center justify-between gap-3 px-1"
        aria-label="Navigasi halaman"
      >
        <span class="text-xs font-mono text-zinc-500">{{ rentangTampil() }}</span>
        <div class="flex items-center gap-1.5">
          <button
            type="button"
            :disabled="Number(meta.current_page) <= 1"
            class="min-h-[32px] px-3 rounded-lg border border-zinc-200 text-xs font-mono text-zinc-700 bg-white hover:bg-zinc-50 hover:border-zinc-300 active:scale-[0.98] transition-all disabled:opacity-40 disabled:cursor-not-allowed disabled:transform-none shadow-2xs cursor-pointer"
            @click="goto(Number(meta.current_page) - 1)"
          >
            &larr; Sebelumnya
          </button>
          <span class="text-xs font-mono font-medium px-2 text-zinc-600">
            {{ meta.current_page }} / {{ meta.last_page }}
          </span>
          <button
            type="button"
            :disabled="Number(meta.current_page) >= Number(meta.last_page)"
            class="min-h-[32px] px-3 rounded-lg border border-zinc-200 text-xs font-mono text-zinc-700 bg-white hover:bg-zinc-50 hover:border-zinc-300 active:scale-[0.98] transition-all disabled:opacity-40 disabled:cursor-not-allowed disabled:transform-none shadow-2xs cursor-pointer"
            @click="goto(Number(meta.current_page) + 1)"
          >
            Berikutnya &rarr;
          </button>
        </div>
      </nav>
    </template>
  </div>
</template>

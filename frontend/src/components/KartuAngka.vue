<script setup>
defineProps({
  label: {
    type: String,
    required: true,
  },
  nilai: {
    type: Number,
    default: 0,
  },
  varian: {
    type: String,
    default: 'netral',
    validator: (v) => ['netral', 'biru', 'merah', 'kuning', 'hijau', 'ungu'].includes(v),
  },
  keterangan: {
    type: String,
    default: '',
  },
})
</script>

<template>
  <div
    class="bg-white rounded-2xl p-5 border border-[#E5E7EB] shadow-[0_1px_2px_rgba(11,12,14,0.04)] flex flex-col justify-between gap-4 select-none"
  >
    <div class="flex items-center justify-between gap-2">
      <span class="text-xs font-medium text-[#565B64]">{{ label }}</span>
      <span
        v-if="keterangan"
        class="text-xs font-normal"
        :class="varian === 'merah' && nilai > 0 ? 'text-[#B91C1C] font-medium' : 'text-[#636973]'"
      >
        {{ keterangan }}
      </span>
    </div>

    <div class="flex items-baseline justify-between">
      <div
        class="text-3xl font-semibold tracking-[-0.02em] font-mono tabular-nums leading-none"
        :class="varian === 'merah' && nilai > 0 ? 'text-[#B91C1C]' : 'text-[#0B0C0E]'"
      >
        {{ nilai }}
      </div>
      <div v-if="$slots.ikon" class="text-[#636973]">
        <slot name="ikon" />
      </div>
    </div>
  </div>
</template>

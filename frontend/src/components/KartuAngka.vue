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
    class="bg-[#FDFBF7] rounded-2xl p-5 border border-[#E6E0D5] shadow-[0_1px_2px_rgba(31,27,22,0.04)] flex flex-col justify-between gap-4 select-none"
  >
    <div class="flex items-center justify-between gap-2">
      <span class="text-xs font-medium text-[#5E554A]">{{ label }}</span>
      <span
        v-if="keterangan"
        class="text-xs font-normal"
        :class="varian === 'merah' && nilai > 0 ? 'text-[#B9382C] font-medium' : 'text-[#7B7266]'"
      >
        {{ keterangan }}
      </span>
    </div>

    <div class="flex items-baseline justify-between">
      <div
        class="text-3xl font-medium font-mono tabular-nums leading-none"
        :class="varian === 'merah' && nilai > 0 ? 'text-[#B9382C]' : 'text-[#1F1B16]'"
      >
        {{ nilai }}
      </div>
      <div v-if="$slots.ikon" class="text-[#7B7266]">
        <slot name="ikon" />
      </div>
    </div>
  </div>
</template>

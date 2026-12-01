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
    class="bg-white rounded-xl p-4 sm:p-5 border border-[#E2E4DD] shadow-2xs flex flex-col justify-between select-none"
  >
    <div class="flex items-center justify-between gap-2">
      <span class="text-xs font-medium text-[#5C6159]">{{ label }}</span>
      <span
        v-if="keterangan"
        class="text-[11px] font-medium"
        :class="varian === 'merah' && nilai > 0 ? 'text-rose-600' : 'text-[#8E938A]'"
      >
        {{ keterangan }}
      </span>
    </div>

    <div class="mt-3 flex items-baseline justify-between">
      <div
        class="text-2xl sm:text-3xl font-bold font-mono tabular-nums tracking-tight"
        :class="varian === 'merah' && nilai > 0 ? 'text-rose-600' : 'text-[#151815]'"
      >
        {{ nilai }}
      </div>
      <div v-if="$slots.ikon" class="text-[#8E938A]">
        <slot name="ikon" />
      </div>
    </div>
  </div>
</template>

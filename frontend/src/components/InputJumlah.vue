<script setup>
const props = defineProps({
  modelValue: {
    type: Number,
    default: 1,
  },
  min: {
    type: Number,
    default: 1,
  },
  max: {
    type: Number,
    default: 999,
  },
  dinonaktifkan: {
    type: Boolean,
    default: false,
  },
  id: {
    type: String,
    default: '',
  },
})

const emit = defineEmits(['update:modelValue'])

function ubah(nilai) {
  const target = Math.min(props.max, Math.max(props.min, Number(nilai) || props.min))
  emit('update:modelValue', target)
}

function kurangi() {
  if (props.dinonaktifkan || props.modelValue <= props.min) return
  ubah(props.modelValue - 1)
}

function tambahi() {
  if (props.dinonaktifkan || props.modelValue >= props.max) return
  ubah(props.modelValue + 1)
}

function onInput(e) {
  const parsed = parseInt(e.target.value, 10)
  if (!Number.isNaN(parsed)) {
    ubah(parsed)
  }
}
</script>

<template>
  <div class="inline-flex items-center border border-[#E5E7EB] rounded-xl overflow-hidden bg-white shadow-[0_1px_2px_rgba(11,12,14,0.03)]">
    <button
      type="button"
      :disabled="dinonaktifkan || modelValue <= min"
      class="min-w-[44px] min-h-[44px] flex items-center justify-center text-[#565B64] hover:bg-[#F3F4F6] hover:text-[#0B0C0E] disabled:opacity-35 disabled:cursor-not-allowed cursor-pointer transition-colors duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] text-base font-medium select-none focus-visible:outline-2 focus-visible:outline-[#1F4FE0]"
      aria-label="Kurangi jumlah"
      @click="kurangi"
    >
      &minus;
    </button>

    <input
      :id="id || undefined"
      type="number"
      :value="modelValue"
      :min="min"
      :max="max"
      :disabled="dinonaktifkan"
      class="w-16 min-h-[44px] text-center font-mono tabular-nums font-medium text-[#0B0C0E] bg-[#F8F8F9] focus:bg-white border-x border-[#E5E7EB] focus:outline-none focus:ring-2 focus:ring-inset focus:ring-[#1F4FE0]/30 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none text-sm transition-colors duration-150"
      @input="onInput"
      @blur="ubah($event.target.value)"
    >

    <button
      type="button"
      :disabled="dinonaktifkan || modelValue >= max"
      class="min-w-[44px] min-h-[44px] flex items-center justify-center text-[#565B64] hover:bg-[#F3F4F6] hover:text-[#0B0C0E] disabled:opacity-35 disabled:cursor-not-allowed cursor-pointer transition-colors duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] text-base font-medium select-none focus-visible:outline-2 focus-visible:outline-[#1F4FE0]"
      aria-label="Tambah jumlah"
      @click="tambahi"
    >
      +
    </button>
  </div>
</template>

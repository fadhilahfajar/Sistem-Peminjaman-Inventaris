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
  <div class="inline-flex items-center border border-[#E6E0D5] rounded-xl overflow-hidden bg-[#FDFBF7] shadow-[0_1px_2px_rgba(31,27,22,0.03)]">
    <button
      type="button"
      :disabled="dinonaktifkan || modelValue <= min"
      class="min-w-[44px] min-h-[44px] flex items-center justify-center text-[#5E554A] hover:bg-[#EFEAE1] hover:text-[#1F1B16] disabled:opacity-35 disabled:cursor-not-allowed cursor-pointer transition-colors duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] text-base font-medium select-none focus-visible:outline-2 focus-visible:outline-[#A35A18]"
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
      class="w-16 min-h-[44px] text-center font-mono tabular-nums font-medium text-[#1F1B16] bg-[#F7F4EE]/60 focus:bg-[#FDFBF7] border-x border-[#E6E0D5] focus:outline-none focus:ring-2 focus:ring-inset focus:ring-[#A35A18]/30 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none text-sm transition-colors duration-150"
      @input="onInput"
      @blur="ubah($event.target.value)"
    >

    <button
      type="button"
      :disabled="dinonaktifkan || modelValue >= max"
      class="min-w-[44px] min-h-[44px] flex items-center justify-center text-[#5E554A] hover:bg-[#EFEAE1] hover:text-[#1F1B16] disabled:opacity-35 disabled:cursor-not-allowed cursor-pointer transition-colors duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] text-base font-medium select-none focus-visible:outline-2 focus-visible:outline-[#A35A18]"
      aria-label="Tambah jumlah"
      @click="tambahi"
    >
      +
    </button>
  </div>
</template>

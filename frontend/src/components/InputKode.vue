<script setup>
import { onMounted, ref } from 'vue'

const props = defineProps({
  modelValue: {
    type: String,
    default: '',
  },
  placeholder: {
    type: String,
    default: 'PJM-XXXXXX',
  },
  maksPanjang: {
    type: Number,
    default: 12,
  },
  dinonaktifkan: {
    type: Boolean,
    default: false,
  },
  id: {
    type: String,
    default: '',
  },
  fokusOtomatis: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['update:modelValue'])
const inputRef = ref(null)

onMounted(() => {
  if (props.fokusOtomatis && inputRef.value) {
    inputRef.value.focus()
  }
})

function onInput(e) {
  const kapital = (e.target.value || '').toUpperCase()
  emit('update:modelValue', kapital)
}
</script>

<template>
  <input
    :id="id || undefined"
    ref="inputRef"
    type="text"
    :value="modelValue"
    :maxlength="maksPanjang"
    :placeholder="placeholder"
    :disabled="dinonaktifkan"
    class="w-full min-h-[52px] px-4 text-center font-mono text-lg md:text-xl font-semibold tracking-widest text-[#0B0C0E] bg-[#F8F8F9] border border-[#E5E7EB] rounded-xl uppercase transition-[background-color,border-color,box-shadow] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] focus:bg-white focus:border-[#1F4FE0] focus:outline-none focus:ring-2 focus:ring-[#1F4FE0]/15 disabled:bg-[#F3F4F6] disabled:opacity-50 disabled:cursor-not-allowed placeholder:text-[#636973] placeholder:font-normal"
    autocomplete="off"
    autocapitalize="characters"
    spellcheck="false"
    @input="onInput"
  >
</template>

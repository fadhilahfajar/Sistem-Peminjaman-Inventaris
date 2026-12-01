<script setup>
import { onMounted, onUnmounted, ref, watch } from 'vue'
import TombolBesar from './TombolBesar.vue'

const props = defineProps({
  terbuka: {
    type: Boolean,
    default: false,
  },
  judul: {
    type: String,
    required: true,
  },
  pesan: {
    type: String,
    default: '',
  },
  teksBatal: {
    type: String,
    default: 'Batal',
  },
  teksKonfirmasi: {
    type: String,
    default: 'Ya, Lanjutkan',
  },
  varianKonfirmasi: {
    type: String,
    default: 'primer',
    validator: (v) => ['primer', 'bahaya', 'sukses'].includes(v),
  },
  memuat: {
    type: Boolean,
    default: false,
  },
  tanpaKonfirmasi: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['update:terbuka', 'konfirmasi', 'batal'])

let counter = 0
const modalId = ref(`modal-${Date.now()}-${++counter}`)

function tutup() {
  if (props.memuat) return
  emit('update:terbuka', false)
  emit('batal')
}

function konfirmasi() {
  emit('konfirmasi')
}

function handleKeydown(e) {
  if (e.key === 'Escape' && props.terbuka) {
    tutup()
  }
}

watch(
  () => props.terbuka,
  (val) => {
    if (val) {
      document.body.classList.add('overflow-hidden')
    } else {
      document.body.classList.remove('overflow-hidden')
    }
  },
)

onMounted(() => {
  window.addEventListener('keydown', handleKeydown)
})

onUnmounted(() => {
  window.removeEventListener('keydown', handleKeydown)
  document.body.classList.remove('overflow-hidden')
})
</script>

<template>
  <Teleport to="body">
    <Transition name="modal">
      <div
        v-if="terbuka"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#191613]/60 backdrop-blur-xs"
        role="dialog"
        aria-modal="true"
        :aria-labelledby="`${modalId}-title`"
        @click.self="tutup"
      >
        <div
          class="w-full max-w-md max-h-[calc(100dvh-2rem)] overflow-y-auto bg-[#FDFBF7] rounded-2xl shadow-[0_16px_48px_rgba(25,22,19,0.2)] border border-[#E6E0D5] p-6 flex flex-col gap-4 transform transition-transform duration-150 ease-[cubic-bezier(0.22,1,0.36,1)]"
        >
          <div class="space-y-1.5">
            <h2
              :id="`${modalId}-title`"
              class="text-base md:text-lg font-medium text-[#1F1B16]"
            >
              {{ judul }}
            </h2>

            <p v-if="pesan" class="text-sm text-[#5E554A] leading-relaxed">
              {{ pesan }}
            </p>
          </div>

          <slot />

          <div class="flex flex-col-reverse sm:flex-row items-center justify-end gap-2 pt-4 border-t border-[#E6E0D5]">
            <TombolBesar
              varian="sekunder"
              ukuran="sedang"
              lebar-penuh
              class="sm:w-auto"
              :dinonaktifkan="memuat"
              @click="tutup"
            >
              {{ teksBatal }}
            </TombolBesar>

            <TombolBesar
              v-if="!tanpaKonfirmasi"
              :varian="varianKonfirmasi"
              ukuran="sedang"
              lebar-penuh
              class="sm:w-auto"
              :memuat="memuat"
              @click="konfirmasi"
            >
              {{ teksKonfirmasi }}
            </TombolBesar>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

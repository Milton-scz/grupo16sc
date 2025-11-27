<template>
  <div class="flex flex-col min-h-screen">
    <!-- Header -->
    <Header :isAuthenticated="isAuthenticated" @logout="handleLogout" />

    <!-- Contenido principal -->
    <div class="remate-page max-w-4xl mx-auto p-6 flex-grow">
      <h1 class="text-3xl font-bold mb-6">Historial de Pagos</h1>

      <div v-if="pagos.length > 0">
        <div class="overflow-auto">
          <table class="min-w-full border border-gray-300 text-sm text-center">
            <thead class="bg-gray-100">
              <tr>
                <th class="border px-3 py-2">#</th>
                <th class="border px-3 py-2">Venta</th>
                <th class="border px-3 py-2">Comprador</th>
                <th class="border px-3 py-2">Monto (Bs)</th>
                <th class="border px-3 py-2">Método</th>
                <th class="border px-3 py-2">Estado</th>
                <th class="border px-3 py-2">Fecha Pago</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="pago in pagosFiltrados"
                :key="pago.id"
                class="hover:bg-gray-50"
              >
                <td class="border px-3 py-2">{{ pago.id }}</td>
                <td class="border px-3 py-2">#{{ pago.venta?.id ?? 'SN' }}</td>
                <td class="border px-3 py-2">{{ pago.venta?.comprador?.name ?? 'Sin comprador' }}</td>
                <td class="border px-3 py-2 font-semibold">{{ parseFloat(pago.monto).toFixed(2) }}</td>

                <td class="border px-3 py-2">
                  <span v-if="pago.metodopago == 1">Efectivo</span>
                  <span v-else-if="pago.metodopago == 2">Tarjeta</span>
                  <span v-else-if="pago.metodopago == 3">Tigo Money</span>
                  <span v-else-if="pago.metodopago == 4">QR</span>
                  <span v-else>Otro</span>
                </td>

                <td class="border px-3 py-2"
                    :class="pago.estado == 'pagado' || pago.estado == 2 ? 'text-green-600' : 'text-red-600'">
                  {{ pago.estado == 'pagado' || pago.estado == 2 ? 'Pagado' : 'Pendiente' }}
                </td>

                <td class="border px-3 py-2">{{ pago.fechapago ?? '—' }}</td>
              </tr>
            </tbody>
          </table>

          <div v-if="!pagosFiltrados.length" class="text-center py-6 text-gray-500">
            No hay pagos que coincidan con la búsqueda.
          </div>
        </div>
      </div>

      <p v-else class="text-gray-500 italic">No hay pagos disponibles.</p>
    </div>

    <!-- Footer -->
    <Footer :visits="visits" />
  </div>
</template>


<script setup>
import { ref, computed, onMounted } from 'vue'
import { usePage } from '@inertiajs/vue3'
import Header from './Header.vue'
import Footer from './Footer.vue'

const { props } = usePage()

const pagos = ref(props.pagos)
const visits = ref(props.pageView ?? 0)
const isAuthenticated = computed(() => !!props.auth?.user)

/// 🔥 AGREGADO: pagosFiltrados para que funcione el v-for
const pagosFiltrados = computed(() => pagos.value)


// ─────────────────────────────
// SISTEMA DE TEMAS
// ─────────────────────────────

const themeClass = ref('')
const fontClass = ref('')

const applyTheme = (selected) => {
  switch (selected) {
    case 'niño':
      themeClass.value = 'bg-blue-200 dark:bg-blue-900 text-gray-800 dark:text-white'
      fontClass.value = 'font-niño'
      break
    case 'adolescente':
      themeClass.value = 'bg-purple-300 dark:bg-purple-800 text-white'
      fontClass.value = 'font-adolescente'
      break
    case 'adulto':
      themeClass.value = 'bg-gray-200 dark:bg-gray-800 text-gray-900 dark:text-white'
      fontClass.value = 'font-adulto'
      break
    default:
      themeClass.value = ''
      fontClass.value = ''
  }
}

onMounted(() => {
  const savedTheme = localStorage.getItem('theme') || 'adulto'
  applyTheme(savedTheme)
})

// Apariencia automática
const HSThemeAppearance = {
  init() {
    const defaultTheme = 'default'
    let theme = localStorage.getItem('hs_theme') || defaultTheme
    this.setAppearance(theme)
  },
  setAppearance(theme) {
    if (theme === 'auto') {
      theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'default'
    }
    document.querySelector('html').classList.remove('dark', 'default')
    document.querySelector('html').classList.add(theme)
    localStorage.setItem('hs_theme', theme)
  },
  setThemeBasedOnTime() {
    const currentHour = new Date().getHours()
    const theme = currentHour >= 19 || currentHour < 6 ? 'dark' : 'default'
    this.setAppearance(theme)
  }
}

HSThemeAppearance.init()
setInterval(() => HSThemeAppearance.setThemeBasedOnTime(), 3000)
HSThemeAppearance.setThemeBasedOnTime()
</script>

<style scoped>
.font-niño {
  font-family: 'Comic Sans MS', cursive;
}
.font-adolescente {
  font-family: 'Dancing Script', cursive;
}
.font-adulto {
  font-family: 'Roboto', sans-serif;
}
</style>

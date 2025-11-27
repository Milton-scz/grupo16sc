<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import Header from './Header.vue';
import { ref, watch, computed, onMounted } from 'vue';
import Footer from './Footer.vue';
// Props desde Laravel
const props = defineProps({
    viaje: Object,
    pasajes: Object,
    auth: Object,
});

const isAuthenticated = computed(() => !!props.auth?.user);

// Formulario de venta
const form = useForm({
    comprador_id: props.auth.user.id,
    viaje_id: props.viaje.id,
    pasaje_ids: [],
    tipo_pago: 'contado',
    montototal: 0,
});

// Pasajes del viaje seleccionado
const pasajesFiltrados = ref([]);

// Inicializar pasajes al montar
onMounted(() => {
    pasajesFiltrados.value = props.pasajes[form.viaje_id] ?? [];
});

// Calcular monto total al seleccionar pasajes
watch(() => form.pasaje_ids, (nuevos) => {
    if (!nuevos || nuevos.length === 0) {
        form.montototal = 0;
        return;
    }
    const seleccionados = pasajesFiltrados.value.filter(p => nuevos.includes(p.id));
    form.montototal = seleccionados.reduce((acc, p) => acc + parseFloat(p.precio || 0), 0);
});

// Enviar formulario
const submit = () => {
    form.post(route('landing.ventas.store'), {
        onSuccess: () => {
            form.reset();
            pasajesFiltrados.value = [];
        },
    });
};
const updateVisits = async () => {
  try {
    const response = await axios.post('/page-visit', {
      page_url: window.location.pathname
    });
    visits.value = response.data.visits;
  } catch (error) {
    console.error('Error al actualizar visitas:', error);
  }
};

const handleSearch = async (searchTerm) => {
  try {
    const response = await axios.get(route('landing.viajes.search'), {
      params: { search: searchTerm },
    });
    viajes.value = response.data.viajes || [];
  } catch (error) {
    console.error('Error buscando viajes:', error);
  }
};

const themeClass = ref('');
const fontClass = ref('');

const applyTheme = (selected) => {
  switch (selected) {
    case 'niño':
      themeClass.value = 'bg-blue-200 dark:bg-blue-900 text-gray-800 dark:text-white';
      fontClass.value = 'font-niño';
      break;
    case 'adolescente':
      themeClass.value = 'bg-purple-300 dark:bg-purple-800 text-white';
      fontClass.value = 'font-adolescente';
      break;
    case 'adulto':
      themeClass.value = 'bg-gray-200 dark:bg-gray-800 text-gray-900 dark:text-white';
      fontClass.value = 'font-adulto';
      break;
    default:
      themeClass.value = '';
      fontClass.value = '';
  }
};

onMounted(() => {
  updateVisits();
  const savedTheme = localStorage.getItem('theme') || 'adulto';
  applyTheme(savedTheme);
});

// Lógica para manejar tema automático por hora
const HSThemeAppearance = {
  init() {
    const defaultTheme = 'default';
    let theme = localStorage.getItem('hs_theme') || defaultTheme;
    this.setAppearance(theme);
  },
  setAppearance(theme) {
    if (theme === 'auto') {
      theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'default';
    }
    document.querySelector('html').classList.remove('dark', 'default');
    document.querySelector('html').classList.add(theme);
    localStorage.setItem('hs_theme', theme);
  },
  setThemeBasedOnTime() {
    const currentHour = new Date().getHours();
    const theme = currentHour >= 19 || currentHour < 6 ? 'dark' : 'default';
    this.setAppearance(theme);
  }
};

HSThemeAppearance.init();
setInterval(() => HSThemeAppearance.setThemeBasedOnTime(), 3000);
HSThemeAppearance.setThemeBasedOnTime();
</script>

<template>
    <Header :isAuthenticated="isAuthenticated" />

    <div class="max-w-4xl mx-auto py-6">
        <div class="bg-white dark:bg-gray-800 shadow-sm rounded-lg p-6 space-y-6">
            <form @submit.prevent="submit" class="space-y-6">

                <!-- Cliente logueado -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Cliente</label>
                    <input
                        type="text"
                        :value="props.auth.user.name + ' (' + props.auth.user.email + ')'"
                        readonly
                        class="mt-1 block w-full border-gray-300 rounded-md bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-gray-100"
                    />
                </div>

                <!-- Viaje seleccionado -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Viaje</label>
                    <input
                        type="text"
                        :value="props.viaje.ruta.origen.nombre + ' → ' + props.viaje.ruta.destino.nombre +
                                 ' (' + props.viaje.fecha_salida + ' / ' + props.viaje.hora_salida + ')' +
                                 ' - ' + (props.viaje.vehiculo?.placa ?? 'Sin vehículo')"
                        readonly
                        class="mt-1 block w-full border-gray-300 rounded-md bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-gray-100"
                    />
                </div>

                <!-- Pasajes disponibles -->
                <div v-if="pasajesFiltrados.length">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Pasajes disponibles</label>
                    <select
                        v-model="form.pasaje_ids"
                        multiple
                        class="mt-1 block w-full border-gray-300 rounded-md h-48 bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-gray-100"
                    >
                        <option
                            v-for="p in pasajesFiltrados"
                            :key="p.id"
                            :value="p.id"
                        >
                            Asiento Nro {{ p.asiento?.numero ?? '—' }} —
                            Tipo: {{ p.asiento?.tipo ?? 'No definido' }} —
                            Precio: {{ p.precio }} Bs
                        </option>
                    </select>
                    <p class="text-sm text-gray-500 dark:text-gray-300 mt-1">
                        Mantén presionado <b>Ctrl</b> (Windows) o <b>Cmd</b> (Mac) para seleccionar varios.
                    </p>
                </div>

                <!-- Tipo de pago -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Tipo de Pago</label>
                    <select
                        v-model="form.tipo_pago"
                        class="mt-1 block w-full border-gray-300 rounded-md bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-gray-100"
                    >
                        <option value="contado">Contado</option>
                        <option value="credito">Crédito</option>
                    </select>
                </div>

                <!-- Monto total -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Monto Total</label>
                    <input
                        type="number"
                        v-model="form.montototal"
                        readonly
                        class="mt-1 block w-full border-gray-300 rounded-md bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-gray-100"
                    />
                </div>

                <!-- Botón Guardar -->
                <div class="flex justify-end">
                    <button
                        type="submit"
                        class="bg-blue-600 hover:bg-blue-700 text-white font-medium px-6 py-2 rounded"
                        :disabled="form.processing"
                    >
                        Comprar Pasajes
                    </button>
                </div>

            </form>
        </div>

    </div>
 <Footer :visits="visits" />
</template>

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

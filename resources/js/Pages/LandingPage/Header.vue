<template>
  <header :class="['py-4 px-8 shadow-md flex items-center', themeClass, fontClass, fontSizeClass]">

    <!-- Logo -->
    <div class="logo flex items-center space-x-2">
      <ApplicationLogo class="block h-9 w-auto fill-current text-gray-800" />
      <span class="text-lg font-bold tracking-wide">6 DE AGOSTO</span>
    </div>

    <!-- Navegación -->
    <ul class="flex items-center ml-8 space-x-4">
      <li v-if="isAuthenticated">
        <a :href="route('landing.miscompras')" class="text-lg font-semibold hover:text-orange-500 transition">Mis Compras</a>
      </li>
      <li v-if="isAuthenticated">
        <a :href="route('landing.historial.de.pagos')" class="text-lg font-semibold hover:text-orange-500 transition">Historial de pagos</a>
      </li>
    </ul>

    <!-- Buscador (solo por nombre de destino) -->
<form @submit.prevent="submitForm" class="relative w-full max-w-xl">
  <input
    type="search"
    v-model="form.search"
    placeholder="Buscar..."
    class="w-full px-4 py-2 rounded-full text-black focus:outline-none"
  />
  <button type="submit" class="absolute right-4 top-2.5">
    🔍
  </button>
</form>




    <!-- Menú usuario -->
    <nav class="ml-auto">
      <ul class="flex space-x-6 items-center">
        <li v-if="isAuthenticated">
          <a :href="route('landing')" class="text-lg font-semibold hover:text-orange-500 transition">Home</a>
        </li>
        <li v-if="isAuthenticated">
          <ResponsiveNavLink
            :href="route('logout')"
            method="post"
            as="button"
            @click.prevent="logout"
            class="text-sm font-semibold bg-red-600 text-white px-2 py-2 rounded-full hover:bg-red-700 transition"
          >
            Cerrar sesión
          </ResponsiveNavLink>
        </li>
        <li v-else>
          <a :href="route('login')" class="text-lg font-semibold hover:text-orange-500 transition">Iniciar sesión</a>
        </li>
        <li v-if="!isAuthenticated">
          <a :href="route('landing.user.register')"
             class="text-lg font-semibold bg-orange-500 text-white py-2 px-4 rounded-full hover:bg-orange-600 transition">
            Registrarse
          </a>
        </li>
      </ul>
    </nav>

    <!-- Select Tema -->
    <select
      v-model="selectedTheme"
      @change="applyTheme"
      class="block p-2 text-sm bg-white dark:bg-gray-800 dark:text-white rounded-lg border ml-4"
    >
      <option value="" disabled>Seleccionar tema</option>
      <option value="niño">Tema niño</option>
      <option value="adolescente">Tema adolescente</option>
      <option value="adulto">Tema adulto</option>
    </select>

    <!-- Select Tamaño Fuente -->
    <select
      v-model="selectedFontSize"
      @change="applyFontSize"
      class="block p-2 text-sm bg-white dark:bg-gray-800 dark:text-white rounded-lg border ml-4"
    >
      <option value="" disabled>Tamaño de texto</option>
      <option value="small">Pequeño</option>
      <option value="medium">Mediano</option>
      <option value="large">Grande</option>
    </select>

  </header>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink.vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { useForm } from '@inertiajs/vue3';

defineProps({ isAuthenticated: Boolean });
const emit = defineEmits(['search', 'themeChanged', 'fontSizeChanged']);

// Form solo para buscar destino
const form = useForm({ search: '' });

// Emitir búsqueda solo si hay valor
const submitForm = () => {
  const searchTerm = form.search.trim();
  if (!searchTerm) return;
  emit('search', searchTerm); // <-- aquí envías solo el string
};




const logout = () => {
  if (confirm('¿Estás seguro de que quieres cerrar sesión?')) {
    window.location.href = route('landing');
  }
};

// Tema y fuente
const selectedTheme = ref('');
const selectedFontSize = ref('');
const themeClass = ref('');
const fontClass = ref('');
const fontSizeClass = ref('');

const applyTheme = () => {
  switch (selectedTheme.value) {
    case 'niño':
      themeClass.value = 'bg-blue-200 dark:bg-blue-900 text-gray-800 dark:text-white';
      fontClass.value = 'font-niño';
      break;
    case 'adolescente':
      themeClass.value = 'bg-purple-300 dark:bg-purple-800 text-gray-900';
      fontClass.value = 'font-adolescente';
      break;
    case 'adulto':
      themeClass.value = 'bg-gray-800 dark:bg-gray-800 text-gray-200 dark:text-white';
      fontClass.value = 'font-adulto';
      break;
    default:
      themeClass.value = '';
      fontClass.value = '';
  }
  localStorage.setItem('theme', selectedTheme.value);
  emit('themeChanged', selectedTheme.value);
};

const applyFontSize = () => {
  switch (selectedFontSize.value) {
    case 'small': fontSizeClass.value = 'text-sm'; break;
    case 'medium': fontSizeClass.value = 'text-base'; break;
    case 'large': fontSizeClass.value = 'text-xl'; break;
    default: fontSizeClass.value = '';
  }
  localStorage.setItem('fontSize', selectedFontSize.value);
  emit('fontSizeChanged', selectedFontSize.value);
};

// Cargar valores guardados al montar
onMounted(() => {
  const savedTheme = localStorage.getItem('theme') || 'adulto';
  selectedTheme.value = savedTheme;
  applyTheme();

  const savedFontSize = localStorage.getItem('fontSize') || 'medium';
  selectedFontSize.value = savedFontSize;
  applyFontSize();
});
</script>

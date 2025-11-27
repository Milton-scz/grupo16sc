<template>
  <div :class="[themeClass, fontClass, fontSizeClass]">
    <!-- Header con tema y tamaño de fuente -->
    <Header
      :isAuthenticated="isAuthenticated"
      @logout="handleLogout"
    @search="handleSearchPrincipal"
      @themeChanged="applyTheme"
      @fontSizeChanged="applyFontSize"
      :themeClass="themeClass"
      :fontClass="fontClass"
      :fontSizeClass="fontSizeClass"
    />

    <!-- Hero también recibe fontSizeClass -->
    <Hero
      :destinos="destinos"
      @buscarViajes="handleSearch"
      :fontSizeClass="fontSizeClass"
    />

    <!-- Lista de viajes -->
    <ViajesList
      :viajes="viajesFiltrados"
      :isAuthenticated="isAuthenticated"
      :themeClass="themeClass"
      :fontClass="fontClass"
      :fontSizeClass="fontSizeClass"
      @comprar="comprar"
    />

    <Servicios :themeClass="themeClass" :fontClass="fontClass" :fontSizeClass="fontSizeClass"/>
    <About :themeClass="themeClass" :fontClass="fontClass" :fontSizeClass="fontSizeClass"/>
    <Footer :visits="visitas" :themeClass="themeClass" :fontClass="fontClass" :fontSizeClass="fontSizeClass"/>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import axios from 'axios';
import { usePage, router } from '@inertiajs/vue3';

import Header from '@/Pages/LandingPage/Header.vue';
import Hero from '@/Pages/LandingPage/Hero.vue';
import ViajesList from '@/Pages/LandingPage/ViajesList.vue';
import Servicios from '@/Pages/LandingPage/Servicios.vue';
import About from '@/Pages/LandingPage/About.vue';
import Footer from '@/Pages/LandingPage/Footer.vue';


const { props } = usePage();

const visitas = ref(0);
const viajes = ref(props.viajes?.filter(v => v != null) || []);
const destinos = ref(props.destinos || []);
const isAuthenticated = computed(() => !!props.auth?.user);

const fontSizeClass = ref('');
const themeClass = ref('');
const fontClass = ref('');

// Viajes filtrados inicializados con todos los viajes
const viajesFiltrados = ref([...viajes.value]);

// Función para buscar viajes con filtros
const handleSearch = async (filtros) => {
  try {
    const response = await axios.get(route('landing.viajes.search'), {
      params: filtros,
    });
    viajesFiltrados.value = response.data.viajes || [];
  } catch (error) {
    console.error('Error buscando viajes:', error);
  }
};

const handleSearchPrincipal = async (searchTerm) => {
  try {
    const response = await axios.get(route('landing.viajes.searchPrincipal'), {
      params: { search: searchTerm },
    });
      viajesFiltrados.value = response.data.viajesPrincipal.data || [];
    console.log('Viajes filtrados por búsqueda principal:', response.data.viajesPrincipal.data);
  } catch (error) {
    console.error('Error buscando viajes:', error);
  }
};






// Comprar un viaje
const comprar = (viajeId) => {
  router.get(route('landing.viajes.show', viajeId));
};

// Cambiar tamaño de fuente
const applyFontSize = (selectedSize) => {
  switch (selectedSize) {
    case 'small':
      fontSizeClass.value = 'small-text';
      break;
    case 'medium':
      fontSizeClass.value = 'medium-text';
      break;
    case 'large':
      fontSizeClass.value = 'large-text';
      break;
    default:
      fontSizeClass.value = 'medium-text';
  }
  localStorage.setItem('fontSize', selectedSize);
};

// Cambiar tema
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
  localStorage.setItem('theme', selected);
};

// Actualizar visitas
const updateVisits = async () => {
  try {
    const response = await axios.post('/page-visit', { page_url: window.location.pathname });
    visitas.value = response.data.visits;
  } catch (error) {
    console.error('Error al actualizar visitas:', error);
  }
};

// On mounted
onMounted(() => {
  const savedTheme = localStorage.getItem('theme') || 'adulto';
  applyTheme(savedTheme);

  const savedFontSize = localStorage.getItem('fontSize') || 'medium';
  applyFontSize(savedFontSize);

  updateVisits();
});
</script>

<style scoped>
/* Tamaños de fuente globales */
:root {
  --font-size-scale: 1;
}
.small-text { --font-size-scale: 0.85; }
.medium-text { --font-size-scale: 1; }
.large-text { --font-size-scale: 1.2; }

div, section, header, footer, p, h1, h2, h3, h4, h5, h6, a, button {
  font-size: calc(1rem * var(--font-size-scale));
}

/* Fuentes personalizadas */
.font-niño { font-family: 'Comic Sans MS', cursive; }
.font-adolescente { font-family: 'Dancing Script', cursive; }
.font-adulto { font-family: 'Roboto', sans-serif; }
</style>

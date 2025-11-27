<script setup>
import { useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { ref, watchEffect } from 'vue';

const props = defineProps({
  viajes: Array,   // lista de viajes con vehículo y asientos
  pasaje: Object,  // pasaje a editar
});

const form = useForm({
  venta_id: props.pasaje.venta_id,
  viaje_id: props.pasaje.viaje_id,
  asiento_id: props.pasaje.asiento_id,
  precio: props.pasaje.precio,
  estado: props.pasaje.estado,
});

const vehiculoAsientos = ref([]);

// Inicializar los asientos del viaje seleccionado
watchEffect(() => {
  if (props.viajes && form.viaje_id) {
    const viaje = props.viajes.find(v => v.id == form.viaje_id);
    vehiculoAsientos.value = viaje && viaje.vehiculo ? viaje.vehiculo.asientos : [];
  } else {
    vehiculoAsientos.value = [];
  }
});

const submitForm = () => {
  form.post(route('admin.pasajes.update', props.pasaje.id), {
    onSuccess: () => console.log('Pasaje actualizado exitosamente'),
    onError: () => console.log('Error al actualizar pasaje'),
  });
};
</script>

<template>
  <Head title="Editar Pasaje" />
  <AuthenticatedLayout>
    <template #header>
      <h2 class="text-xl font-semibold leading-tight text-gray-800">Editar Pasaje</h2>
    </template>

    <div class="py-12">
      <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white p-6 shadow-sm sm:rounded-lg">

          <form @submit.prevent="submitForm" class="space-y-4">

            <!-- Venta ID oculto -->
            <input v-model="form.venta_id" type="hidden" />

            <!-- Selección de viaje -->
            <div>
              <label for="viaje_id" class="block text-sm font-medium">Viaje</label>
              <select v-model="form.viaje_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                <option value="">Seleccionar viaje</option>
                <option v-for="viaje in viajes" :key="viaje.id" :value="viaje.id">
                  Ruta: {{ viaje.ruta.nombre }} - Destino: {{ viaje.ruta.destino.nombre }} - Vehículo: {{ viaje.vehiculo?.placa || 'N/A' }}
                </option>
              </select>
            </div>

            <!-- Selección de asiento -->
            <div v-if="vehiculoAsientos.length">
              <label for="asiento_id" class="block text-sm font-medium">Asiento</label>
              <select v-model="form.asiento_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                <option value="">Seleccionar asiento</option>
                <option v-for="asiento in vehiculoAsientos" :key="asiento.id" :value="asiento.id">
                  {{ asiento.numero }} - {{ asiento.tipo }}
                </option>
              </select>
            </div>

            <!-- Precio -->
            <div>
              <label for="precio" class="block text-sm font-medium">Precio</label>
              <input v-model="form.precio" type="number" step="0.01" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" />
            </div>

            <!-- Estado -->
            <div>
              <label for="estado" class="block text-sm font-medium">Estado</label>
              <select v-model="form.estado" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                <option :value="0">Disponible</option>
                <option :value="1">Reservado</option>
                <option :value="2">Vendido</option>
              </select>
            </div>

            <!-- Botón enviar -->
            <div class="flex justify-end">
              <button type="submit" class="bg-blue-500 text-white px-4 py-2 rounded-md">Actualizar Pasaje</button>
            </div>

            <!-- Mostrar errores de validación -->
            <div v-if="form.errors && Object.keys(form.errors).length" class="mt-4 text-red-600">
              <ul>
                <li v-for="(error, key) in form.errors" :key="key">{{ error }}</li>
              </ul>
            </div>

          </form>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

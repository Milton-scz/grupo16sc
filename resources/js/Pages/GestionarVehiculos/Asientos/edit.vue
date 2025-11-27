<script setup>
import { useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, usePage } from '@inertiajs/vue3';

const page = usePage();
const asiento = page.props.asiento;

const form = useForm({
  vehiculo_id: asiento.vehiculo_id,
  numero: asiento.numero,
  estado: asiento.estado,
  tipo: asiento.tipo,
});

const submitForm = () => {
  form.post(route('admin.asientos.update', asiento.id), {
    onSuccess: () => console.log('Asiento actualizado exitosamente'),
    onError: () => console.log('Hay errores en el formulario'),
  });
};

</script>

<template>
  <Head title="Editar Asiento" />
  <AuthenticatedLayout>
    <template #header>
      <h2 class="text-xl font-semibold leading-tight text-gray-800">Editar Asiento</h2>
    </template>

    <div class="py-12">
      <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
          <div class="p-6 text-gray-900 dark:text-gray-100">
            <form @submit.prevent="submitForm" class="space-y-4">

             <!-- Vehículo -->
<div>
  <label class="block text-sm font-medium text-gray-700">Vehículo</label>
  <select v-model="form.vehiculo_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
    <option disabled value="">Seleccione un vehículo</option>
    <option v-for="vehiculo in page.props.vehiculos" :key="vehiculo.id" :value="vehiculo.id">
      {{ vehiculo.placa }}
    </option>
  </select>
  <span v-if="form.errors.vehiculo_id" class="text-red-500 text-sm mt-1">{{ form.errors.vehiculo_id }}</span>
</div>

<!-- Número de asiento -->
<div>
  <label class="block text-sm font-medium text-gray-700">Número de Asiento</label>
  <input type="number" v-model="form.numero" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" />
  <span v-if="form.errors.numero" class="text-red-500 text-sm mt-1">{{ form.errors.numero }}</span>
</div>

<!-- Tipo -->
<div>
  <label class="block text-sm font-medium text-gray-700">Tipo de Asiento</label>
  <input type="text" v-model="form.tipo" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" />
  <span v-if="form.errors.tipo" class="text-red-500 text-sm mt-1">{{ form.errors.tipo }}</span>
</div>

<!-- Estado -->
<div>
  <label class="block text-sm font-medium text-gray-700">Estado</label>
  <select v-model="form.estado" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
    <option :value="1">Activo</option>
    <option :value="0">Inactivo</option>
  </select>
  <span v-if="form.errors.estado" class="text-red-500 text-sm mt-1">{{ form.errors.estado }}</span>
</div>


              <div class="mt-6 flex justify-end">
                <button type="submit" class="bg-green-500 text-white px-4 py-2 rounded-md">Actualizar</button>
              </div>

            </form>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { Head, usePage, Link, useForm } from '@inertiajs/vue3';
import { ref, watch, computed } from 'vue';
import axios from 'axios';

// Props desde Laravel
const page = usePage();
const ventas = ref(page.props.ventas || []);
const pagos = ref(page.props.pagos || []);

const props = defineProps({
  numeroTransaccion: String,
  qrImage: String,
  user: Object,
});

const user = props.user;
const qrImage = ref(props.qrImage || '');
const numeroTransaccion = ref(props.numeroTransaccion || '');

const showModal = ref(false);
const pagosPendientes = ref([]);
const qrCodeData = ref(null);

// Buscador
const searchTerm = ref('');
const filteredVentas = computed(() => {
  if (!searchTerm.value) return ventas.value;
  const term = searchTerm.value.toLowerCase();

  return ventas.value.filter((venta) => {
    return (
      venta.comprador?.name?.toLowerCase().includes(term) ||
      venta.vendedor?.name?.toLowerCase().includes(term) ||
      venta.id.toString().includes(term)
    );
  });
});

// Formulario
const form = useForm({
  name: '',
  cedula: '',
  tcCorreo: '',
  tnTelefono: '',
  tcCiNit: '',
  tcRazonSocial: '',
  tnMonto: '',
  tnTipoServicio: 1,
  pago_id: '',
});

// Abrir modal
function abrirModal(venta) {
  pagosPendientes.value = pagos.value.filter(
    p => p.venta_id === venta.id && p.estado === 0
  );

  form.reset();

  form.name = venta.comprador?.name ?? '';
  form.cedula = venta.comprador?.cedula ?? '';
  form.tcCorreo = venta.comprador?.email ?? '';
  form.tnTelefono = venta.comprador?.celular ?? '';
  form.tcCiNit = venta.comprador?.cedula ?? '';
  form.tcRazonSocial = venta.comprador?.razon_social ?? 'GRUPO-16SC';

  showModal.value = true;

  if (pagosPendientes.value.length > 0) {
    const primerPago = pagosPendientes.value[0];
    form.pago_id = primerPago.id;
    form.tnMonto = primerPago.monto;
  }
}

// Actualizar monto según pago seleccionado
watch(
  () => form.pago_id,
  (nuevoPagoId) => {
    const pago = pagosPendientes.value.find(p => p.id == nuevoPagoId);
    if (pago) form.tnMonto = pago.monto;
  }
);

// Enviar formulario
function submitForm() {
  if (!form.pago_id) {
    alert('Seleccione un pago pendiente.');
    return;
  }

  axios
    .post(route('admin.pagos.generarCobro'), form)
    .then((response) => {
      qrCodeData.value = response.data.qrImage;
      numeroTransaccion.value = response.data.transactionId;
      consultarTransaccion(numeroTransaccion.value);
    })
    .catch((error) => {
      console.error('Error al generar el QR:', error);
    });
}

// Consultar estado del pago
function consultarTransaccion(nroTransaccion) {
  const intervalID = setInterval(async () => {
    try {
      const response = await axios.get(route('admin.pagos.consultar'), {
        params: { nroTransaccion },
      });

      if (response.data.data?.values?.paymentStatus == "2" || response.data.data?.values?.paymentStatus == 5) {
        clearInterval(intervalID);
        alert('✅ Su pedido fue pagado con éxito!');
        showModal.value = false;
      }
    } catch (error) {
      console.error('Error al consultar la transacción:', error);
    }
  }, 10000);
}

// Descargar recibo
function descargarRecibo(ventaId) {
  const url = route('admin.ventas.recibo', ventaId);
  window.open(url, '_blank');
}
</script>

<template>
  <Head title="Ventas" />

  <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 mt-6">
    <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg overflow-hidden">
      <div class="p-6 text-gray-900 dark:text-gray-100">

        <!-- Tabla de ventas -->
        <table class="min-w-full border border-gray-300 text-sm text-center">
          <thead class="bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-gray-100">
            <tr>
              <th class="px-3 py-2 border">Nro</th>
              <th class="px-3 py-2 border">Comprador</th>
              <th class="px-3 py-2 border">Viaje</th>
              <th class="px-3 py-2 border">Asientos</th>
              <th class="px-3 py-2 border">Monto</th>
              <th class="px-3 py-2 border">Estado</th>
              <th class="px-3 py-2 border">Acciones</th>
            </tr>
          </thead>

          <tbody>
            <tr
              v-for="venta in filteredVentas"
              :key="venta.id"
              class="hover:bg-gray-50 dark:hover:bg-gray-600"
            >
              <td class="border px-3 py-2">{{ venta.id }}</td>

              <td class="border px-3 py-2">
                {{ venta.comprador?.name ?? 'Sin comprador' }}
              </td>

              <td class="border px-3 py-2">
               {{ venta.pasajes[0]?.viaje?.ruta?.origen?.nombre ?? '—' }} →
                {{ venta.pasajes[0]?.viaje?.ruta?.destino?.nombre ?? '—' }} <br>

                ({{ venta.pasajes[0]?.viaje?.fecha_salida ?? '—' }} /
                {{ venta.pasajes[0]?.viaje?.hora_salida ?? '—' }}) <br>

                - {{ venta.pasajes[0]?.viaje?.vehiculo?.placa ?? 'Sin vehículo' }}
              </td>

              <td class="border px-3 py-2">
                <ul>
                  <li v-for="p in venta.pasajes" :key="p.id">
                    Asiento {{ p.asiento?.numero ?? '—' }} —
                    Tipo: {{ p.asiento?.tipo ?? 'No definido' }} —
                    {{ p.precio }} Bs
                  </li>
                </ul>
              </td>

              <td class="border px-3 py-2 font-bold">
                {{ parseFloat(venta.montototal).toFixed(2) }}
              </td>

              <td class="border px-3 py-2 font-semibold"
                  :class="venta.estado == 1 ? 'text-orange-600' : venta.estado == 2 ? 'text-green-600' : 'text-red-600'">
                {{ venta.estado == 0 ? 'Pendiente' : venta.estado == 2 ? 'Pagado' : 'No cancelado' }}
              </td>

              <td class="border px-3 py-2 space-x-2">
                <button
                  v-if="venta.estado == 0"
                  class="bg-blue-600 hover:bg-blue-700 text-white px-2 py-1 rounded"
                  @click="abrirModal(venta)"
                >
                  Generar QR
                </button>

                <button
                  v-if="venta.estado == 2"
                  class="bg-green-600 hover:bg-green-700 text-white px-2 py-1 rounded"
                  @click="descargarRecibo(venta.id)"
                >
                  Recibo
                </button>
              </td>
            </tr>
          </tbody>
        </table>

        <!-- MODAL -->
        <div
          v-if="showModal"
          class="fixed inset-0 z-50 bg-black bg-opacity-50 flex items-center justify-center"
        >
          <div class="bg-white dark:bg-gray-800 p-8 rounded-lg w-11/12 md:w-2/3 relative">

            <button
              class="absolute top-3 right-3 text-gray-700 dark:text-gray-300 text-xl"
              @click="showModal = false"
            >
              ✕
            </button>

            <h3 class="text-2xl font-bold mb-6">Pagos Pendientes</h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">

              <!-- Formulario -->
              <div class="space-y-4">
                <form @submit.prevent="submitForm">

                 <label class="text-gray-700 dark:text-gray-300">Nombre</label>
<input
  v-model="form.name"
  class="w-full border border-gray-300 rounded-md px-3 py-2
         text-gray-900 dark:text-gray-100
         bg-white dark:bg-gray-700
         focus:outline-none focus:ring focus:ring-blue-300"
/>

<label class="text-gray-700 dark:text-gray-300">Cédula</label>
<input
  v-model="form.cedula"
  class="w-full border border-gray-300 rounded-md px-3 py-2
         text-gray-900 dark:text-gray-100
         bg-white dark:bg-gray-700
         focus:outline-none focus:ring focus:ring-blue-300"
/>

<label class="text-gray-700 dark:text-gray-300">Correo</label>
<input
  v-model="form.tcCorreo"
  class="w-full border border-gray-300 rounded-md px-3 py-2
         text-gray-900 dark:text-gray-100
         bg-white dark:bg-gray-700
         focus:outline-none focus:ring focus:ring-blue-300"
/>

<label class="text-gray-700 dark:text-gray-300">Teléfono</label>
<input
  v-model="form.tnTelefono"
  class="w-full border border-gray-300 rounded-md px-3 py-2
         text-gray-900 dark:text-gray-100
         bg-white dark:bg-gray-700
         focus:outline-none focus:ring focus:ring-blue-300"
/>

<label class="text-gray-700 dark:text-gray-300">Pago pendiente</label>
<select
  v-model="form.pago_id"
  class="w-full border border-gray-300 rounded-md px-3 py-2
         text-gray-900 dark:text-gray-100
         bg-white dark:bg-gray-700
         focus:outline-none focus:ring focus:ring-blue-300"
>
  <option value="">Seleccione...</option>
  <option v-for="p in pagosPendientes" :value="p.id">
    #{{ p.id }} - {{ p.monto }} Bs
  </option>
</select>


                <button
  type="submit"
  class="mt-4 px-4 py-2 rounded-md font-semibold
         bg-blue-600 text-white
         hover:bg-blue-700
         dark:bg-blue-500 dark:hover:bg-blue-600
         transition-colors"
>
  Generar Cobro
</button>

                </form>
              </div>

              <!-- QR -->
              <div class="text-center flex items-center justify-center">
                <div v-if="qrCodeData">
                  <img :src="qrCodeData" class="border p-2 rounded mx-auto" />
                </div>
                <div v-else class="text-gray-500">
                  Genere un cobro para mostrar el QR
                </div>
              </div>

            </div>
          </div>
        </div>

      </div>
    </div>
  </div>
</template>

<script setup>
import {rutaWeb} from '../Composables/rutas';
import {ref} from 'vue';import {router,usePage} from '@inertiajs/vue3';
const paginaActual=usePage(),q=ref(paginaActual.props.q??''),error=ref('');function buscar(){error.value='';const valor=q.value.trim();if(!valor||valor.length<2&&!/^\d+$/.test(valor)){error.value='Escribe al menos dos caracteres o un ID.';return}router.get(rutaWeb('/buscar'),{q:valor},{onError:e=>error.value=e.q??'Revisa tu búsqueda.'})}
</script>
<template><form class="busqueda-global" role="search" @submit.prevent="buscar"><div><input aria-label="Buscar en la academia" placeholder="Buscar en la academia…" v-model="q" maxlength="100" :aria-invalid="!!error"><button aria-label="Realizar búsqueda">Buscar</button></div><small v-if="error" role="alert" class="error">{{ error }}</small></form></template>

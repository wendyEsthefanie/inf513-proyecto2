<script setup>
import {usePage} from '@inertiajs/vue3';const paginaActual=usePage();
</script>
<template><span v-if="paginaActual.props.visitas!==null&&paginaActual.props.visitas!==undefined" class="contador-visitas">Visitas de esta página: {{ Number(paginaActual.props.visitas).toLocaleString('es-BO') }}</span></template>

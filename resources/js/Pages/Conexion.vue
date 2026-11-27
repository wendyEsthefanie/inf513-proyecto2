<script setup>
import {rutaWeb} from '../Composables/rutas';import {Head,Link} from '@inertiajs/vue3';defineProps({detalle:String});</script>
<template><Head title="Conexión no disponible"/><main class="login-area" style="min-height:100vh"><div class="login-card"><span class="badge">ICAP · CONEXIÓN</span><h2>La academia está lista.<br>La base aún no responde.</h2><p>{{ detalle }}</p><Link :href="rutaWeb('/login')">Volver al ingreso</Link></div></main></template>

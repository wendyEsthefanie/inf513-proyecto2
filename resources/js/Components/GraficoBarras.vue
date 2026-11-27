<script setup>
import {computed} from 'vue';const props=defineProps({titulo:String,datos:{type:Array,default:()=>[]}});const maximo=computed(()=>Math.max(1,...props.datos.map(d=>Number(d.valor))));
</script>
<template><section class="grafico records"><h2>{{ titulo }}</h2><ul v-if="datos.length" class="barras"><li v-for="(d,i) in datos" :key="i"><div><span>{{ d.etiqueta }}</span><strong>{{ Number(d.valor).toLocaleString('es-BO') }}</strong></div><div class="barra-fondo" aria-hidden="true"><span :style="{width:(Number(d.valor)/maximo*100)+'%'}"></span></div></li></ul><p v-else class="empty">Sin registros para este periodo.</p></section></template>

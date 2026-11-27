<script setup>
import {rutaWeb} from '../Composables/rutas';
import {computed,ref,watch,nextTick,onMounted,onUnmounted} from 'vue';
import {Link,router,usePage} from '@inertiajs/vue3';
import Icono from './Icono.vue';
import PreferenciasVisuales from './PreferenciasVisuales.vue';
import BusquedaGlobal from './BusquedaGlobal.vue';
import ContadorVisitas from './ContadorVisitas.vue';
defineProps({titulo:{type:String,default:'Inicio'}});
const paginaActual=usePage();const menuAbierto=ref(false),esMovil=ref(false);let media;
const cerrandoSesion=ref(false);
function cerrarSesion(){if(cerrandoSesion.value)return;cerrandoSesion.value=true;router.post(rutaWeb('/logout'),{}, {onFinish:()=>cerrandoSesion.value=false})}
const ruta=computed(()=>paginaActual.url.split('?')[0].slice((paginaActual.props.base_url??'').length)||'/');
const destino=url=>url;
const grupos=computed(()=>{
 const out={};for(const m of paginaActual.props.menu??[]){const grupo=out[m.caso]??={caso:m.caso,titulo:paginaActual.props.casos?.[m.caso]??'Módulo '+m.caso,secciones:[],items:[]};grupo.items.push(m);let s=grupo.secciones.find(s=>s.titulo===(m.grupo??''));if(!s){s={titulo:m.grupo??'',items:[]};grupo.secciones.push(s)}s.items.push(m)}return Object.values(out);
});
const actual=computed(()=>paginaActual.props.menu?.find(x=>ruta.value===x.url));
const grupoActual=computed(()=>grupos.value.find(g=>g.caso===actual.value?.caso));
function actualizarMedia(){esMovil.value=media.matches;if(!media.matches)menuAbierto.value=false;}
async function abrirMenu(){menuAbierto.value=true;await nextTick();document.getElementById('cerrar-menu')?.focus();}
async function cerrarMenu(){menuAbierto.value=false;await nextTick();document.getElementById('abrir-menu')?.focus();}
function atraparFoco(event){if(!esMovil.value||!menuAbierto.value)return;const elementos=[...event.currentTarget.querySelectorAll('a,button,summary')].filter(x=>x.getClientRects().length&&!x.disabled);const primero=elementos[0],ultimo=elementos.at(-1);if(event.shiftKey&&document.activeElement===primero){event.preventDefault();ultimo?.focus()}else if(!event.shiftKey&&document.activeElement===ultimo){event.preventDefault();primero?.focus()}}
watch(()=>paginaActual.url,()=>{menuAbierto.value=false});watch(menuAbierto,v=>{document.body.style.overflow=v?'hidden':''});
onMounted(()=>{media=window.matchMedia('(max-width:1024px)');actualizarMedia();media.addEventListener('change',actualizarMedia)});
onUnmounted(()=>{media?.removeEventListener('change',actualizarMedia);document.body.style.overflow=''});
</script>
<template>
 <a class="skip" href="#contenido">Saltar al contenido</a>
 <div class="app-shell" @keydown.esc="menuAbierto&&cerrarMenu()">
  <button v-if="menuAbierto&&esMovil" class="nav-overlay" aria-label="Cerrar menú de navegación" tabindex="-1" @click="cerrarMenu"/>
  <aside id="menu-lateral" class="sidebar" :class="{abierto:menuAbierto}" :inert="esMovil&&!menuAbierto?true:undefined" @keydown.tab="atraparFoco">
   <button id="cerrar-menu" class="cerrar-menu" aria-label="Cerrar menú" @click="cerrarMenu">×</button>
   <Link :href="rutaWeb(destino('/panel'))" class="marca"><img :src="rutaWeb('/icap.png')" class="logo-icap" alt="Escudo ICAP UAGRM"><span>Instituto de<br><strong>Capacitación Popular</strong><small>UAGRM · Gestión académica</small></span></Link>
   <div class="nav-caption">ESPACIO DE TRABAJO</div>
   <nav aria-label="Menú principal">
    <Link :href="rutaWeb(destino('/panel'))" class="nav-inicio" :class="{active:ruta==='/panel'}" :aria-current="ruta==='/panel'?'page':undefined"><Icono nombre="panel"/> Panel de inicio</Link>
    <Link :href="rutaWeb('/')" class="nav-inicio"><Icono nombre="instituto"/> Nuestro instituto</Link>
    <details v-for="g in grupos" :key="g.caso" :open="g.items.some(x=>ruta===x.url)">
     <summary><span class="numero">{{ String(g.caso).padStart(2,'0') }}</span>{{ g.titulo }}<span class="expandir" aria-hidden="true">+</span></summary>
     <div v-for="seccion in g.secciones" :key="seccion.titulo" class="nav-seccion"><p v-if="seccion.titulo" class="nav-subtitulo">{{ seccion.titulo }}</p><Link v-for="item in seccion.items" :key="item.entidad" :href="rutaWeb(destino(item.url))" :class="{active:ruta===item.url}" :aria-current="ruta===item.url?'page':undefined">{{ item.titulo }}</Link></div>
    </details>

   </nav>
   <div class="perfil"><span class="avatar">{{ paginaActual.props.usuario?.nombre?.[0] }}</span><div><strong>{{ paginaActual.props.usuario?.nombre }}</strong><small>{{ paginaActual.props.usuario?.rol }}</small></div></div>
  </aside>
  <div class="workspace" :inert="esMovil&&menuAbierto?true:undefined">
   <header class="topbar"><button id="abrir-menu" class="abrir-menu" aria-label="Abrir menú" aria-controls="menu-lateral" :aria-expanded="menuAbierto" @click="abrirMenu">☰</button><div class="topbar-title">ICAP <span>/</span> {{ titulo }}</div><BusquedaGlobal v-if="paginaActual.props.buscador_habilitado"/><PreferenciasVisuales/><button type="button" class="cerrar-sesion" @click="cerrarSesion" :disabled="cerrandoSesion"><span aria-hidden="true">↪</span> {{ cerrandoSesion?'Cerrando…':'Cerrar sesión' }}</button><span class="institucional">UNIVERSIDAD AUTÓNOMA GABRIEL RENÉ MORENO</span></header>
   <main id="contenido" tabindex="-1">
    <nav class="breadcrumbs" aria-label="Ruta de navegación"><Link :href="rutaWeb(destino('/panel'))">Inicio</Link><template v-if="grupoActual"><span aria-hidden="true">/</span><Link :href="rutaWeb(destino(grupoActual.items[0].url))">{{ grupoActual.titulo }}</Link></template><template v-if="titulo!=='Inicio'"><span aria-hidden="true">/</span><span aria-current="page">{{ titulo }}</span></template></nav>
    <div v-if="paginaActual.props.mensaje" role="status" class="aviso">✓ {{ paginaActual.props.mensaje }}</div>
    <div v-for="(error,key) in paginaActual.props.errors" :key="key" class="error" role="alert">{{ error }}</div><slot/>
   </main>
   <footer><Link :href="rutaWeb('/')">ICAP · UAGRM · Conoce el instituto ↗</Link><span>Av. Santa Cruz N.º 162 · Tel. 3 3332818</span><ContadorVisitas/></footer>
  </div>
 </div>
</template>

<script setup>
import {rutaWeb} from '../Composables/rutas';
import CarruselInstitucional from '../Components/CarruselInstitucional.vue';
import PreferenciasVisuales from '../Components/PreferenciasVisuales.vue';
import ContadorVisitas from '../Components/ContadorVisitas.vue';
import {Head,Link} from '@inertiajs/vue3';
defineProps({institucion:Object});
const fecha=v=>new Intl.DateTimeFormat('es-BO',{day:'numeric',month:'long',year:'numeric'}).format(new Date(v+'T12:00:00'));
</script>
<template>
 <Head title="Instituto de Capacitación Popular"><meta name="description" content="Conoce el ICAP de la UAGRM: formación técnica, programas, actividades institucionales y canales de contacto en Santa Cruz de la Sierra."></Head>
 <a class="skip" href="#institucion-contenido">Saltar al contenido</a>
 <div class="institucion-site">
  <div class="institucion-universidad">UNIVERSIDAD AUTÓNOMA GABRIEL RENÉ MORENO <span>Santa Cruz · Bolivia</span></div>
  <header class="institucion-header">
   <Link :href="rutaWeb('/')" class="institucion-marca"><img :src="rutaWeb('/icap.png')" width="48" height="58" alt="Escudo ICAP UAGRM"><span><strong>ICAP</strong><small>Instituto de Capacitación Popular</small></span></Link>
   <nav aria-label="Navegación institucional"><a href="#nosotros">El instituto</a><a href="#formacion">Formación</a><a href="#contacto">Contacto</a></nav>
   <PreferenciasVisuales/>
  </header>
  <main id="institucion-contenido">
   <section class="institucion-bienvenida">
    <div><p class="eyebrow">FORMACIÓN TÉCNICA UNIVERSITARIA</p><h1>Aprender hoy.<br><span>Crear oportunidades mañana.</span></h1></div>
    <div class="institucion-intro"><p>{{ institucion.descripcion }}</p><a href="#formacion" class="institucion-boton">Conoce nuestra formación <span aria-hidden="true">↗</span></a></div>
   </section>
   <figure class="institucion-portada"><img :src="rutaWeb(institucion.portada.imagen)" :alt="institucion.portada.alt" width="960" height="343" fetchpriority="high"><figcaption>Portada institucional · <a :href="rutaWeb(institucion.portada.fuente)" target="_blank" rel="noopener noreferrer">Facebook del ICAP ↗</a><span>Consulta la disponibilidad de cada convocatoria.</span></figcaption></figure>
   <section id="nosotros" class="institucion-nosotros">
    <div class="institucion-seccion-titulo"><p class="eyebrow">EL INSTITUTO</p><h2>Capacitación con<br>compromiso social.</h2><p>Una institución de la UAGRM que conecta conocimiento técnico y oportunidades para la comunidad.</p><a :href="rutaWeb(institucion.fuente_institucional)" class="institucion-fuente" target="_blank" rel="noopener noreferrer">Conoce el marco institucional ↗</a></div>
    <div class="institucion-principios"><article><span>01 / NUESTRA MISIÓN</span><h3>Formación al alcance de la comunidad</h3><p>{{ institucion.mision }}</p></article><article><span>02 / NUESTRA VISIÓN</span><h3>Conocimiento que mejora vidas</h3><p>{{ institucion.vision }}</p></article></div>
   </section>
   <section id="formacion" class="institucion-formacion">
    <div class="institucion-seccion-heading"><div><p class="eyebrow">EXPLORA TUS POSIBILIDADES</p><h2>Áreas de formación técnica</h2></div><span>Programas publicados por la UAGRM</span></div>
    <div class="institucion-programas"><article v-for="p in institucion.programas" :key="p.nombre"><span class="institucion-numero">{{ p.icono }}</span><p class="eyebrow">{{ p.area }}</p><h3>{{ p.nombre }}</h3><p>{{ p.descripcion }}</p><a :href="rutaWeb(institucion.whatsapp_enlace)" target="_blank" rel="noopener noreferrer">Consultar convocatoria <span aria-hidden="true">↗</span></a></article></div>
    <p class="institucion-nota">Oferta referencial de la página institucional. Confirma fechas, requisitos, modalidad y costos con el ICAP antes de inscribirte.</p>
   </section>
   <section class="institucion-vida" aria-labelledby="vida-titulo">
    <div class="institucion-seccion-heading"><div><p class="eyebrow">FORMACIÓN Y COOPERACIÓN</p><h2 id="vida-titulo">Vida institucional</h2></div><a :href="rutaWeb(institucion.facebook)" target="_blank" rel="noopener noreferrer">Ver Facebook oficial ↗</a></div>
    <CarruselInstitucional :actividades="institucion.actividades"/>
   </section>
   <section class="institucion-archivo" aria-labelledby="archivo-titulo">
    <div class="institucion-seccion-heading"><div><p class="eyebrow">MEMORIA DE CONVOCATORIAS</p><h2 id="archivo-titulo">Cursos anunciados en Facebook</h2></div><span>Archivo · agosto de 2026</span></div>
    <p class="institucion-nota">Estas convocatorias son históricas. Sus fechas ya pasaron; no representan inscripciones abiertas.</p>
    <div class="institucion-convocatorias"><article v-for="c in institucion.convocatorias" :key="c.nombre"><span class="institucion-estado">Convocatoria histórica</span><h3>{{ c.nombre }}</h3><p>{{ c.descripcion }}</p><dl><div><dt>Inicio anunciado</dt><dd>{{ fecha(c.inicio) }}</dd></div><div><dt>Inscripción publicada</dt><dd>Bs {{ c.inscripcion }}</dd></div></dl><a :href="rutaWeb(c.fuente)" target="_blank" rel="noopener noreferrer">Ver convocatoria original ↗</a></article></div>
   </section>
   <section id="contacto" class="institucion-contacto">
    <div><p class="eyebrow">ESTAMOS PARA ORIENTARTE</p><h2>Tu próximo paso<br>empieza con una consulta.</h2><p>Conversa con el instituto sobre programas, requisitos y próximas convocatorias.</p><a :href="rutaWeb(institucion.whatsapp_enlace)" target="_blank" rel="noopener noreferrer" class="institucion-boton">Consultar por WhatsApp ↗</a></div>
    <address><div><span>VISÍTANOS</span><p>{{ institucion.direccion }}</p><a :href="rutaWeb(institucion.mapa)" target="_blank" rel="noopener noreferrer">Ver ubicación ↗</a></div><div><span>LLÁMANOS</span><a :href="rutaWeb('tel:'+institucion.telefono_enlace)">{{ institucion.telefono }}</a></div><div><span>WHATSAPP</span><a :href="rutaWeb(institucion.whatsapp_enlace)" target="_blank" rel="noopener noreferrer">+591 {{ institucion.whatsapp }}</a></div></address>
   </section>
  </main>
  <footer class="institucion-footer"><div><strong>ICAP · UAGRM</strong><p>Instituto de Capacitación Popular · Santa Cruz de la Sierra</p></div><div><a :href="rutaWeb(institucion.facebook)" target="_blank" rel="noopener noreferrer">Facebook oficial ↗</a><a :href="rutaWeb(institucion.fuente_institucional)" target="_blank" rel="noopener noreferrer">ICAP en la UAGRM ↗</a><Link :href="rutaWeb('/login')" class="acceso-personal">Acceso del personal</Link><small>Información revisada el {{ fecha(institucion.verificado) }}.</small><ContadorVisitas/></div></footer>
 </div>
</template>

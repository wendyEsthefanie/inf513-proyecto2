import {ref,onMounted,onUnmounted,watch} from 'vue';
const modo=ref('auto'),tema=ref('adultos'),escala=ref(100),contraste=ref(false);let usuarios=0,timer,cargado=false;
function aplicar(){if(typeof document==='undefined')return;const h=new Date().getHours();document.documentElement.dataset.modo=modo.value==='auto'?(h>=7&&h<19?'dia':'noche'):modo.value;document.documentElement.dataset.tema=tema.value;document.documentElement.dataset.contraste=contraste.value?'alto':'normal';document.documentElement.style.setProperty('--escala',String(escala.value/100));try{localStorage.setItem('icap.preferencias',JSON.stringify({modo:modo.value,tema:tema.value,escala:escala.value,contraste:contraste.value}));localStorage.setItem('icap.modo',modo.value)}catch{}}
watch([modo,tema,escala,contraste],aplicar);
export function useTema(){
 onMounted(()=>{if(!cargado){try{const p=JSON.parse(localStorage.getItem('icap.preferencias')??'{}');const m=p.modo??localStorage.getItem('icap.modo');if(['auto','dia','noche'].includes(m))modo.value=m;if(['ninos','jovenes','adultos'].includes(p.tema))tema.value=p.tema;if(Number.isFinite(Number(p.escala)))escala.value=Math.max(100,Math.min(150,Number(p.escala)));contraste.value=p.contraste===true}catch{}cargado=true}aplicar();if(++usuarios===1)timer=setInterval(aplicar,60000)});
 onUnmounted(()=>{if(--usuarios===0)clearInterval(timer)});
 function restablecer(){modo.value='auto';tema.value='adultos';escala.value=100;contraste.value=false;aplicar()}
 return {modo,tema,escala,contraste,restablecer};
}

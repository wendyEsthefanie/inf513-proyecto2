export function construirRuta(ruta,base=''){
 if(typeof ruta!=='string'||!ruta.startsWith('/')||ruta.startsWith('//'))return ruta;
 const prefijo=base.replace(/\/$/,'');
 if(!prefijo||ruta===prefijo||ruta.startsWith(prefijo+'/')||ruta.startsWith(prefijo+'?')||ruta.startsWith(prefijo+'#'))return ruta;
 return prefijo+ruta;
}
export function rutaWeb(ruta){return construirRuta(ruta,typeof document==='undefined'?'':document.querySelector('meta[name="icap-base"]')?.content??'')}

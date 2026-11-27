<?php
namespace App\Academia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class Auditoria {
 public function pagina(Request $r):?object {
  if(!config('seguridad.auditoria')||$r->attributes->get('infraestructura.fallo'))return null;
  $ruta='/'.ltrim($r->path(),'/');
  if($entidad=$r->route('entidad'))$ruta='/gestion/'.$entidad;
  elseif($r->is('logout'))$ruta='/login';
  elseif($r->is('permisos/menu'))$ruta='/permisos';
  elseif($r->is('pagos/*'))$ruta='/pagos';
  elseif($accion=$r->route('accion'))$ruta=match($accion){'matricular'=>'/gestion/PREINSCRIPCIONES','liquidar'=>'/gestion/ASIGNACIONES','aprobar'=>'/gestion/LIQUIDACIONES',default=>$ruta};
  $clave='web.pagina';if(!$r->attributes->has($clave))$r->attributes->set($clave,DB::table('web_paginas')->where('ruta',$ruta)->first());
  return $r->attributes->get($clave);
 }
 public function esVisita(Request $r):bool{return $r->isMethod('GET')&&!$r->headers->has('X-Inertia-Prefetch')&&strtolower($r->header('Purpose',''))!=='prefetch';}
 // CU8 Estadísticas y auditoría: registra accesos y eventos con su usuario e IP.
 public function evento(Request $r,string $tipo,int $resultado=200,?int $usuario=null,?array $detalle=null,?string $identificador=null):void {
  if(!$p=$this->pagina($r))return;
  DB::table('web_accesos')->insert(['pagina_id'=>$p->id,'usuario_id'=>$usuario,'tipo'=>$tipo,'ip'=>$r->ip(),'resultado'=>$resultado,'identificador_hash'=>$identificador?hash('sha256',$identificador):null,'detalle'=>$detalle?json_encode($detalle):null,'fecha'=>now()]);
 }
 public function visita(Request $r,int $resultado):void {
  if(!$p=$this->pagina($r))return;
  DB::transaction(function()use($r,$resultado,$p){DB::table('web_paginas')->where('id',$p->id)->increment('visitas');$this->evento($r,'visita',$resultado,$r->user()?->id);});
 }
 public function contador(Request $r):?int {return ($p=$this->pagina($r))?(int)$p->visitas+($this->esVisita($r)?1:0):null;}
}

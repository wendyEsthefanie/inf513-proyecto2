<?php
namespace App\Academia;
use Illuminate\Support\Facades\DB;
class Seguridad {
 // CU1 Usuarios y acceso: obtiene las acciones autorizadas para cada rol.
 public function permisos(string $rol):array {
  $r=request();$clave='permisos.'.$rol;
  if(!$r->attributes->has($clave))$r->attributes->set($clave,DB::table('web_permisos')->where('rol_codigo',$rol)->get()->map(fn($p)=>$p->recurso_codigo.':'.$p->accion)->all());
  return $r->attributes->get($clave);
 }
 public function permite(string $rol,string $recurso,string $accion='ver'):bool{return in_array($recurso.':'.$accion,$this->permisos($rol),true);}
 public function menu(string $rol):array {
  $filas=DB::table('web_menu as m')->join('web_recursos as r','r.codigo','=','m.recurso_codigo')->join('web_permisos as p',fn($consulta)=>$consulta->on('p.recurso_codigo','=','r.codigo')->where('p.rol_codigo',$rol)->where('p.accion','ver'))->where('m.activo',true)->orderBy('r.modulo_id')->orderBy('m.orden')->get(['m.*','r.modulo_id']);
  $out=[];foreach($filas as $m){$meta=Catalogo::todos()[$m->recurso_codigo]??['campos'=>[],'tabla'=>null];$out[]=[...$meta,'entidad'=>$m->recurso_codigo,'caso'=>$m->modulo_id,'titulo'=>$m->titulo,'grupo'=>$m->grupo,'url'=>$m->url,'editable'=>Catalogo::permitido($rol,$m->recurso_codigo,true)&&count($meta['campos'])>0];}return $out;
 }
 public function limpiar():void{foreach(['director','secretaria','instructor'] as $rol)request()->attributes->remove('permisos.'.$rol);}
}

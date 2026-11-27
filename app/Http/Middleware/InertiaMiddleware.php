<?php
namespace App\Http\Middleware;
use Inertia\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Academia\Catalogo;
use App\Academia\Auditoria;
class InertiaMiddleware extends Middleware {
 protected $rootView='app';
 public function share(Request $r):array {
  $usuario=fn()=>$r->attributes->get('infraestructura.fallo')?null:$r->user();
  return [...parent::share($r),
   'base_url'=>$r->getBasePath(),
   'casos'=>fn()=>$usuario()?DB::table('web_modulos')->orderBy('id')->pluck('nombre','id'):[],
   'buscador_habilitado'=>fn()=>$usuario()?Catalogo::accion($usuario()->rol,'BUSQUEDA','ver'):false,
   'visitas'=>fn()=>app(Auditoria::class)->contador($r),
   'usuario'=>fn()=>$usuario()?->only('id','nombre','rol'),
   'menu'=>fn()=>$usuario()?Catalogo::menu($usuario()->rol):[],
   'mensaje'=>fn()=>$r->session()->get('mensaje'),
  ];
 }
}

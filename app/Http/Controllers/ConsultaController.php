<?php
namespace App\Http\Controllers;
use App\Academia\Catalogo;
use App\Academia\Gestion;
use App\Academia\Estadisticas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
class ConsultaController {
 public function buscar(Request $r,Gestion $g){
  abort_unless(Catalogo::accion($r->user()->rol,'BUSQUEDA','ver'),403);$d=$r->validate(['q'=>'nullable|string|max:100']);$textoBusqueda=trim($d['q']??'');$resultados=[];
  if($textoBusqueda!==''&&mb_strlen($textoBusqueda)<2&&!ctype_digit($textoBusqueda))throw ValidationException::withMessages(['q'=>'Escribe al menos dos caracteres o un ID numérico.']);
  if($textoBusqueda!=='')foreach(Catalogo::todos() as $e=>$meta){
   if(!Catalogo::permitido($r->user()->rol,$e))continue;
   $campos=array_values(array_intersect(['nombre','descripcion','correo_electronico','ci','tipo','estado','etapa','observaciones'],array_keys($meta['campos'])));
   $numero=preg_match('/^[0-9]{1,18}$/',$textoBusqueda)?(int)$textoBusqueda:null;if(!$campos&&$numero===null)continue;
   $consulta=$g->consulta($r->user(),$e)->where(function($b)use($textoBusqueda,$campos,$numero){foreach($campos as $campo)$b->orWhere($campo,'ilike','%'.str_replace(['\\','%','_'],['\\\\','\\%','\\_'],$textoBusqueda).'%');if($numero!==null)$b->orWhere('id',$numero);});
   $filas=$consulta->orderByDesc('id')->limit(5)->get()->map(fn($f)=>['id'=>$f->id,'titulo'=>$f->nombre??($meta['titulo'].' #'.$f->id),'detalle'=>mb_substr($f->descripcion??$f->estado??$f->etapa??$f->tipo??'',0,140),'url'=>'/gestion/'.$e.'?id='.$f->id]);
   if($filas->isNotEmpty())$resultados[]=['titulo'=>$meta['titulo'],'entidad'=>$e,'filas'=>$filas];
  }
  return Inertia::render('Busqueda',['q'=>$textoBusqueda,'resultados'=>$resultados]);
 }
 public function estadisticas(Request $r,Estadisticas $s){
  abort_unless(Catalogo::accion($r->user()->rol,'ESTADISTICAS','ver'),403);$d=$r->validate(['desde'=>'nullable|date_format:Y-m-d','hasta'=>'nullable|date_format:Y-m-d|before_or_equal:today']);$desde=$d['desde']??now()->subDays(29)->toDateString();$hasta=$d['hasta']??now()->toDateString();
  if($desde>$hasta||CarbonImmutable::parse($desde)->diffInDays(CarbonImmutable::parse($hasta))>366)throw ValidationException::withMessages(['desde'=>'Selecciona un periodo ordenado de hasta 366 días.']);
  return Inertia::render('Estadisticas',['datos'=>$s->resumen($r->user(),$desde,$hasta)]);
 }
}

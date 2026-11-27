<?php
namespace App\Academia;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Carbon\CarbonImmutable;
class Estadisticas {
 // CU8 Estadísticas y auditoría: reúne indicadores del negocio y accesos del período.
 public function resumen(Usuario $usuario,string $desde,string $hasta):array {
  $g=app(Gestion::class);$negocio=[];
  foreach(['CURSOS','ESTUDIANTES','MATRICULAS','TRAMITES','ASIGNACIONES','ASISTENCIAS','EVALUACIONES'] as $e)if(Catalogo::permitido($usuario->rol,$e))$negocio[]=['etiqueta'=>Catalogo::entidad($e)['titulo'],'valor'=>$g->consulta($usuario,$e)->count()];
  $tramites=[];if(Catalogo::permitido($usuario->rol,'TRAMITES'))$tramites=$g->consulta($usuario,'TRAMITES')->whereBetween('fecha_creacion',[$desde.' 00:00:00',$hasta.' 23:59:59'])->selectRaw('estado AS etiqueta,count(*) AS valor')->groupBy('estado')->orderBy('estado')->get();
  $asistencias=[];if(Catalogo::permitido($usuario->rol,'ASISTENCIAS'))$asistencias=$g->consulta($usuario,'ASISTENCIAS')->whereBetween('fecha',[$desde,$hasta])->selectRaw("CASE WHEN cumple_horario THEN 'Cumple horario' ELSE 'Con observaciones de horario' END AS etiqueta,count(*) AS valor")->groupBy('cumple_horario')->get();
  $pagos=null;$distribucion=[];
  if(Catalogo::accion($usuario->rol,'PAGOS','ver')){
   $p=DB::table('pagos')->whereBetween('fecha_creacion',[$desde.' 00:00:00',$hasta.' 23:59:59']);
   $pagos=(clone $p)->selectRaw("COALESCE(sum(monto) FILTER(WHERE confirmacion='SIMULADA' AND estado='PAGADO'),0) AS confirmado,COALESCE(sum(monto) FILTER(WHERE estado='PENDIENTE'),0) AS pendiente,count(*) AS solicitudes")->first();
   $distribucion=(clone $p)->selectRaw("CASE WHEN confirmacion='SIMULADA' AND estado='PAGADO' THEN 'Confirmado simulado' WHEN estado='PENDIENTE' THEN 'Pendiente' ELSE 'Histórico' END AS etiqueta,count(*) AS valor")->groupByRaw('1')->get();
  }
  $accesos=null;
  if(Catalogo::accion($usuario->rol,'BITACORA','ver')){
   $eventos=DB::table('web_accesos')->whereBetween('fecha',[$desde.' 00:00:00',$hasta.' 23:59:59']);
   $tipos=(clone $eventos)->selectRaw('tipo,count(*) AS cantidad')->groupBy('tipo')->pluck('cantidad','tipo');
   $porDia=(clone $eventos)->where('tipo','visita')->selectRaw("to_char(fecha,'YYYY-MM-DD') AS dia,count(*) AS cantidad")->groupByRaw('1')->pluck('cantidad','dia');$serie=[];
   for($dia=CarbonImmutable::parse($desde);$dia->toDateString()<=$hasta;$dia=$dia->addDay())$serie[]=['etiqueta'=>$dia->format('d/m'),'valor'=>(int)($porDia[$dia->toDateString()]??0)];
   $populares=(clone $eventos)->join('web_paginas as p','p.id','=','web_accesos.pagina_id')->where('tipo','visita')->selectRaw('p.titulo AS etiqueta,count(*) AS valor')->groupBy('p.id','p.titulo')->orderByDesc('valor')->limit(7)->get();
   $accesos=['correctos'=>(int)($tipos['login_exitoso']??0),'fallidos'=>(int)($tipos['login_fallido']??0),'denegados'=>(int)($tipos['acceso_denegado']??0),'visitas'=>(int)($tipos['visita']??0),'serie'=>$serie,'populares'=>$populares];
  }
  return compact('negocio','tramites','asistencias','pagos','distribucion','accesos','desde','hasta');
 }
}

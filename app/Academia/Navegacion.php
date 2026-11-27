<?php
namespace App\Academia;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class Navegacion {
 private const FILTROS=[
  'MODULOS'=>['curso_id'=>'CURSOS'],'GRUPOS'=>['modulo_id'=>'MODULOS'],
  'SEGUIMIENTOS'=>['prospecto_id'=>'PROSPECTOS'],'OPORTUNIDADES'=>['prospecto_id'=>'PROSPECTOS'],
  'PREINSCRIPCIONES'=>['prospecto_id'=>'PROSPECTOS','grupo_id'=>'GRUPOS'],
  'MATRICULAS'=>['estudiante_id'=>'ESTUDIANTES'],'TRAMITES'=>['estudiante_id'=>'ESTUDIANTES'],
  'ASIGNACIONES'=>['instructor_id'=>'USUARIOS'],
  'HORARIOS'=>['asignacion_id'=>'ASIGNACIONES'],'ASISTENCIAS'=>['asignacion_id'=>'ASIGNACIONES'],
  'LIQUIDACIONES'=>['asignacion_id'=>'ASIGNACIONES'],'EVALUACIONES'=>['asignacion_id'=>'ASIGNACIONES','criterio_id'=>'CRITERIOS'],
  'PLANES'=>['estudiante_id'=>'ESTUDIANTES'],
  'PAGOS'=>['estudiante_id'=>'ESTUDIANTES','matricula_id'=>'MATRICULAS','tramite_id'=>'TRAMITES'],
 ];
 public static function grupo(string $e):string {
  return match($e){'CURSOS','MODULOS','GRUPOS'=>'Oferta académica','OPORTUNIDADES','PREINSCRIPCIONES'=>'Inscripciones y CRM','ESTUDIANTES','MATRICULAS'=>'Estudiantes y matrículas',default=>''};
 }
 public function contexto(Request $r,Usuario $usuario,string $e,Gestion $g):?array {
  $permitidos=self::FILTROS[$e]??[];if(!in_array($e,['PAGOS','PLANES']))$permitidos=['id'=>$e,...$permitidos];
  $reglas=array_fill_keys(array_keys($permitidos),'nullable|integer|min:1');$valores=$r->validate($reglas);$filtros=[];$etiquetas=[];$retorno=null;
  foreach($permitidos as $campo=>$referencia){
   if(!$r->filled($campo))continue;$id=(int)$valores[$campo];
   if($referencia==='USUARIOS'){
    // Secretaría ya puede seleccionar instructores al gestionar asignaciones.
    $consulta=DB::table('usuarios')->where('id',$id)->where('rol','instructor');if($usuario->rol==='instructor')$consulta->where('id',$usuario->id);
    $registro=$consulta->first(['id','nombre']);abort_unless($registro,404);
   }else $registro=$g->consulta($usuario,$referencia)->where('id',$id)->first();
   abort_unless($registro,404);$filtros[$campo]=$id;
   $titulo=$registro->nombre??(Catalogo::entidad($referencia)['titulo'].' #'.$id);$etiquetas[]=$titulo;
   if($campo!=='id'&&Catalogo::permitido($usuario->rol,$referencia))$retorno=['titulo'=>Catalogo::entidad($referencia)['titulo'],'url'=>'/gestion/'.$referencia.'?id='.$id];
  }
  return $filtros?['filtros'=>$filtros,'titulo'=>implode(' · ',$etiquetas),'retorno'=>$retorno]:null;
 }
 public static function relacionados(Usuario $usuario,string $e):array {
  $r=match($e){
   'PROSPECTOS'=>[['SEGUIMIENTOS','Seguimientos','prospecto_id','id'],['OPORTUNIDADES','Oportunidades','prospecto_id','id'],['PREINSCRIPCIONES','Preinscripciones','prospecto_id','id']],
   'CURSOS'=>[['MODULOS','Módulos','curso_id','id']],
   'MODULOS'=>[['GRUPOS','Grupos','modulo_id','id']],
   'GRUPOS'=>[['PREINSCRIPCIONES','Preinscripciones','grupo_id','id']],
   'ESTUDIANTES'=>[['MATRICULAS','Matrículas','estudiante_id','id'],['TRAMITES','Trámites','estudiante_id','id'],['PAGOS','Pagos','estudiante_id','id'],['PLANES','Planes de pago','estudiante_id','id']],
   'MATRICULAS'=>[['ESTUDIANTES','Estudiante','id','estudiante_id'],['PAGOS','Pagos','matricula_id','id']],
   'TRAMITES'=>[['ESTUDIANTES','Estudiante','id','estudiante_id'],['PAGOS','Pagos','tramite_id','id']],
   'PERSONAL'=>[['ASIGNACIONES','Asignaciones','instructor_id','usuario_id']],
   'ASIGNACIONES'=>[['HORARIOS','Horarios','asignacion_id','id'],['ASISTENCIAS','Asistencias','asignacion_id','id'],['LIQUIDACIONES','Honorarios','asignacion_id','id'],['EVALUACIONES','Evaluaciones','asignacion_id','id']],
   'CRITERIOS'=>[['EVALUACIONES','Evaluaciones','criterio_id','id']],default=>[]
  };
  return array_values(array_map(fn($x)=>['entidad'=>$x[0],'titulo'=>$x[1],'url'=>match($x[0]){'PAGOS'=>'/pagos','PLANES'=>'/planes',default=>'/gestion/'.$x[0]},'parametro'=>$x[2],'campo'=>$x[3]],array_filter($r,fn($x)=>in_array($x[0],['PAGOS','PLANES'])?Catalogo::accion($usuario->rol,$x[0],'ver'):Catalogo::permitido($usuario->rol,$x[0]))));
 }
}

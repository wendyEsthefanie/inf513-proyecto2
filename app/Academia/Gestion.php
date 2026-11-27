<?php
namespace App\Academia;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Carbon\CarbonImmutable;

class Gestion {
 public function autorizar(Usuario $usuario,string $e,bool $escritura=false):array {abort_unless($usuario->activo && Catalogo::permitido($usuario->rol,$e,$escritura),403);return Catalogo::entidad($e);}
 public function consulta(Usuario $usuario,string $e) {
  $m=$this->autorizar($usuario,$e);$consulta=DB::table($m['tabla']);
  if($usuario->rol==='instructor'){
   if($e==='PERSONAL')$consulta->where('usuario_id',$usuario->id);
   if($e==='ASIGNACIONES')$consulta->where('instructor_id',$usuario->id);
   if(in_array($e,['HORARIOS','ASISTENCIAS','LIQUIDACIONES','EVALUACIONES']))$consulta->whereIn('asignacion_id',DB::table('asignaciones')->where('instructor_id',$usuario->id)->select('id'));
  }return $consulta;
 }
 public function publico($r):array{$a=(array)$r;unset($a['contrasena'],$a['token_recordatorio'],$a['total_consulta']);return $a;}
 public function listar(Usuario $usuario,string $e,string $buscar='',int $pagina=1,array $filtros=[]):array {
  $consulta=$this->consulta($usuario,$e);foreach($filtros as $campo=>$valor)$consulta->where($campo,$valor);$fields=array_intersect(['nombre','correo_electronico','descripcion','estado','etapa','tipo','ci'],array_keys(Catalogo::entidad($e)['campos']));
  if($buscar!=='' && $fields)$consulta->where(function($consulta)use($fields,$buscar){foreach($fields as $f)$consulta->orWhere($f,'ilike','%'.$buscar.'%');});
  $count=clone $consulta;$rows=$consulta->selectRaw('*,count(*) over() as total_consulta')->orderByDesc('id')->offset(($pagina-1)*25)->limit(25)->get();
  return ['filas'=>$rows->map(fn($r)=>$this->publico($r))->all(),'total'=>$rows->first()?(int)$rows->first()->total_consulta:($pagina>1?$count->count():0),'pagina'=>$pagina];
 }
 public function transaccion(callable $f){return DB::transaction(function()use($f){DB::statement('SELECT pg_advisory_xact_lock(16062026)');return $f();});}
 public function exigir(bool $ok,string $mensaje,string $campo='operacion'):void {if(!$ok)throw ValidationException::withMessages([$campo=>$mensaje]);}
 public function registro(Usuario $usuario,string $e,int $id):array {$r=$this->consulta($usuario,$e)->where('id',$id)->first();abort_unless($r,404);return $this->publico($r);}
 // Guardado común de los casos de uso: valida permisos, datos y relaciones antes de persistir.
 public function guardar(Usuario $usuario,string $e,array $datos,?int $id=null,?string $permiso=null):array {
  $m=$this->autorizar($usuario,$e,true);abort_unless(Catalogo::accion($usuario->rol,$e,$permiso??($id?'editar':'crear')),403);abort_unless(count($m['campos']),422,'Este registro se genera mediante una acción.');
  return $this->transaccion(function()use($usuario,$e,$datos,$id,$m){
   $antes=$id?$this->registro($usuario,$e,$id):null;$reglas=array_map(fn($f)=>$f['regla'],$m['campos']);
   $this->exigir(!array_diff(array_keys($datos),array_keys($reglas)),'Hay campos no permitidos.');
   $d=array_merge(array_intersect_key($antes??[],$reglas),$datos);
   if($e==='USUARIOS' && $id && empty($datos['contrasena'])){unset($d['contrasena']);$reglas['contrasena']='sometimes|string|min:10|max:200';}
   foreach($d as $k=>&$v){if(is_string($v)&&$k!=='contrasena')$v=trim($v);if($v==='')$v=null;if(in_array($k,['hora_inicio','hora_fin','entrada','salida'])&&is_string($v))$v=substr($v,0,5);}unset($v);
   if(isset($d['correo_electronico']))$d['correo_electronico']=strtolower($d['correo_electronico']);
   foreach(['correo_electronico','ci','usuario_id','prospecto_id'] as $k){
    $unique=($k==='correo_electronico'&&in_array($e,['USUARIOS','PROSPECTOS','ESTUDIANTES']))||($e==='PERSONAL'&&in_array($k,['ci','usuario_id']))||($e==='ESTUDIANTES'&&$k==='prospecto_id');
    if($unique)$reglas[$k]=[...explode('|',$reglas[$k]),Rule::unique($m['tabla'],$k)->ignore($id)];
   }
   $d=Validator::make($d,$reglas)->validate();$this->validar($usuario,$e,$d,$antes,$id);
   if(isset($d['contrasena']))$d['contrasena']='$2a$'.substr(password_hash($d['contrasena'],PASSWORD_BCRYPT),4);
   $d['fecha_actualizacion']=now();if($id)DB::table($m['tabla'])->where('id',$id)->update($d);else{$d['fecha_creacion']=now();$id=DB::table($m['tabla'])->insertGetId($d);}
   $despues=$this->registro($usuario,$e,$id);$this->historial($usuario,$e,$id,$antes?'actualizar':'registrar',$antes,$despues);return $despues;
  });
 }
 private function validar(Usuario $usuario,string $e,array &$d,?array $a,?int $id):void {
  if(isset($d['inicio'],$d['fin']))$this->exigir($d['fin']>=$d['inicio'],'La fecha final debe ser igual o posterior al inicio.','fin');
  if($e==='USUARIOS'&&$a){
   if($a['rol']==='director'&&$a['activo']&&($d['rol']!=='director'||!$d['activo']))$this->exigir(DB::table('usuarios')->where('rol','director')->where('activo',true)->where('id','<>',$id)->exists(),'Debe permanecer un director activo.','rol');
   if($d['rol']!=='instructor'||!$d['activo'])$this->exigir(!DB::table('asignaciones')->where('instructor_id',$id)->exists(),'El instructor tiene asignaciones; conserva su rol y estado.','rol');
  }
  // CU3 Formación y matrícula: protege cursos, módulos y grupos con registros relacionados.
  if($e==='CURSOS'&&$id&&!$d['activo'])$this->exigir(!DB::table('preinscripciones')->join('grupos','grupos.id','=','preinscripciones.grupo_id')->join('modulos','modulos.id','=','grupos.modulo_id')->where('modulos.curso_id',$id)->where('preinscripciones.estado','<>','cancelada')->exists(),'El curso tiene reservas vigentes.','activo');
  if($e==='MODULOS'&&$a&&DB::table('grupos')->where('modulo_id',$id)->exists())$this->exigir($d['curso_id']==$a['curso_id'],'El módulo con grupos conserva su curso.','curso_id');
  if($e==='GRUPOS'&&$a){
   $this->exigir($d['cupo']>=DB::table('preinscripciones')->where('grupo_id',$id)->where('estado','<>','cancelada')->count(),'El cupo es menor a las reservas vigentes.','cupo');
   if(DB::table('asignaciones')->where('grupo_id',$id)->exists())$this->exigir($d['modulo_id']==$a['modulo_id']&&$d['inicio']==$a['inicio']&&$d['fin']==$a['fin'],'El grupo asignado conserva módulo y fechas.');
   if(DB::table('preinscripciones')->where('grupo_id',$id)->exists())$this->exigir($d['modulo_id']==$a['modulo_id'],'Un grupo con preinscripciones conserva su módulo.');
  }
  if($e==='ESTUDIANTES'&&$a&&DB::table('matriculas')->where('estudiante_id',$id)->exists())$this->exigir($d['prospecto_id']==$a['prospecto_id'],'El estudiante matriculado conserva su prospecto.');
  if($e==='PERSONAL'&&$a&&DB::table('asignaciones')->where('instructor_id',$a['usuario_id'])->exists())$this->exigir($d['usuario_id']==$a['usuario_id'],'El expediente asignado conserva su usuario.');
  if($e==='PREINSCRIPCIONES'){
   if($id)$this->exigir(!DB::table('matriculas')->where('preinscripcion_id',$id)->exists(),'La preinscripción ya fue matriculada.');
   $g=DB::table('grupos')->find($d['grupo_id']);$c=DB::table('modulos')->join('cursos','cursos.id','=','modulos.curso_id')->where('modulos.id',$g->modulo_id)->first(['cursos.activo']);
   $this->exigir($c->activo,'El curso no está activo.');
   $this->exigir(!DB::table('preinscripciones')->where('prospecto_id',$d['prospecto_id'])->where('grupo_id',$d['grupo_id'])->where('id','<>',$id??0)->exists(),'La preinscripción ya existe.');
   if($d['estado']!=='cancelada')$this->exigir(DB::table('preinscripciones')->where('grupo_id',$g->id)->where('estado','<>','cancelada')->where('id','<>',$id??0)->count()<$g->cupo,'No hay cupos disponibles.','grupo_id');
  }
  // CU2 Captación y convenios: controla el avance del prospecto en el embudo CRM.
  if($e==='OPORTUNIDADES'){
   $this->exigir(!DB::table('oportunidades')->where('prospecto_id',$d['prospecto_id'])->where('curso_id',$d['curso_id'])->where('id','<>',$id??0)->exists(),'Esta oportunidad ya existe.');
   if(!$a)$this->exigir($d['etapa']==='nuevo','La oportunidad debe comenzar en nuevo.','etapa');else{
    $this->exigir($d['prospecto_id']==$a['prospecto_id']&&$d['curso_id']==$a['curso_id'],'La oportunidad conserva su curso y prospecto.');
    $this->transicion($a['etapa'],$d['etapa'],['nuevo'=>['contactado','perdido'],'contactado'=>['interesado','perdido'],'interesado'=>['preinscrito','perdido'],'preinscrito'=>['inscrito','perdido'],'perdido'=>['nuevo']]);
   }
   if(in_array($d['etapa'],['preinscrito','inscrito'])){
    $consulta=DB::table('preinscripciones')->join('grupos','grupos.id','=','preinscripciones.grupo_id')->join('modulos','modulos.id','=','grupos.modulo_id')->where('prospecto_id',$d['prospecto_id'])->where('modulos.curso_id',$d['curso_id'])->where('estado','<>','cancelada');
    if($d['etapa']==='inscrito')$consulta->join('matriculas','matriculas.preinscripcion_id','=','preinscripciones.id');$this->exigir($consulta->exists(),'Falta preinscripción o matrícula para esa etapa.');
   }
  }
  // CU4 Trámites institucionales: exige requisitos y respeta el orden de los estados.
  if($e==='TRAMITES'){
   if(!$a)$this->exigir($d['estado']==='solicitado','El trámite comienza en solicitado.');else{
    $this->exigir($d['estudiante_id']==$a['estudiante_id']&&$d['tipo']===$a['tipo'],'El trámite conserva su estudiante y tipo.');
    $this->transicion($a['estado'],$d['estado'],['solicitado'=>['en_revision'],'en_revision'=>['observado','aprobado'],'observado'=>['en_revision'],'aprobado'=>['entregado']]);
   }
   if($d['estado']==='observado')$this->exigir(!empty($d['observaciones']),'Describe los requisitos pendientes.','observaciones');
   if($d['tipo']==='titulacion')$this->exigir(DB::table('matriculas')->where('estudiante_id',$d['estudiante_id'])->exists(),'La titulación requiere matrícula.');
  }
  // CU5 Personal docente: asigna un instructor activo con expediente a un grupo disponible.
  if($e==='ASIGNACIONES'){
   $i=DB::table('usuarios')->find($d['instructor_id']);$this->exigir($i->activo&&$i->rol==='instructor','Selecciona un instructor activo.');
   $this->exigir(DB::table('personal')->where('usuario_id',$i->id)->exists(),'Falta el expediente del instructor.');
   $this->exigir(!DB::table('asignaciones')->where('grupo_id',$d['grupo_id'])->where('id','<>',$id??0)->exists(),'El grupo ya tiene instructor.');
   if($a)$this->exigir($d['instructor_id']==$a['instructor_id']&&$d['grupo_id']==$a['grupo_id'],'La asignación conserva instructor y grupo.');
  }
  // CU6 Asistencia y honorarios: evita cruces de horario y valida las horas trabajadas.
  if($e==='HORARIOS'){
   $this->exigir($d['hora_fin']>$d['hora_inicio'],'La hora final debe ser posterior.','hora_fin');
   if($a)$this->exigir(!DB::table('asistencias')->where('asignacion_id',$a['asignacion_id'])->exists(),'El horario ya tiene asistencias.');
   $as=DB::table('asignaciones')->find($d['asignacion_id']);$gr=DB::table('grupos')->find($as->grupo_id);
   $cruce=DB::table('horarios')->join('asignaciones','asignaciones.id','=','horarios.asignacion_id')->join('grupos','grupos.id','=','asignaciones.grupo_id')->where('asignaciones.instructor_id',$as->instructor_id)->where('dia_semana',$d['dia_semana'])->where('grupos.inicio','<=',$gr->fin)->where('grupos.fin','>=',$gr->inicio)->where('hora_inicio','<',$d['hora_fin'])->where('hora_fin','>',$d['hora_inicio'])->where('horarios.id','<>',$id??0)->exists();$this->exigir(!$cruce,'El instructor tiene un cruce de horarios.');
  }
  if($e==='ASISTENCIAS'){
   $this->exigir(!$a||!$a['liquidacion_id'],'La asistencia liquidada está protegida.');
   $this->exigir($d['salida']>$d['entrada'],'La salida debe ser posterior a la entrada.');
   $as=DB::table('asignaciones')->find($d['asignacion_id']);$g=DB::table('grupos')->find($as->grupo_id);
   $this->exigir($d['fecha']>=$g->inicio&&$d['fecha']<=$g->fin&&$d['fecha']<=now()->toDateString(),'La fecha debe estar dentro del grupo y no ser futura.');
   $this->exigir(!DB::table('liquidaciones')->where('asignacion_id',$as->id)->where('desde','<=',$d['fecha'])->where('hasta','>=',$d['fecha'])->exists(),'Ese período ya fue liquidado.');
   $h=DB::table('horarios')->where('asignacion_id',$as->id)->where('dia_semana',CarbonImmutable::parse($d['fecha'])->dayOfWeekIso)->where('hora_inicio','<',$d['salida'])->where('hora_fin','>',$d['entrada'])->get();$this->exigir($h->count()===1,'Debe corresponder a un único bloque horario.');
   $this->exigir(!DB::table('asistencias')->where('asignacion_id',$as->id)->where('fecha',$d['fecha'])->where('entrada','<',$d['salida'])->where('salida','>',$d['entrada'])->where('id','<>',$id??0)->exists(),'Ya existe asistencia en ese intervalo.');
   $hi=substr($h[0]->hora_inicio,0,5);$hf=substr($h[0]->hora_fin,0,5);$min=fn($v)=>(int)substr($v,0,2)*60+(int)substr($v,3,2);
   $d['minutos']=$min(min($d['salida'],$hf))-$min(max($d['entrada'],$hi));$d['minutos_programados']=$min($hf)-$min($hi);$d['cumple_horario']=$d['entrada']<=$hi&&$d['salida']>=$hf;
  }
  // CU7 Calidad docente: conserva la escala de los criterios y valida las evaluaciones.
  if($e==='CRITERIOS'&&$a&&DB::table('evaluaciones')->where('criterio_id',$id)->exists())$this->exigir((float)$d['peso']==(float)$a['peso']&&(float)$d['puntuacion_max']==(float)$a['puntuacion_max'],'El criterio evaluado conserva peso y escala.');
  if($e==='EVALUACIONES'){$c=DB::table('criterios')->find($d['criterio_id']);$this->exigir($c->activo&&$d['puntuacion']<=$c->puntuacion_max,'Criterio inactivo o puntuación fuera de escala.','puntuacion');$this->exigir($d['fecha']<=now()->toDateString(),'No se permiten evaluaciones futuras.');$d['evaluador_id']=$usuario->id;}
 }
 private function transicion(string $a,string $b,array $pasos):void{$this->exigir($a===$b||in_array($b,$pasos[$a]??[]),'Transición de estado no permitida.');}
 public function eliminar(Usuario $usuario,string $e,int $id):void {abort_unless(Catalogo::accion($usuario->rol,$e,'eliminar'),403);
  $m=$this->autorizar($usuario,$e,true);if($e==='USUARIOS'){$this->guardar($usuario,$e,['activo'=>false],$id,'eliminar');return;}abort_unless(count($m['campos']),422);
  $this->transaccion(function()use($usuario,$e,$id,$m){$a=$this->registro($usuario,$e,$id);
   if($e==='ASISTENCIAS')$this->exigir(!$a['liquidacion_id'],'La asistencia liquidada no se puede eliminar.');
   if($e==='HORARIOS')$this->exigir(!DB::table('asistencias')->where('asignacion_id',$a['asignacion_id'])->exists(),'El horario tiene asistencias.');
   if($e==='TRAMITES')$this->exigir($a['estado']==='solicitado','El trámite ya fue procesado.');
   DB::table($m['tabla'])->where('id',$id)->delete();$this->historial($usuario,$e,$id,'eliminar',$a,null);
  });
 }
 public function accion(Usuario $usuario,string $accion,int $id,?string $desde=null,?string $hasta=null):array {
  $recurso=match($accion){'matricular'=>'PREINSCRIPCIONES','liquidar'=>'ASIGNACIONES','aprobar'=>'LIQUIDACIONES',default=>abort(404)};abort_unless(Catalogo::accion($usuario->rol,$recurso,'ejecutar')&&Catalogo::accion($usuario->rol,$recurso,'ver'),403);
  return $this->transaccion(function()use($usuario,$accion,$id,$desde,$hasta){
   // CU3 Formación y matrícula: convierte la preinscripción confirmada en estudiante y matrícula.
   if($accion==='matricular'){
    $this->autorizar($usuario,'PREINSCRIPCIONES',true);$p=$this->registro($usuario,'PREINSCRIPCIONES',$id);$this->exigir($p['estado']==='confirmada','Confirma primero la preinscripción.');
    $this->exigir(!DB::table('matriculas')->where('preinscripcion_id',$id)->exists(),'Esta preinscripción ya tiene matrícula.');$g=DB::table('grupos')->find($p['grupo_id']);
    $this->exigir(DB::table('matriculas')->join('preinscripciones','preinscripciones.id','=','matriculas.preinscripcion_id')->where('preinscripciones.grupo_id',$g->id)->count()<$g->cupo,'No hay cupos.');
    $pro=DB::table('prospectos')->find($p['prospecto_id']);$est=DB::table('estudiantes')->where('prospecto_id',$pro->id)->first();
    if(!$est)$est=(object)$this->guardar($usuario,'ESTUDIANTES',['nombre'=>$pro->nombre,'correo_electronico'=>$pro->correo_electronico,'telefono'=>$pro->telefono,'prospecto_id'=>$pro->id]);
    $this->exigir(!DB::table('matriculas')->join('preinscripciones','preinscripciones.id','=','matriculas.preinscripcion_id')->where('estudiante_id',$est->id)->where('preinscripciones.grupo_id',$g->id)->exists(),'El estudiante ya está matriculado en ese grupo.');
    $mid=DB::table('matriculas')->insertGetId(['estudiante_id'=>$est->id,'preinscripcion_id'=>$id,'fecha_creacion'=>now(),'fecha_actualizacion'=>now()]);$r=$this->registro($usuario,'MATRICULAS',$mid);$this->historial($usuario,'MATRICULAS',$mid,'inscribir',null,$r);
    $curso=DB::table('modulos')->find($g->modulo_id)->curso_id;$o=DB::table('oportunidades')->where('prospecto_id',$pro->id)->where('curso_id',$curso)->first();if($o){DB::table('oportunidades')->where('id',$o->id)->update(['etapa'=>'inscrito','fecha_actualizacion'=>now()]);$this->historial($usuario,'OPORTUNIDADES',$o->id,'inscribir',(array)$o,$this->registro($usuario,'OPORTUNIDADES',$o->id));}return $r;
   }
   // CU6 Asistencia y honorarios: Dirección aprueba la liquidación de las horas registradas.
   if($accion==='aprobar'){
    abort_unless($usuario->rol==='director',403);$a=$this->registro($usuario,'LIQUIDACIONES',$id);$this->exigir($a['estado']==='pendiente','La liquidación ya fue aprobada.');DB::table('liquidaciones')->where('id',$id)->update(['estado'=>'aprobada','fecha_actualizacion'=>now()]);$r=$this->registro($usuario,'LIQUIDACIONES',$id);$this->historial($usuario,'LIQUIDACIONES',$id,'aprobar',$a,$r);return $r;
   }
   // CU6 Asistencia y honorarios: calcula la liquidación de un período sin duplicarlo.
   abort_unless($accion==='liquidar',404);$this->autorizar($usuario,'ASIGNACIONES',true);
   Validator::make(compact('desde','hasta'),['desde'=>'required|date_format:Y-m-d','hasta'=>'required|date_format:Y-m-d|after_or_equal:desde|before_or_equal:today'])->validate();
   $a=$this->registro($usuario,'ASIGNACIONES',$id);$this->exigir(!DB::table('liquidaciones')->where('asignacion_id',$id)->where('desde','<=',$hasta)->where('hasta','>=',$desde)->exists(),'El período se cruza con otra liquidación.');
   $consulta=DB::table('asistencias')->where('asignacion_id',$id)->whereBetween('fecha',[$desde,$hasta])->whereNull('liquidacion_id');$min=$consulta->sum('minutos');$this->exigir($min>0,'No hay horas por liquidar.');
   $v=DB::selectOne('SELECT round(?::numeric/60,2) AS horas,round(?::numeric*?::numeric/60,2) AS total',[$min,$min,$a['tarifa_hora']]);
   $lid=DB::table('liquidaciones')->insertGetId(['asignacion_id'=>$id,'desde'=>$desde,'hasta'=>$hasta,'horas'=>$v->horas,'tarifa_hora'=>$a['tarifa_hora'],'total'=>$v->total,'estado'=>'pendiente','fecha_creacion'=>now(),'fecha_actualizacion'=>now()]);$consulta->update(['liquidacion_id'=>$lid,'fecha_actualizacion'=>now()]);$r=$this->registro($usuario,'LIQUIDACIONES',$lid);$this->historial($usuario,'LIQUIDACIONES',$lid,'liquidar',null,$r);return $r;
  });
 }
 public function historial(Usuario $usuario,string $e,int $id,string $accion,?array $a,?array $d):void {DB::table('historial')->insert(['usuario_id'=>$usuario->id,'entidad'=>$e,'registro_id'=>$id,'accion'=>$accion,'antes'=>$a?json_encode($this->publico($a)):null,'despues'=>$d?json_encode($this->publico($d)):null,'fecha_creacion'=>now(),'fecha_actualizacion'=>now()]);}
}

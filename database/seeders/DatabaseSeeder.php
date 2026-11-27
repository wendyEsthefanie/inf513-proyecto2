<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Usuario;
use App\Academia\Pagos;
class DatabaseSeeder extends Seeder {
 public function run():void {
  if(!app()->environment('local')||config('database.connections.pgsql.host')!=='127.0.0.1'||config('database.connections.pgsql.database')!=='academia_g16b_local'||!env('ACADEMIA_LOCAL_DEMO',false))throw new \RuntimeException('Los datos de ejemplo solo se permiten en academia_g16b_local.');
  $email=env('ACADEMIA_DIRECTOR_EMAIL');$clave=env('ACADEMIA_DIRECTOR_PASSWORD');
  if(!$email||strlen($clave??'')<10)throw new \RuntimeException('Configura las credenciales locales del director en .env.');
  DB::transaction(function()use($email,$clave){
   DB::statement('SELECT pg_advisory_xact_lock(16062026)');
   if(DB::table('usuarios')->exists()){$this->command?->info('La base ya contiene usuarios; no se reemplazan ni duplican datos.');return;}
   $insertar=fn($tabla,$datos)=>DB::table($tabla)->insertGetId([...$datos,'fecha_creacion'=>now(),'fecha_actualizacion'=>now()]);
   $hash='$2a$'.substr(password_hash($clave,PASSWORD_BCRYPT,['cost'=>10]),4);
   $director=$insertar('usuarios',['nombre'=>'Dirección ICAP local','correo_electronico'=>$email,'contrasena'=>$hash,'rol'=>'director','activo'=>true]);
   $insertar('usuarios',['nombre'=>'Secretaría de demostración','correo_electronico'=>'secretaria@icap.local','contrasena'=>$hash,'rol'=>'secretaria','activo'=>true]);
   $instructor=$insertar('usuarios',['nombre'=>'Docente de demostración','correo_electronico'=>'docente@icap.local','contrasena'=>$hash,'rol'=>'instructor','activo'=>true]);
   $inicio=now()->startOfMonth()->toDateString();$fin=now()->addMonths(2)->endOfMonth()->toDateString();
   $campana=$insertar('campanas',['nombre'=>'Inscripciones de demostración','canal'=>'correo','inicio'=>$inicio,'fin'=>$fin]);
   $convenio=$insertar('convenios',['nombre'=>'Convenio de demostración','institucion'=>'Institución de ejemplo','inicio'=>$inicio,'fin'=>$fin]);
   $prospecto=$insertar('prospectos',['nombre'=>'Ana de demostración','correo_electronico'=>'ana@example.test','telefono'=>'70000000','canal'=>'correo','campana_id'=>$campana,'convenio_id'=>$convenio]);
   $insertar('seguimientos',['prospecto_id'=>$prospecto,'fecha'=>now()->toDateString(),'descripcion'=>'Consulta académica de ejemplo atendida.']);
   $curso=$insertar('cursos',['nombre'=>'Informática básica · ejemplo','descripcion'=>'Curso de demostración para desarrollo local.','costo'=>300,'activo'=>true]);
   $modulo=$insertar('modulos',['curso_id'=>$curso,'nombre'=>'Herramientas digitales','horas'=>20]);
   $grupo=$insertar('grupos',['modulo_id'=>$modulo,'nombre'=>'Grupo de demostración A','inicio'=>$inicio,'fin'=>$fin,'cupo'=>25]);
   $insertar('oportunidades',['prospecto_id'=>$prospecto,'curso_id'=>$curso,'etapa'=>'inscrito']);
   $pre=$insertar('preinscripciones',['prospecto_id'=>$prospecto,'grupo_id'=>$grupo,'estado'=>'confirmada']);
   $estudiante=$insertar('estudiantes',['nombre'=>'Ana de demostración','correo_electronico'=>'ana@example.test','telefono'=>'70000000','prospecto_id'=>$prospecto]);
   $matricula=$insertar('matriculas',['estudiante_id'=>$estudiante,'preinscripcion_id'=>$pre]);
   $tramite=$insertar('tramites',['estudiante_id'=>$estudiante,'tipo'=>'certificado','estado'=>'solicitado','requisitos'=>'Solicitud de ejemplo','observaciones'=>'Datos de demostración local.']);
   $insertar('personal',['usuario_id'=>$instructor,'ci'=>'DEMO-1001','especialidad'=>'Informática','documentos'=>'Expediente de demostración, sin documentos personales.']);
   $asignacion=$insertar('asignaciones',['instructor_id'=>$instructor,'grupo_id'=>$grupo,'tarifa_hora'=>50]);
   $insertar('horarios',['asignacion_id'=>$asignacion,'dia_semana'=>1,'hora_inicio'=>'08:00','hora_fin'=>'10:00']);
   $fecha=now()->startOfWeek()->toDateString();
   $liquidacion=$insertar('liquidaciones',['asignacion_id'=>$asignacion,'desde'=>$fecha,'hasta'=>$fecha,'horas'=>2,'tarifa_hora'=>50,'total'=>100,'estado'=>'pendiente']);
   $insertar('asistencias',['asignacion_id'=>$asignacion,'fecha'=>$fecha,'entrada'=>'08:00','salida'=>'10:00','minutos'=>120,'minutos_programados'=>120,'cumple_horario'=>true,'observaciones'=>'Jornada de ejemplo','liquidacion_id'=>$liquidacion]);
   $criterio=$insertar('criterios',['nombre'=>'Claridad en la enseñanza','peso'=>100,'puntuacion_max'=>5,'activo'=>true]);
   $insertar('evaluaciones',['asignacion_id'=>$asignacion,'criterio_id'=>$criterio,'evaluador_id'=>$director,'fecha'=>$fecha,'puntuacion'=>4,'observaciones'=>'Evaluación de ejemplo.']);
   $insertar('historial',['usuario_id'=>$director,'entidad'=>'CURSOS','registro_id'=>$curso,'accion'=>'CREAR','antes'=>null,'despues'=>json_encode(['nombre'=>'Informática básica · ejemplo'])]);
   $usuario=Usuario::findOrFail($director);$pagos=app(Pagos::class);
   $pagos->crear($usuario,['metodo'=>'qr','monto'=>'150.00','detalle'=>'QR simulado de ejemplo','matricula_id'=>$matricula]);
   $efectivo=$pagos->crear($usuario,['metodo'=>'efectivo','monto'=>'25.00','detalle'=>'Efectivo simulado de ejemplo','tramite_id'=>$tramite]);
   $pagos->confirmar($usuario,$efectivo);
  });
 }
}

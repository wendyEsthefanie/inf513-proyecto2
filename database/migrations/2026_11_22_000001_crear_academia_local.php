<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 private function exigirLocal():void {
  $c=DB::connection()->getConfig();
  $esLocal=in_array($c['host'],['127.0.0.1','localhost'])&&in_array($c['database'],['academia_g16b_local','academia_java_test']);
  $esRender=($c['database']??'')==='inf513_db';
  if(!$esLocal&&!$esRender)throw new RuntimeException('La migración inicial solo se permite en la base local de desarrollo, pruebas o Render. No ejecutar en Tecnoweb.');
 }
 public function up():void {$this->exigirLocal();DB::unprepared(file_get_contents(database_path('schema/academia.sql')));}
 public function down():void {
  $this->exigirLocal();
  // Orden inverso de dependencias; RESTRICT evita borrar tablas ajenas por cascada.
  foreach(['pagos','solicitudes_correo','historial','evaluaciones','asistencias','liquidaciones','horarios','asignaciones','personal','tramites','matriculas','estudiantes','preinscripciones','grupos','modulos','oportunidades','cursos','seguimientos','prospectos','convenios','campanas','criterios','usuarios'] as $tabla)DB::statement('DROP TABLE public.'.$tabla.' RESTRICT');
  DB::statement('DROP FUNCTION IF EXISTS public.proteger_criterio_evaluado()');
 }
};

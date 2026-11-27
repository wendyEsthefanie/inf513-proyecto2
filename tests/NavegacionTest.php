<?php
namespace Tests;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use App\Academia\Catalogo;
use App\Academia\Pagos;
use App\Models\Usuario;
use Inertia\Testing\AssertableInertia as Assert;
class NavegacionTest extends TestCase {
 private bool $transaccion=false;
 private function local():Usuario {
  if(!getenv('ICAP_VALIDAR_BASE_LOCAL'))$this->markTestSkipped('Requiere la base local; las escrituras se revierten.');
  $this->assertSame('127.0.0.1',config('database.connections.pgsql.host'));
  $this->assertSame('academia_g16b_local',config('database.connections.pgsql.database'));
  DB::beginTransaction();$this->transaccion=true;
  return Usuario::where('rol','director')->firstOrFail();
 }
 protected function tearDown():void {if($this->transaccion)DB::rollBack();parent::tearDown();}
 public function test_menu_tiene_ocho_grupos_consistentes_con_estadisticas():void {
  $menu=Catalogo::menu('director');$this->assertCount(8,array_unique(array_column($menu,'caso')));
  $this->assertSame('Estadísticas y auditoría',Catalogo::CASOS[8]);
  $grupos=array_unique(array_column(array_filter($menu,fn($m)=>$m['caso']===3),'grupo'));$this->assertCount(3,$grupos);
  $this->assertNotContains('HISTORIAL',array_column(Catalogo::menu('secretaria'),'entidad'));
 }
 public function test_estudiante_conserva_contexto_y_solo_muestra_sus_tramites_matriculas_y_pagos():void {
  $usuario=$this->local();$this->actingAs($usuario);$e=DB::table('estudiantes')->first();
  $otro=DB::table('estudiantes')->insertGetId(['nombre'=>'Prueba temporal','correo_electronico'=>'nav-'.bin2hex(random_bytes(5)).'@example.test','telefono'=>'70000000']);
  $tramite=DB::table('tramites')->insertGetId(['estudiante_id'=>$otro,'tipo'=>'certificado','estado'=>'solicitado','requisitos'=>'Prueba']);
  app(Pagos::class)->crear($usuario,['metodo'=>'efectivo','monto'=>'1.00','detalle'=>'Se revierte al terminar','tramite_id'=>$tramite]);
  foreach(['MATRICULAS','TRAMITES'] as $entidad){$meta=Catalogo::entidad($entidad);$total=DB::table($meta['tabla'])->where('estudiante_id',$e->id)->count();
   $this->get('/gestion/'.$entidad.'?estudiante_id='.$e->id)->assertOk()->assertInertia(fn(Assert $p)=>$p->where('contexto.filtros.estudiante_id',$e->id)->where('total',$total)->where('filas',fn($filas)=>collect($filas)->every(fn($f)=>(int)$f['estudiante_id']===$e->id)));
  }
  $this->get('/gestion/ESTUDIANTES?id='.$e->id)->assertOk()->assertInertia(fn(Assert $p)=>$p->has('filas',1)->has('relacionados',4));
  $this->get('/pagos?estudiante_id='.$e->id)->assertOk()->assertInertia(fn(Assert $p)=>$p->where('pagos',fn($filas)=>collect($filas)->every(fn($f)=>(int)$f['estudiante_id']===$e->id))->where('conceptos',fn($filas)=>collect($filas)->every(fn($f)=>$f['nombre']===$e->nombre)));
  $this->get('/gestion/TRAMITES?estudiante_id=9999999999')->assertNotFound();
  $this->get('/gestion/TRAMITES?estudiante_id=0')->assertSessionHasErrors('estudiante_id');
 }
 public function test_filtros_no_permiten_al_docente_consultar_asignaciones_ajenas():void {
  $this->local();$asignacion=DB::table('asignaciones')->first();
  $id=DB::table('usuarios')->insertGetId(['nombre'=>'Instructor temporal','correo_electronico'=>'nav-docente-'.bin2hex(random_bytes(5)).'@example.test','contrasena'=>'no-login','rol'=>'instructor','activo'=>true]);
  $this->actingAs(Usuario::findOrFail($id));
  $this->get('/gestion/ASISTENCIAS?asignacion_id='.$asignacion->id)->assertNotFound();
  $this->get('/gestion/ASIGNACIONES?id='.$asignacion->id)->assertNotFound();
  $this->get('/pagos?estudiante_id=1')->assertForbidden();
 }
}

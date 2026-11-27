<?php
namespace Tests;
use Illuminate\Foundation\Testing\TestCase;
use App\Academia\Catalogo;
use App\Academia\Pagos;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
class ProyectoTest extends TestCase {
 public function test_visitante_no_puede_acceder_a_modulos_ni_pagos():void {
  $this->get('/panel')->assertRedirect('/login');$this->get('/pagos')->assertRedirect('/login');$this->get('/gestion/USUARIOS')->assertRedirect('/login');
 }
 public function test_login_carga_sin_necesitar_base_remota():void {
  $this->get('/login')->assertOk()->assertInertia(fn(Assert $p)=>$p->component('Login'));
 }
 public function test_permisos_de_negocio():void {
  $this->assertTrue(Catalogo::permitido('director','USUARIOS',true));
  $this->assertFalse(Catalogo::permitido('secretaria','USUARIOS'));
  $this->assertTrue(Catalogo::permitido('secretaria','PREINSCRIPCIONES',true));
  $this->assertFalse(Catalogo::permitido('secretaria','EVALUACIONES',true));
  $this->assertFalse(Catalogo::permitido('instructor','ESTUDIANTES'));
  $this->assertFalse(Catalogo::permitido('instructor','ASISTENCIAS',true));
  $this->assertTrue(Catalogo::permitido('instructor','ASISTENCIAS'));
 }
 public function test_hash_java_es_compatible_y_no_se_serializa():void {
  $h=password_hash('Prueba123!',PASSWORD_BCRYPT);$usuario=new Usuario;$usuario->setRawAttributes(['contrasena'=>'$2a$'.substr($h,4),'nombre'=>'Prueba']);
  $this->assertTrue(password_verify('Prueba123!',$usuario->getAuthPassword()));$this->assertArrayNotHasKey('contrasena',$usuario->toArray());
 }
 public function test_no_se_publica_vista_previa_fuera_de_local():void {$this->get('/vista-previa')->assertNotFound();}
 public function test_qr_es_svg_de_demostracion():void {
  $svg=app(Pagos::class)->qr('DEMO-1','50.00');$this->assertStringContainsString('<svg',$svg);$this->assertStringNotContainsString('pagofacil',$svg);
 }
 public function test_instructor_no_puede_ver_pagos():void {
  $usuario=new Usuario;$usuario->setRawAttributes(['id'=>1,'nombre'=>'Instructor','rol'=>'instructor','activo'=>true]);$this->actingAs($usuario)->get('/pagos')->assertForbidden();
 }
 public function test_monto_y_metodo_se_validan_antes_de_escribir():void {
  $usuario=new Usuario;$usuario->setRawAttributes(['id'=>1,'nombre'=>'Director','rol'=>'director','activo'=>true]);
  $this->actingAs($usuario)->post('/pagos',['metodo'=>'tarjeta','monto'=>'0.001'])->assertSessionHasErrors(['metodo','monto']);
 }
 public function test_confirmar_efectivo_simulado_sin_transacciones_externas():void {
  // Una base efímera exclusivamente de prueba; no usa las credenciales remotas.
  config(['database.connections.prueba'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'']]);
  DB::setDefaultConnection('prueba');
  DB::statement('CREATE TABLE pagos (pedido_id TEXT PRIMARY KEY,estado TEXT,confirmacion TEXT,fecha_actualizacion TEXT)');
  DB::statement('CREATE TABLE web_pago_metodos (pedido_id TEXT PRIMARY KEY,metodo TEXT,confirmado_por INTEGER,fecha_confirmacion TEXT)');
  DB::statement('CREATE TABLE web_permisos (rol_codigo TEXT,recurso_codigo TEXT,accion TEXT)');
  foreach(['ver','ejecutar'] as $accion)DB::table('web_permisos')->insert(['rol_codigo'=>'director','recurso_codigo'=>'PAGOS','accion'=>$accion]);
  DB::table('pagos')->insert(['pedido_id'=>'TEST','estado'=>'PENDIENTE','confirmacion'=>'PENDIENTE']);DB::table('web_pago_metodos')->insert(['pedido_id'=>'TEST','metodo'=>'efectivo']);
  $usuario=new Usuario;$usuario->setRawAttributes(['id'=>1,'nombre'=>'Director','rol'=>'director','activo'=>true]);
  // El bloqueo PostgreSQL se sustituye solo para esta base de pruebas.
  $this->app->bind(\App\Academia\Gestion::class,fn()=>new class extends \App\Academia\Gestion {public function transaccion(callable $f){return DB::transaction($f);}});
  app(Pagos::class)->confirmar($usuario,'TEST');$this->assertEquals('SIMULADA',DB::table('pagos')->value('confirmacion'));
  $this->assertEquals(1,DB::table('web_pago_metodos')->value('confirmado_por'));
  $this->expectException(\Illuminate\Validation\ValidationException::class);app(Pagos::class)->confirmar($usuario,'TEST');
 }
}

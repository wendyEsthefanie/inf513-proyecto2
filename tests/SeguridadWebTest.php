<?php
namespace Tests;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use App\Academia\Seguridad;
use App\Models\Usuario;
use Inertia\Testing\AssertableInertia as Assert;
class SeguridadWebTest extends TestCase {
 private bool $transaccion=false;
 protected function setUp():void {parent::setUp();if(!getenv('ICAP_VALIDAR_BASE_LOCAL'))$this->markTestSkipped('Pruebas locales de seguridad con rollback obligatorio.');$this->assertSame('127.0.0.1',config('database.connections.pgsql.host'));$this->assertSame('academia_g16b_local',config('database.connections.pgsql.database'));DB::beginTransaction();$this->transaccion=true;config(['seguridad.auditoria'=>true]);}
 protected function tearDown():void {if($this->transaccion)DB::rollBack();parent::tearDown();}
 public function test_visitas_persisten_por_pagina_y_no_cuentan_prefetch_ni_errores():void {
  $antes=(int)DB::table('web_paginas')->where('ruta','/')->value('visitas');
  $this->get('/')->assertOk()->assertInertia(fn(Assert $p)=>$p->where('visitas',$antes+1));
  $this->get('/?origen=prueba')->assertOk();
  $this->assertEquals($antes+2,DB::table('web_paginas')->where('ruta','/')->value('visitas'));
  $this->withHeaders(['Purpose'=>'prefetch'])->get('/')->assertOk();
  $this->assertEquals($antes+2,DB::table('web_paginas')->where('ruta','/')->value('visitas'));
  $this->get('/pagina-inexistente')->assertNotFound();
 }
 public function test_bitacora_registra_login_correcto_fallido_y_cierre_sin_claves():void {
  $email=env('ACADEMIA_DIRECTOR_EMAIL');$clave=env('ACADEMIA_DIRECTOR_PASSWORD');
  $antes=DB::table('web_accesos')->where('tipo','login_fallido')->count();
  $this->post('/login',['correo_electronico'=>$email,'contrasena'=>'ClaveIncorrectaDePrueba'])->assertSessionHasErrors('correo_electronico');
  $this->assertEquals($antes+1,DB::table('web_accesos')->where('tipo','login_fallido')->count());
  $fila=DB::table('web_accesos')->orderByDesc('id')->first();$this->assertSame(hash('sha256',$email),$fila->identificador_hash);$this->assertSame('127.0.0.1',$fila->ip);$this->assertStringNotContainsString('ClaveIncorrectaDePrueba',json_encode($fila));
  $this->post('/login',['correo_electronico'=>$email,'contrasena'=>$clave])->assertRedirect('/panel');$this->assertAuthenticated();
  $this->assertSame('login_exitoso',DB::table('web_accesos')->orderByDesc('id')->value('tipo'));
  $this->post('/logout')->assertRedirect('/login');$this->assertGuest();$this->assertSame('cierre_sesion',DB::table('web_accesos')->orderByDesc('id')->value('tipo'));
 }
 public function test_permisos_de_bd_controlan_menu_y_rutas_y_acciones_por_separado():void {
  $secretaria=Usuario::where('rol','secretaria')->firstOrFail();$this->actingAs($secretaria);$curso=DB::table('cursos')->first();
  DB::table('web_permisos')->where('rol_codigo','secretaria')->where('recurso_codigo','CURSOS')->where('accion','editar')->delete();
  app(Seguridad::class)->limpiar();$this->put('/gestion/CURSOS/'.$curso->id,['nombre'=>'No debe cambiar'])->assertForbidden();
  $this->assertSame($curso->nombre,DB::table('cursos')->where('id',$curso->id)->value('nombre'));
  DB::table('web_menu')->where('recurso_codigo','CURSOS')->update(['titulo'=>'Título temporal desde BD']);
  $this->get('/panel')->assertOk()->assertInertia(fn(Assert $p)=>$p->where('menu',fn($m)=>collect($m)->contains(fn($x)=>$x['entidad']==='CURSOS'&&$x['titulo']==='Título temporal desde BD')));
  DB::table('web_permisos')->where('rol_codigo','secretaria')->where('recurso_codigo','CURSOS')->delete();
  $this->get('/gestion/CURSOS')->assertForbidden();
  $this->get('/panel')->assertOk()->assertInertia(fn(Assert $p)=>$p->where('menu',fn($m)=>!collect($m)->contains('entidad','CURSOS')));
  $this->assertTrue(DB::table('web_accesos')->where('usuario_id',$secretaria->id)->where('tipo','acceso_denegado')->exists());
 }
 public function test_administracion_impide_bloqueo_y_audita_cambios():void {
  $director=Usuario::where('rol','director')->firstOrFail();$this->actingAs($director);
  $cantidad=DB::table('web_permisos')->where('rol_codigo','director')->count();
  $this->put('/permisos',['rol'=>'director','permisos'=>[]])->assertSessionHasErrors('permisos');
  $this->assertEquals($cantidad,DB::table('web_permisos')->where('rol_codigo','director')->count());
  $permisos=DB::table('web_permisos')->where('rol_codigo','secretaria')->get()->map(fn($p)=>['recurso'=>$p->recurso_codigo,'accion'=>$p->accion])->all();
  $this->put('/permisos',['rol'=>'secretaria','permisos'=>$permisos])->assertRedirect();
  $this->assertTrue(DB::table('web_accesos')->where('tipo','permisos_actualizados')->where('usuario_id',$director->id)->exists());
  $this->get('/bitacora')->assertOk()->assertInertia(fn(Assert $p)=>$p->component('Bitacora'));
  $this->actingAs(Usuario::where('rol','instructor')->firstOrFail())->get('/permisos')->assertForbidden();
 }
}

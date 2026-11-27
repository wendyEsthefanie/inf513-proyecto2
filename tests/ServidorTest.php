<?php
namespace Tests;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use App\Academia\Catalogo;
class ServidorTest extends TestCase {
 public function test_servidor_permite_ingreso_y_consulta_de_todos_los_modulos_sin_escrituras():void {
  if(!getenv('ICAP_VALIDAR_SERVIDOR'))$this->markTestSkipped('Consulta remota explícita, dentro de transacción de solo lectura.');
  $this->assertSame('tecnoweb.org.bo',config('database.connections.pgsql.host'));$this->assertSame('db_grupo22sc',config('database.connections.pgsql.database'));
  DB::beginTransaction();DB::statement('SET TRANSACTION READ ONLY');DB::statement("SET LOCAL statement_timeout='15000ms'");
  try {
   $this->post('/login',['correo_electronico'=>env('ACADEMIA_DIRECTOR_EMAIL'),'contrasena'=>env('ACADEMIA_DIRECTOR_PASSWORD')])->assertRedirect('/panel');$this->assertAuthenticated();
   $this->get('/panel')->assertOk()->assertInertia(fn(Assert $p)=>$p->component('Inicio'));
   foreach(Catalogo::todos() as $entidad=>$meta)$this->get('/gestion/'.$entidad)->assertOk()->assertInertia(fn(Assert $p)=>$p->component('Modulo')->where('total',DB::table($meta['tabla'])->count()));
   foreach(['/pagos'=>'Pagos','/planes'=>'Planes','/estadisticas'=>'Estadisticas','/permisos'=>'Permisos','/bitacora'=>'Bitacora','/buscar?q=1'=>'Busqueda'] as $ruta=>$componente)$this->get($ruta)->assertOk()->assertInertia(fn(Assert $p)=>$p->component($componente));
  } finally {DB::rollBack();}
 }
}

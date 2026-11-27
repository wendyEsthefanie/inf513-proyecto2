<?php
namespace Tests;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use App\Academia\Catalogo;
class BaseLocalTest extends TestCase {
 public function test_login_y_modulos_muestran_datos_persistidos_en_la_base_local():void {
  if(!getenv('ICAP_VALIDAR_BASE_LOCAL'))$this->markTestSkipped('Revisión de lectura explícita de la base local con ejemplos.');
  $this->assertSame('127.0.0.1',config('database.connections.pgsql.host'));
  $this->assertSame('academia_g16b_local',config('database.connections.pgsql.database'));
  $this->post('/login',['correo_electronico'=>env('ACADEMIA_DIRECTOR_EMAIL'),'contrasena'=>env('ACADEMIA_DIRECTOR_PASSWORD')])->assertRedirect('/panel');
  $this->assertAuthenticated();
  $this->get('/panel')->assertOk()->assertInertia(fn(Assert $p)=>$p->component('Inicio')->where('indicadores',fn($v)=>collect($v)->contains(fn($i)=>$i['entidad']==='CURSOS'&&(int)$i['cantidad']===DB::table('cursos')->count())));
  foreach(Catalogo::todos() as $entidad=>$meta){
   $this->get('/gestion/'.$entidad)->assertOk()->assertInertia(fn(Assert $p)=>$p->component('Modulo')->where('total',DB::table($meta['tabla'])->count()));
  }
  $this->get('/pagos')->assertOk()->assertInertia(fn(Assert $p)=>$p->component('Pagos')->has('pagos',DB::table('pagos')->count()));
 }
}

<?php
namespace Tests;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use App\Academia\Pagos;
use App\Models\Usuario;
use Symfony\Component\Process\Process;
use Inertia\Testing\AssertableInertia as Assert;

/** Integración real Java/PHP; exige una BD local y desechable, nunca Tecnoweb. */
class InteroperabilidadTest extends TestCase {
 public function test_correo_y_web_comparten_qr_efectivo_y_confirmaciones():void {
  if(!getenv('ICAP_TEST_PG_PORT')||!getenv('CORREO_PROYECTO'))$this->markTestSkipped('Requiere PostgreSQL local de integración y el proyecto correo compilado.');
  $port=(int)getenv('ICAP_TEST_PG_PORT');
  config(['database.connections.pgsql'=>['driver'=>'pgsql','host'=>'127.0.0.1','port'=>$port,'database'=>'academia_java_test','username'=>'academia','password'=>getenv('ICAP_TEST_PG_PASSWORD'),'charset'=>'utf8','prefix'=>'','search_path'=>'public','sslmode'=>'disable']]);
  DB::purge('pgsql');DB::setDefaultConnection('pgsql');
  $this->assertEquals('academia_java_test',DB::selectOne('SELECT current_database() AS nombre')->nombre);
  $this->assertSame(0,\Illuminate\Support\Facades\Artisan::call('migrate',['--force'=>true]));
  $this->assertSame(file_get_contents(database_path('pagos_simulados.sql')),file_get_contents(getenv('CORREO_PROYECTO').'/src/main/resources/pagos_simulados.sql'));
  $cantidad=DB::table('pagos')->count();
  $this->assertSame(0,\Illuminate\Support\Facades\Artisan::call('academia:instalar-pagos-web'));
  $this->assertSame(0,\Illuminate\Support\Facades\Artisan::call('academia:instalar-pagos-web'));
  $this->assertEquals($cantidad,DB::table('pagos')->count());
  $clave=(string)\Illuminate\Support\Str::uuid();
  $correo='interop-'.$clave.'@academia.test';
  $id=DB::table('usuarios')->insertGetId(['nombre'=>'Secretaría integración','correo_electronico'=>$correo,'contrasena'=>'prueba-no-login','rol'=>'secretaria','activo'=>true]);
  $est=DB::table('estudiantes')->insertGetId(['nombre'=>'Estudiante integración','correo_electronico'=>'est-'.$correo,'telefono'=>'70000000']);
  $tramite=DB::table('tramites')->insertGetId(['estudiante_id'=>$est,'tipo'=>'certificado','estado'=>'solicitado','requisitos'=>'Prueba local']);
  $usuario=Usuario::findOrFail($id);$servicio=app(Pagos::class);
  $ejecutar=function(string $asunto)use($port,$correo){
   $proceso=new Process(['java','-cp','target/classes:target/dependency/*','org.academia.correo.ServicioEmail','--execute',$asunto,$correo,(string)\Illuminate\Support\Str::uuid()],getenv('CORREO_PROYECTO'),['DB_URL'=>"jdbc:postgresql://127.0.0.1:{$port}/academia_java_test",'DB_USERNAME'=>'academia','DB_PASSWORD'=>getenv('ICAP_TEST_PG_PASSWORD'),'ACADEMIA_DIRECTOR_EMAIL'=>'director-integracion@academia.test','ACADEMIA_DIRECTOR_PASSWORD'=>'ClaveSoloPruebas123']);
   $proceso->setTimeout(20);$proceso->mustRun();
   $html=$proceso->getOutput();$this->assertStringNotContainsString('data-resultado="error"',$html);return $html;
  };
  foreach(['qr','efectivo'] as $metodo){
   $pedido='CORREO-'.$metodo.'-'.$clave;
   $ejecutar("pago generar [{$metodo};{$pedido};50.00;Integracion;tramite;{$tramite}]");
   $p=DB::table('pagos')->where('pedido_id',$pedido)->first();
   $this->assertEquals($est,$p->estudiante_id);$this->assertEquals('est-'.$correo,$p->correo_electronico);
   $this->actingAs($usuario)->get('/pagos')->assertOk()->assertInertia(fn(Assert $r)=>$r->component('Pagos')->where('pagos',fn($rows)=>collect($rows)->contains('pedido_id',$pedido)));
   $this->actingAs($usuario)->post('/pagos/'.$pedido.'/confirmar')->assertRedirect();
   $this->assertEquals('SIMULADA',DB::table('pagos')->where('pedido_id',$pedido)->value('confirmacion'));
   $this->assertStringContainsString('SIMULADA',$ejecutar("pago ver [{$pedido}]"));
   $nuevo=$servicio->crear($usuario,['metodo'=>$metodo,'monto'=>'25.00','detalle'=>'Desde web','tramite_id'=>$tramite]);
   $this->assertStringContainsString('25.00',$ejecutar("pago ver [{$nuevo}]"));
   $ejecutar("pago confirmar [{$nuevo}]");
   $this->assertEquals('SIMULADA',DB::table('pagos')->where('pedido_id',$nuevo)->value('confirmacion'));
   $this->assertEquals($id,DB::table('web_pago_metodos')->where('pedido_id',$nuevo)->value('confirmado_por'));
   $this->actingAs($usuario)->post('/pagos/'.$nuevo.'/confirmar')->assertSessionHasErrors('pago');
  }
  $plan=app(\App\Academia\Planes::class)->crear($usuario,['total'=>'10.00','cuotas'=>3,'primer_vencimiento'=>'2027-01-31','metodo'=>'qr','tramite_id'=>$tramite]);
  $cuota=DB::table('web_cuotas')->where('plan_id',$plan)->orderBy('numero')->first();
  $ejecutar("pago confirmar [{$cuota->pedido_id}]");
  $this->actingAs($usuario)->get('/planes')->assertOk()->assertInertia(fn(Assert $r)=>$r->where('planes.data',fn($filas)=>collect($filas)->contains(fn($p)=>$p['id']===$plan&&$p['abonado']==='3.34'&&$p['saldo']==='6.66')));

 }
}

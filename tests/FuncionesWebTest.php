<?php
namespace Tests;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use App\Models\Usuario;
use App\Academia\Planes;
use App\Academia\Pagos;
use Inertia\Testing\AssertableInertia as Assert;
class FuncionesWebTest extends TestCase {
 private bool $transaccion=false;
 protected function setUp():void {parent::setUp();if(!getenv('ICAP_VALIDAR_BASE_LOCAL'))$this->markTestSkipped('Requiere PostgreSQL local; todas las escrituras se revierten.');$this->assertSame('127.0.0.1',config('database.connections.pgsql.host'));$this->assertSame('academia_g16b_local',config('database.connections.pgsql.database'));DB::beginTransaction();$this->transaccion=true;$this->actingAs(Usuario::where('rol','director')->firstOrFail());}
 protected function tearDown():void {if($this->transaccion)DB::rollBack();parent::tearDown();}
 public function test_busqueda_global_filtra_por_permiso_y_no_expone_claves():void {
  $estudiante=DB::table('estudiantes')->first();
  $this->get('/buscar?q='.urlencode($estudiante->nombre))->assertOk()->assertInertia(fn(Assert $p)=>$p->component('Busqueda')->where('resultados',fn($g)=>collect($g)->contains('entidad','ESTUDIANTES')));
  $this->get('/buscar?q=a')->assertSessionHasErrors('q');
  $id=DB::table('usuarios')->insertGetId(['nombre'=>'Instructor restringido','correo_electronico'=>'restriccion@example.test','contrasena'=>'NuncaExponerEstaClave','rol'=>'instructor','activo'=>true]);$this->actingAs(Usuario::findOrFail($id));
  $this->get('/buscar?q=1')->assertOk()->assertInertia(fn(Assert $p)=>$p->where('resultados',fn($g)=>!collect($g)->contains('entidad','USUARIOS')&&!collect($g)->contains('entidad','ASIGNACIONES')));
  $this->get('/estadisticas')->assertOk()->assertInertia(fn(Assert $p)=>$p->where('datos.pagos',null)->where('datos.accesos',null)->where('datos.negocio',fn($d)=>collect($d)->filter(fn($x)=>in_array($x['etiqueta'],['Asignaciones','Asistencia docente','Evaluaciones']))->every(fn($x)=>$x['valor']===0)));
  $this->get('/planes')->assertForbidden();
 }
 public function test_cuotas_suman_centavos_y_confirmacion_se_refleja_en_saldo():void {
  $usuario=auth()->user();$tramite=DB::table('tramites')->first();$id=app(Planes::class)->crear($usuario,['total'=>'100.00','cuotas'=>3,'primer_vencimiento'=>'2027-01-31','metodo'=>'qr','tramite_id'=>$tramite->id]);
  DB::statement('SET CONSTRAINTS ALL IMMEDIATE');DB::statement('SET CONSTRAINTS ALL DEFERRED');
  $cuotas=DB::table('web_cuotas as c')->join('pagos as p','p.pedido_id','=','c.pedido_id')->where('plan_id',$id)->orderBy('numero')->get();
  $this->assertSame(['33.34','33.33','33.33'],$cuotas->pluck('monto')->all());$this->assertSame(['2027-01-31','2027-02-28','2027-03-31'],$cuotas->pluck('vencimiento')->all());
  app(Pagos::class)->confirmar($usuario,$cuotas[0]->pedido_id);
  $this->get('/planes')->assertOk()->assertInertia(fn(Assert $p)=>$p->where('planes.data',fn($rows)=>collect($rows)->contains(fn($r)=>$r['id']===$id&&$r['abonado']==='33.34'&&$r['saldo']==='66.66')));
  $this->post('/pagos/'.$cuotas[0]->pedido_id.'/confirmar')->assertSessionHasErrors('pago');
 }
 public function test_metodos_son_personales_y_no_se_usan_inactivos():void {
  $this->post('/pagos/metodos',['tipo'=>'qr','alias'=>'Prueba personal'])->assertRedirect();$m=DB::table('web_metodos_usuario')->where('alias','Prueba personal')->first();$this->assertEquals(auth()->id(),$m->usuario_id);
  $otro=Usuario::where('rol','secretaria')->firstOrFail();$this->actingAs($otro);$this->put('/pagos/metodos/'.$m->id,['activo'=>false])->assertNotFound();
  $tramite=DB::table('tramites')->first();$d=['metodo'=>'qr','monto'=>'1.00','tramite_id'=>$tramite->id,'metodo_usuario_id'=>$m->id];$this->post('/pagos',$d)->assertSessionHasErrors('metodo_usuario_id');
  $this->actingAs(Usuario::findOrFail($m->usuario_id));$this->put('/pagos/metodos/'.$m->id,['activo'=>false])->assertRedirect();$this->post('/pagos',$d)->assertSessionHasErrors('metodo_usuario_id');
 }
 public function test_validaciones_del_servidor_son_en_espanol_y_no_dejan_planes_incompletos():void {
  $antes=DB::table('web_planes')->count();$this->post('/planes',['total'=>'10','cuotas'=>1,'primer_vencimiento'=>'incorrecto','metodo'=>'tarjeta'])->assertSessionHasErrors(['cuotas','primer_vencimiento','metodo']);$this->assertSame($antes,DB::table('web_planes')->count());
  $this->post('/planes',['total'=>'10.00','cuotas'=>2,'primer_vencimiento'=>'2027-01-31','metodo'=>'efectivo','tramite_id'=>DB::table('tramites')->value('id')])->assertRedirect()->assertSessionHasNoErrors();$this->assertSame($antes+1,DB::table('web_planes')->count());DB::statement('SET CONSTRAINTS ALL IMMEDIATE');DB::statement('SET CONSTRAINTS ALL DEFERRED');
  $this->post('/pagos/metodos',['tipo'=>'qr','alias'=>''])->assertSessionHasErrors(['alias'=>'El campo nombre es obligatorio.']);
  $this->get('/estadisticas?desde=2027-01-01&hasta=2026-01-01')->assertSessionHasErrors('desde');
 }
 public function test_base_de_datos_protege_importes_y_conceptos_de_las_cuotas():void {
  $id=app(Planes::class)->crear(auth()->user(),['total'=>'2.00','cuotas'=>2,'primer_vencimiento'=>'2027-01-01','metodo'=>'efectivo','tramite_id'=>DB::table('tramites')->value('id')]);DB::statement('SET CONSTRAINTS ALL IMMEDIATE');DB::statement('SET CONSTRAINTS ALL DEFERRED');$pedido=DB::table('web_cuotas')->where('plan_id',$id)->value('pedido_id');
  DB::statement('SAVEPOINT importe');try{DB::table('pagos')->where('pedido_id',$pedido)->update(['monto'=>'9.00']);$this->fail('Debe conservar el importe pactado.');}catch(\Illuminate\Database\QueryException $e){$this->assertSame('23514',(string)$e->getCode());}finally{DB::statement('ROLLBACK TO SAVEPOINT importe');}
 }
}

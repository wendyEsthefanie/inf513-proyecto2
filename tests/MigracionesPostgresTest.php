<?php
namespace Tests;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Database\QueryException;
class MigracionesPostgresTest extends TestCase {
 public function test_migraciones_reversibles_relacionadas_y_sin_tablas_duplicadas():void {
  if(!getenv('ICAP_TEST_MIGRACIONES_PORT'))$this->markTestSkipped('Requiere academia_java_test local desechable.');
  config(['database.connections.pgsql'=>['driver'=>'pgsql','host'=>'127.0.0.1','port'=>(int)getenv('ICAP_TEST_MIGRACIONES_PORT'),'database'=>'academia_java_test','username'=>'academia','password'=>getenv('ICAP_TEST_PG_PASSWORD'),'charset'=>'utf8','prefix'=>'','search_path'=>'public','sslmode'=>'disable']]);
  DB::purge('pgsql');DB::setDefaultConnection('pgsql');
  $this->assertSame('academia_java_test',DB::selectOne('SELECT current_database() AS nombre')->nombre);
  $this->assertSame(0,Artisan::call('migrate',['--force'=>true]));
  $this->assertCount(5,app('migration.repository')->getRan());
  $this->assertSame(0,Artisan::call('academia:verificar-relaciones'));$this->assertStringContainsString('35 tablas · 47 claves foráneas',Artisan::output());
  $this->assertNull(DB::selectOne("SELECT to_regclass('public.migrations') AS nombre")->nombre);
  DB::beginTransaction();
  try {DB::table('modulos')->insert(['curso_id'=>99999999,'nombre'=>'Inválido','horas'=>10]);$this->fail('La FK debe rechazar el curso inexistente.');}
  catch(QueryException $e){$this->assertSame('23503',(string)$e->getCode());}
  finally {DB::rollBack();}
  $this->assertSame(0,Artisan::call('migrate:rollback',['--force'=>true]));
  $this->assertSame([],app('migration.repository')->getRan());
  $this->assertNull(DB::selectOne("SELECT to_regclass('public.usuarios') AS nombre")->nombre);
  $this->assertSame(0,Artisan::call('migrate',['--force'=>true]));
  $this->assertSame(0,Artisan::call('migrate',['--force'=>true]));
  $this->assertSame(0,Artisan::call('academia:verificar-relaciones'));
 }
}

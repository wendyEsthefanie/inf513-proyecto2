<?php
namespace Tests;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
class ConexionTest extends TestCase {
 public function test_saturacion_de_postgres_muestra_indisponibilidad_sin_consultar_otra_vez():void {
  config(['seguridad.auditoria'=>false]);
  Route::middleware('web')->get('/prueba-conexion',function(){throw new \PDOException('SQLSTATE[53300]: too many connections',53300);});
  $this->get('/prueba-conexion')->assertStatus(503)->assertInertia(fn(Assert $p)=>$p->component('Conexion')->where('usuario',null));
 }
 public function test_fallo_pdo_de_conexion_muestra_indisponibilidad():void {
  config(['seguridad.auditoria'=>false]);
  Route::middleware('web')->get('/prueba-conexion',function(){throw new \PDOException('SQLSTATE[08006]: connection unavailable',7);});
  $this->get('/prueba-conexion')->assertStatus(503)->assertInertia(fn(Assert $p)=>$p->component('Conexion')->where('usuario',null));
 }
}

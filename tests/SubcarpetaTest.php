<?php
namespace Tests;
use Illuminate\Foundation\Testing\TestCase;
use Inertia\Testing\AssertableInertia as Assert;
class SubcarpetaTest extends TestCase {
 public function test_portada_y_acceso_conservan_prefijo_institucional():void {
  $base='/inf513/grupo22sc';
  $this->withServerVariables(['SCRIPT_NAME'=>$base.'/index.php','PHP_SELF'=>$base.'/index.php','SCRIPT_FILENAME'=>public_path('index.php')]);
  $this->get('http://localhost'.$base.'/?verificacion=1')->assertOk()->assertInertia(fn(Assert $p)=>$p->component('Institucion')->where('base_url',$base));
  $respuesta=$this->get('http://localhost'.$base.'/panel');$respuesta->assertStatus(302);$this->assertSame($base.'/login',parse_url($respuesta->headers->get('Location'),PHP_URL_PATH));
  $respuesta=$this->get('http://localhost'.$base.'/institucion');$respuesta->assertStatus(301);$this->assertSame($base,rtrim(parse_url($respuesta->headers->get('Location'),PHP_URL_PATH),'/'));
 }
}

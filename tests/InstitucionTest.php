<?php
namespace Tests;
use Illuminate\Foundation\Testing\TestCase;
use Inertia\Testing\AssertableInertia as Assert;
class InstitucionTest extends TestCase {
 public function test_informacion_institucional_es_publica_y_las_imagenes_son_locales():void {
  $this->get('/institucion')->assertRedirect('/');
  $this->get('/')->assertOk()->assertInertia(fn(Assert $p)=>$p->component('Institucion')->where('institucion.whatsapp','74617613')->has('institucion.programas',3)->has('institucion.convocatorias',2)->where('institucion.convocatorias.0.inicio','2026-08-15'));
  $info=config('institucion');
  foreach([$info['portada'],...$info['actividades']] as $asset){
   $this->assertStringStartsWith('/images/icap/',$asset['imagen']);
   $this->assertFileExists(public_path($asset['imagen']));
   $this->assertNotFalse(getimagesize(public_path($asset['imagen'])));
  }
 }
}

<?php
namespace Tests;
use Illuminate\Foundation\Testing\TestCase;
use App\Models\Usuario;
use Inertia\Testing\AssertableInertia as Assert;
class PortalPublicoTest extends TestCase {
 public function test_portada_es_publica_y_alias_conserva_enlaces_anteriores():void {
  $this->get('/')->assertOk()->assertInertia(fn(Assert $p)=>$p->component('Institucion'));
  $this->get('/institucion')->assertStatus(301)->assertRedirect('/');
  $this->get('/panel')->assertRedirect('/login');
 }
 public function test_personal_autenticado_va_al_panel_al_abrir_login():void {
  $usuario=new Usuario();$usuario->id=1;$usuario->nombre='Personal de prueba';$usuario->rol='director';$usuario->activo=true;
  $this->actingAs($usuario)->get('/login')->assertRedirect('/panel');
 }
}

<?php
namespace App\Academia;
class Catalogo {
 // Los ocho casos de uso agrupan las operaciones del menú del sistema.
 public const CASOS=[1=>'Usuarios y acceso',2=>'Captación y convenios',3=>'Formación y matrícula',4=>'Trámites institucionales',5=>'Personal docente',6=>'Asistencia y honorarios',7=>'Calidad docente',8=>'Estadísticas y auditoría'];
 public static function todos():array{return json_decode(file_get_contents(config_path('catalogo.json')),true);}
 public static function entidad(string $e):array{abort_unless(isset(self::todos()[$e]),404);return self::todos()[$e];}
 public static function permitido(string $rol,string $e,bool $escritura=false):bool {
  if(!$escritura)return app(Seguridad::class)->permite($rol,$e,'ver');
  foreach(['crear','editar','eliminar','ejecutar'] as $accion)if(app(Seguridad::class)->permite($rol,$e,$accion))return true;return false;
 }
 public static function accion(string $rol,string $e,string $accion):bool{return app(Seguridad::class)->permite($rol,$e,$accion);}

 public static function menu(string $rol):array {
  return app(Seguridad::class)->menu($rol);
 }
}

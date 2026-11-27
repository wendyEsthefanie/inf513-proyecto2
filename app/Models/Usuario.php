<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
class Usuario extends Authenticatable {
 protected $table='usuarios';
 protected $hidden=['contrasena','token_recordatorio'];
 protected $guarded=['id'];
 public const CREATED_AT='fecha_creacion'; public const UPDATED_AT='fecha_actualizacion';
 protected function casts():array{return ['activo'=>'boolean'];}
 public function getAuthPasswordName():string{return 'contrasena';}
 public function getAuthPassword():string { $h=(string)$this->contrasena;return str_starts_with($h,'$2a$')?'$2y$'.substr($h,4):$h; }
 public function getRememberTokenName():string{return 'token_recordatorio';}
}

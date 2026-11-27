<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use App\Academia\Catalogo;
use App\Academia\Navegacion;
return new class extends Migration {
 public function up():void {
  DB::unprepared(<<<'SQL'
CREATE TABLE web_roles (codigo varchar(20) PRIMARY KEY,nombre varchar(80) NOT NULL);
CREATE TABLE web_modulos (id smallint PRIMARY KEY,nombre varchar(100) NOT NULL);
CREATE TABLE web_recursos (codigo varchar(40) PRIMARY KEY,modulo_id smallint NOT NULL REFERENCES web_modulos(id) ON DELETE RESTRICT,titulo varchar(100) NOT NULL,acciones json NOT NULL);
CREATE TABLE web_permisos (rol_codigo varchar(20) NOT NULL REFERENCES web_roles(codigo) ON DELETE RESTRICT,recurso_codigo varchar(40) NOT NULL REFERENCES web_recursos(codigo) ON DELETE RESTRICT,accion varchar(20) NOT NULL CHECK(accion IN ('ver','crear','editar','eliminar','ejecutar')),PRIMARY KEY(rol_codigo,recurso_codigo,accion));
CREATE TABLE web_menu (id bigserial PRIMARY KEY,recurso_codigo varchar(40) UNIQUE NOT NULL REFERENCES web_recursos(codigo) ON DELETE RESTRICT,titulo varchar(100) NOT NULL,grupo varchar(80) NOT NULL DEFAULT '',url varchar(160) NOT NULL,orden integer NOT NULL,activo boolean NOT NULL DEFAULT true);
CREATE TABLE web_paginas (id bigserial PRIMARY KEY,recurso_codigo varchar(40) NOT NULL REFERENCES web_recursos(codigo) ON DELETE RESTRICT,ruta varchar(160) UNIQUE NOT NULL,titulo varchar(100) NOT NULL,visitas bigint NOT NULL DEFAULT 0 CHECK(visitas>=0));
CREATE TABLE web_accesos (id bigserial PRIMARY KEY,pagina_id bigint NOT NULL REFERENCES web_paginas(id) ON DELETE RESTRICT,usuario_id bigint REFERENCES usuarios(id) ON DELETE RESTRICT,tipo varchar(40) NOT NULL,ip varchar(45),resultado smallint NOT NULL,identificador_hash varchar(64),detalle json,fecha timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP);
CREATE INDEX web_accesos_fecha ON web_accesos(fecha);
CREATE INDEX web_accesos_pagina_fecha ON web_accesos(pagina_id,fecha);
CREATE INDEX web_accesos_usuario ON web_accesos(usuario_id);
SQL);
  foreach(['director'=>'Dirección / Administración','secretaria'=>'Secretaría','instructor'=>'Instructor'] as $codigo=>$nombre)DB::table('web_roles')->insert(compact('codigo','nombre'));
  DB::statement('ALTER TABLE usuarios ADD CONSTRAINT usuarios_rol_web_relacion FOREIGN KEY(rol) REFERENCES web_roles(codigo) ON DELETE RESTRICT');
  foreach(Catalogo::CASOS as $id=>$nombre)DB::table('web_modulos')->insert(compact('id','nombre'));
  $recursos=[];$orden=0;
  foreach(Catalogo::todos() as $codigo=>$meta){
   $acciones=['ver'];if(count($meta['campos']))$acciones=[...$acciones,'crear','editar','eliminar'];if(in_array($codigo,['PREINSCRIPCIONES','ASIGNACIONES','LIQUIDACIONES']))$acciones[]='ejecutar';
   $recursos[$codigo]=['titulo'=>$meta['titulo'],'modulo_id'=>$meta['caso'],'acciones'=>$acciones,'url'=>'/gestion/'.$codigo,'grupo'=>Navegacion::grupo($codigo),'menu'=>true];
  }
  foreach(['INICIO'=>['Panel de inicio',1,['ver'],'/',false],'PAGOS'=>['Pagos',4,['ver','crear','ejecutar'],'/pagos',true],'PERMISOS'=>['Permisos y menú',1,['ver','editar'],'/permisos',true],'BITACORA'=>['Bitácora de accesos',8,['ver'],'/bitacora',true],'INSTITUCION'=>['Nuestro instituto',1,[],'/institucion',false],'ACCESO'=>['Inicio de sesión',1,[],'/login',false]] as $codigo=>$r)$recursos[$codigo]=['titulo'=>$r[0],'modulo_id'=>$r[1],'acciones'=>$r[2],'url'=>$r[3],'menu'=>$r[4],'grupo'=>''];
  foreach($recursos as $codigo=>$r){
   DB::table('web_recursos')->insert(['codigo'=>$codigo,'modulo_id'=>$r['modulo_id'],'titulo'=>$r['titulo'],'acciones'=>json_encode($r['acciones'])]);
   DB::table('web_paginas')->insert(['recurso_codigo'=>$codigo,'ruta'=>$r['url'],'titulo'=>$r['titulo']]);
   if($r['menu'])DB::table('web_menu')->insert(['recurso_codigo'=>$codigo,'titulo'=>$r['titulo'],'grupo'=>$r['grupo'],'url'=>$r['url'],'orden'=>++$orden]);
   foreach(['director','secretaria','instructor'] as $rol)foreach($r['acciones'] as $accion){
    $permitir=$rol==='director';
    if($rol==='secretaria')$permitir=$codigo==='INICIO'||($codigo==='PAGOS')||(isset(Catalogo::todos()[$codigo])&&$codigo!=='HISTORIAL'&&$r['modulo_id']!==1&&($accion==='ver'||in_array($r['modulo_id'],[2,3,4,5,6]))&& !($codigo==='LIQUIDACIONES'&&$accion==='ejecutar'));
    if($rol==='instructor')$permitir=$accion==='ver'&&in_array($codigo,['INICIO','CURSOS','MODULOS','GRUPOS','PERSONAL','ASIGNACIONES','HORARIOS','ASISTENCIAS','LIQUIDACIONES','CRITERIOS','EVALUACIONES']);
    if($permitir)DB::table('web_permisos')->insert(['rol_codigo'=>$rol,'recurso_codigo'=>$codigo,'accion'=>$accion]);
   }
  }
 }
 public function down():void {
  foreach(['web_accesos','web_paginas','web_menu','web_permisos','web_recursos','web_modulos'] as $t)DB::statement('DROP TABLE '.$t.' RESTRICT');
  DB::statement('ALTER TABLE usuarios DROP CONSTRAINT usuarios_rol_web_relacion');DB::statement('DROP TABLE web_roles RESTRICT');
 }
};

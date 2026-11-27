<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up():void {
  DB::unprepared(<<<'SQL'
CREATE TABLE web_metodos_usuario (id bigserial PRIMARY KEY,usuario_id bigint NOT NULL REFERENCES usuarios(id) ON DELETE RESTRICT,tipo varchar(10) NOT NULL CHECK(tipo IN ('qr','efectivo')),alias varchar(80) NOT NULL,activo boolean NOT NULL DEFAULT true,UNIQUE(usuario_id,tipo,alias));
ALTER TABLE web_pago_metodos ADD COLUMN metodo_usuario_id bigint REFERENCES web_metodos_usuario(id) ON DELETE RESTRICT;
CREATE TABLE web_planes (id bigserial PRIMARY KEY,usuario_id bigint NOT NULL REFERENCES usuarios(id) ON DELETE RESTRICT,estudiante_id bigint NOT NULL REFERENCES estudiantes(id) ON DELETE RESTRICT,matricula_id bigint,tramite_id bigint,total numeric(12,2) NOT NULL CHECK(total>0),numero_cuotas integer NOT NULL CHECK(numero_cuotas BETWEEN 2 AND 24),detalle varchar(150),fecha_creacion timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,CHECK(num_nonnulls(matricula_id,tramite_id)=1),CHECK(total*100>=numero_cuotas),FOREIGN KEY(matricula_id,estudiante_id) REFERENCES matriculas(id,estudiante_id) ON DELETE RESTRICT,FOREIGN KEY(tramite_id,estudiante_id) REFERENCES tramites(id,estudiante_id) ON DELETE RESTRICT);
CREATE TABLE web_cuotas (id bigserial PRIMARY KEY,plan_id bigint NOT NULL REFERENCES web_planes(id) ON DELETE RESTRICT,pedido_id varchar(120) UNIQUE NOT NULL REFERENCES pagos(pedido_id) ON DELETE RESTRICT,numero integer NOT NULL CHECK(numero BETWEEN 1 AND 24),vencimiento date NOT NULL,UNIQUE(plan_id,numero));
CREATE OR REPLACE FUNCTION web_validar_plan() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE identificador bigint; cabecera record; resumen record;
BEGIN
 IF TG_TABLE_NAME='web_planes' THEN identificador:=COALESCE(NEW.id,OLD.id);
 ELSE
  IF TG_OP='UPDATE' AND NEW.plan_id<>OLD.plan_id THEN RAISE EXCEPTION 'No se trasladan cuotas entre planes' USING ERRCODE='23514'; END IF;
  identificador:=COALESCE(NEW.plan_id,OLD.plan_id);
 END IF;
 SELECT * INTO cabecera FROM web_planes WHERE id=identificador;
 IF NOT FOUND THEN RETURN NULL; END IF;
 SELECT count(*) AS cantidad,COALESCE(sum(p.monto),0) AS importe,bool_and(c.numero<=cabecera.numero_cuotas AND p.estudiante_id=cabecera.estudiante_id AND p.matricula_id IS NOT DISTINCT FROM cabecera.matricula_id AND p.tramite_id IS NOT DISTINCT FROM cabecera.tramite_id) AS coherente INTO resumen FROM web_cuotas c JOIN pagos p ON p.pedido_id=c.pedido_id WHERE c.plan_id=identificador;
 IF resumen.cantidad<>cabecera.numero_cuotas OR resumen.importe<>cabecera.total OR NOT COALESCE(resumen.coherente,false) THEN RAISE EXCEPTION 'Las cuotas deben completar el total y pertenecer al mismo concepto del plan' USING ERRCODE='23514'; END IF;
 RETURN NULL;
END $$;
CREATE CONSTRAINT TRIGGER web_plan_cuotas_coherentes AFTER INSERT OR UPDATE ON web_planes DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION web_validar_plan();
CREATE CONSTRAINT TRIGGER web_cuotas_importes_coherentes AFTER INSERT OR UPDATE OR DELETE ON web_cuotas DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION web_validar_plan();
CREATE OR REPLACE FUNCTION web_proteger_pago_cuota() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
 IF EXISTS(SELECT 1 FROM web_cuotas WHERE pedido_id=OLD.pedido_id) AND (NEW.monto IS DISTINCT FROM OLD.monto OR NEW.estudiante_id IS DISTINCT FROM OLD.estudiante_id OR NEW.matricula_id IS DISTINCT FROM OLD.matricula_id OR NEW.tramite_id IS DISTINCT FROM OLD.tramite_id) THEN RAISE EXCEPTION 'Un pago asociado a una cuota conserva importe y concepto' USING ERRCODE='23514'; END IF;
 RETURN NEW;
END $$;
CREATE TRIGGER web_pago_cuota_protegido BEFORE UPDATE OF monto,estudiante_id,matricula_id,tramite_id ON pagos FOR EACH ROW EXECUTE FUNCTION web_proteger_pago_cuota();
SQL);
  foreach(DB::table('usuarios')->get(['id']) as $usuario)foreach(['qr'=>'QR simulado','efectivo'=>'Efectivo simulado'] as $tipo=>$alias)DB::table('web_metodos_usuario')->insert(['usuario_id'=>$usuario->id,'tipo'=>$tipo,'alias'=>$alias]);
  foreach(['BUSQUEDA'=>['Búsqueda global',1,['ver'],'/buscar',false],'ESTADISTICAS'=>['Estadísticas',8,['ver'],'/estadisticas',true],'PLANES'=>['Planes de pago',4,['ver','crear'],'/planes',true]] as $codigo=>$r){
   DB::table('web_recursos')->insert(['codigo'=>$codigo,'modulo_id'=>$r[1],'titulo'=>$r[0],'acciones'=>json_encode($r[2])]);
   DB::table('web_paginas')->insert(['recurso_codigo'=>$codigo,'ruta'=>$r[3],'titulo'=>$r[0]]);
   if($r[4])DB::table('web_menu')->insert(['recurso_codigo'=>$codigo,'titulo'=>$r[0],'grupo'=>$codigo==='PLANES'?'Pagos y cuotas':'','url'=>$r[3],'orden'=>(int)DB::table('web_menu')->max('orden')+1]);
   foreach(['director','secretaria','instructor'] as $rol){if($codigo==='PLANES'&&$rol==='instructor')continue;foreach($r[2] as $accion)DB::table('web_permisos')->insert(['rol_codigo'=>$rol,'recurso_codigo'=>$codigo,'accion'=>$accion]);}
  }
  DB::table('web_menu')->where('recurso_codigo','PAGOS')->update(['grupo'=>'Pagos y cuotas']);
  DB::table('web_modulos')->where('id',8)->update(['nombre'=>'Estadísticas y auditoría']);
 }
 public function down():void {
  DB::statement('DROP TRIGGER web_pago_cuota_protegido ON pagos');DB::statement('DROP TABLE web_cuotas RESTRICT');DB::statement('DROP TABLE web_planes RESTRICT');DB::statement('DROP FUNCTION web_validar_plan()');DB::statement('DROP FUNCTION web_proteger_pago_cuota()');
  DB::statement('ALTER TABLE web_pago_metodos DROP COLUMN metodo_usuario_id');DB::statement('DROP TABLE web_metodos_usuario RESTRICT');
  foreach(['BUSQUEDA','ESTADISTICAS','PLANES'] as $codigo){$ids=DB::table('web_paginas')->where('recurso_codigo',$codigo)->pluck('id');if(DB::table('web_accesos')->whereIn('pagina_id',$ids)->exists())throw new RuntimeException('Conserva la auditoría: no se revierte este módulo si ya tiene accesos registrados.');DB::table('web_menu')->where('recurso_codigo',$codigo)->delete();DB::table('web_permisos')->where('recurso_codigo',$codigo)->delete();DB::table('web_paginas')->where('recurso_codigo',$codigo)->delete();DB::table('web_recursos')->where('codigo',$codigo)->delete();}
  DB::table('web_modulos')->where('id',8)->update(['nombre'=>'Auditoría e historial']);DB::table('web_menu')->where('recurso_codigo','PAGOS')->update(['grupo'=>'']);
 }
};

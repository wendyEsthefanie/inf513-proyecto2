<?php
namespace App\Database;
use Illuminate\Database\Migrations\DatabaseMigrationRepository;

/** Reutiliza la tabla técnica en español del correo, sin crear otra tabla aislada. */
class RepositorioMigraciones extends DatabaseMigrationRepository {
 public function getRan(){return $this->table()->orderBy('lote')->orderBy('migracion')->pluck('migracion')->all();}
 private function registros($consulta){return $consulta->selectRaw('id, migracion AS migration, lote AS batch')->get()->all();}
 public function getMigrations($steps){return $this->registros($this->table()->where('lote','>=',1)->orderByDesc('lote')->orderByDesc('migracion')->limit($steps));}
 public function getMigrationsByBatch($batch){return $this->registros($this->table()->where('lote',$batch)->orderByDesc('migracion'));}
 public function getLast(){return $this->getMigrationsByBatch($this->getLastBatchNumber());}
 public function getMigrationBatches(){return $this->table()->orderBy('lote')->orderBy('migracion')->pluck('lote','migracion')->all();}
 public function log($file,$batch){$this->table()->insert(['migracion'=>$file,'lote'=>$batch]);}
 public function delete($migration){$this->table()->where('migracion',$migration->migration)->delete();}
 public function getLastBatchNumber(){return (int)$this->table()->max('lote');}
 public function createRepository(){
  $this->getConnection()->unprepared("CREATE SEQUENCE public.migraciones_id_secuencia AS integer; CREATE TABLE public.migraciones (id integer NOT NULL DEFAULT nextval('public.migraciones_id_secuencia'), migracion varchar(255) NOT NULL, lote integer NOT NULL, CONSTRAINT migraciones_clave_primaria PRIMARY KEY(id)); ALTER SEQUENCE public.migraciones_id_secuencia OWNED BY public.migraciones.id;");
 }
}

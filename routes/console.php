<?php
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
Artisan::command('academia:instalar-pagos-web',function(){
 DB::transaction(function(){
  DB::statement('SELECT pg_advisory_xact_lock(16062026)');
  DB::unprepared(file_get_contents(database_path('pagos_simulados.sql')));
 });
 $this->info('Complemento compartido web_pago_metodos instalado para correo y web. No se modificaron pagos históricos.');
});

Artisan::command('academia:probar-bd', function () {
 $host = config('database.connections.pgsql.host');
 $port = (int) config('database.connections.pgsql.port');
 $this->line("Destino: {$host}:{$port} / ".config('database.connections.pgsql.database'));
 $inicio = microtime(true);
 $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : @gethostbynamel($host);
 if (!$ips) {
  $this->error('DNS: no se puede resolver el servidor. No se intentó autenticar ni modificar datos.');
  return 1;
 }
 $this->info('DNS: '.implode(', ', $ips));
 $socket = @stream_socket_client("tcp://{$host}:{$port}", $errno, $error, 5);
 if (!$socket) {
  $this->error("TCP: servidor no accesible en el puerto {$port} (código {$errno}).");
  return 1;
 }
 fclose($socket);
 $this->info('TCP: puerto accesible.');
 try {
  DB::beginTransaction();
  DB::statement('SET TRANSACTION READ ONLY');
  DB::statement("SET LOCAL statement_timeout = '5000ms'");
  $r = DB::selectOne('SELECT current_database() AS base, current_user AS usuario');
  $this->info("PostgreSQL: conectado a {$r->base} como {$r->usuario}.");
  foreach (['usuarios','estudiantes','matriculas','tramites','pagos','web_pago_metodos'] as $tabla) {
   $r = DB::selectOne('SELECT to_regclass(?) AS nombre', ['public.'.$tabla]);
   $this->line($tabla.': '.($r->nombre ? 'disponible' : 'no encontrada'));
  }
  DB::rollBack();
  $this->info('Prueba de solo lectura completada en '.round(microtime(true)-$inicio, 2).' s.');
  return 0;
 } catch (Throwable $e) {
  if (DB::transactionLevel()) DB::rollBack();
  $this->error('PostgreSQL: conexión o consulta fallida. SQLSTATE: '.$e->getCode().'. No se modificaron datos.');
  return 1;
 }
})->purpose('Verifica DNS, puerto y acceso de solo lectura a la base configurada');

Artisan::command('academia:verificar-relaciones',function(){
 $tablas=DB::select("SELECT tablename AS nombre FROM pg_tables WHERE schemaname='public'");
 $relaciones=DB::select("SELECT a.relname AS origen,b.relname AS destino FROM pg_constraint c JOIN pg_class a ON a.oid=c.conrelid JOIN pg_class b ON b.oid=c.confrelid JOIN pg_namespace n ON n.oid=a.relnamespace WHERE c.contype='f' AND n.nspname='public'");
 $grafo=[];foreach($tablas as $t)$grafo[$t->nombre]=[];
 foreach($relaciones as $r){$grafo[$r->origen][]=$r->destino;$grafo[$r->destino][]=$r->origen;}
 $visitadas=[];$pendientes=['usuarios'];while($pendientes){$t=array_pop($pendientes);if(isset($visitadas[$t]))continue;$visitadas[$t]=true;foreach($grafo[$t]??[] as $vecino)$pendientes[]=$vecino;}
 $sueltas=array_values(array_diff(array_keys($grafo),array_keys($visitadas),['migraciones']));
 $sinClave=DB::select("SELECT t.relname FROM pg_class t JOIN pg_namespace n ON n.oid=t.relnamespace WHERE n.nspname='public' AND t.relkind='r' AND NOT EXISTS(SELECT 1 FROM pg_constraint c WHERE c.conrelid=t.oid AND c.contype='p')");
 $invalidas=DB::selectOne("SELECT count(*) AS cantidad FROM pg_constraint c JOIN pg_namespace n ON n.oid=c.connamespace WHERE n.nspname='public' AND NOT c.convalidated")->cantidad;
 $this->line(count($tablas).' tablas · '.count($relaciones).' claves foráneas.');
 $this->line('migraciones: registro técnico compartido; no necesita FK de negocio.');
 if($sueltas||$sinClave||$invalidas){$this->error('Revisar: tablas fuera del grafo ['.implode(', ',$sueltas).'], tablas sin PK '.count($sinClave).', restricciones sin validar '.$invalidas.'.');return 1;}
 $this->info('Todas las tablas de negocio están relacionadas y conectadas con usuarios. Todas tienen PK y restricciones validadas.');return 0;
})->purpose('Audita relaciones reales y detecta tablas de negocio aisladas');

Artisan::command('academia:verificar-despliegue {--produccion}',function(){
 $fallas=0;$verificar=function(bool $bien,string $nombre)use(&$fallas){$this->line(($bien?'OK: ':'FALTA: ').$nombre);if(!$bien)$fallas++;};
 $verificar(PHP_VERSION_ID>=80401,'PHP >= 8.4.1 (dependencias actuales); instalado: '.PHP_VERSION);
 foreach(['ctype','curl','dom','fileinfo','filter','hash','iconv','mbstring','openssl','pdo','pdo_pgsql','session','tokenizer','xml','xmlwriter'] as $extension)$verificar(extension_loaded($extension),'Extensión '.$extension);
 $verificar((bool)config('app.key'),'APP_KEY configurada');
 foreach(['storage/framework/cache/data'=>storage_path('framework/cache/data'),'storage/framework/sessions'=>storage_path('framework/sessions'),'storage/framework/views'=>storage_path('framework/views'),'storage/logs'=>storage_path('logs'),'bootstrap/cache'=>dirname(app()->getCachedServicesPath())] as $directorio=>$ruta)$verificar(is_dir($ruta)&&is_writable($ruta),'Escritura en '.$directorio.' para el usuario PHP actual');
 $manifiesto=public_path('build/manifest.json');$verificar(is_readable($manifiesto),'Manifiesto Vite compilado');
 if(is_readable($manifiesto))foreach(json_decode(file_get_contents($manifiesto),true)??[] as $entrada)$verificar(isset($entrada['file'])&&is_readable(public_path('build/'.$entrada['file'])),'Asset '.($entrada['file']??'inválido'));
 foreach(['/icap.png',config('institucion.portada.imagen')] as $imagen)$verificar(is_readable(public_path($imagen)),'Imagen pública '.$imagen);
 $verificar(!file_exists(public_path('hot')),'Sin public/hot de desarrollo');
 $verificar(is_readable(public_path('.htaccess')),'Reglas de Apache incluidas');
 try{$svg=app(\App\Academia\Pagos::class)->qr('VERIFICACION-SIN-VALOR-BANCARIO','1.00');$verificar(str_contains($svg,'<svg'),'QR simulado generado en PHP sin programas externos');}catch(\Throwable $e){$verificar(false,'QR: comprobar dependencias PHP y XMLWriter');}
 if($this->option('produccion')){$verificar(app()->environment('production'),'APP_ENV=production');$verificar(!config('app.debug'),'APP_DEBUG=false');$verificar(str_starts_with(config('app.url'),'https://'),'APP_URL usa HTTPS');$verificar(config('session.secure')===true,'SESSION_SECURE_COOKIE=true');}
 $this->line($fallas?'Hay '.$fallas.' comprobaciones pendientes.':'Comprobaciones de despliegue correctas.');return $fallas?1:0;
})->purpose('Revisa requisitos PHP, permisos, archivos públicos y generación de QR sin modificar datos');

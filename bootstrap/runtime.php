<?php
// Alojamiento compartido: runtime privado creado por el usuario PHP, si se configura.
$archivo=dirname(__DIR__).'/.env';
$variables=is_readable($archivo)?Dotenv\Dotenv::parse(file_get_contents($archivo)):[];
$ruta=$variables['ICAP_RUNTIME_PATH']??null;
if(!$ruta)return null;
if(!preg_match('~^/var/tmp/icap-[a-f0-9]{24}$~D',$ruta))throw new RuntimeException('ICAP_RUNTIME_PATH no es una ruta privada válida.');
foreach(['','/storage','/storage/logs','/storage/framework','/storage/framework/cache','/storage/framework/cache/data','/storage/framework/sessions','/storage/framework/views','/bootstrap','/bootstrap/cache'] as $sufijo){
 $directorio=$ruta.$sufijo;
 if(is_link($directorio))throw new RuntimeException('No se admiten enlaces en el runtime privado.');
 if(!is_dir($directorio)&&!@mkdir($directorio,0700)&&!is_dir($directorio))throw new RuntimeException('PHP no puede preparar su runtime privado.');
 if(function_exists('posix_geteuid')&&fileowner($directorio)!==posix_geteuid())throw new RuntimeException('El runtime pertenece a otro usuario.');
 if(!is_writable($directorio))throw new RuntimeException('El runtime privado no permite escritura.');
}
foreach(['APP_SERVICES_CACHE'=>'services.php','APP_PACKAGES_CACHE'=>'packages.php','APP_CONFIG_CACHE'=>'config.php','APP_ROUTES_CACHE'=>'routes-v7.php','APP_EVENTS_CACHE'=>'events.php'] as $clave=>$nombre){$_ENV[$clave]=$_SERVER[$clave]=$ruta.'/bootstrap/cache/'.$nombre;}
return $ruta.'/storage';

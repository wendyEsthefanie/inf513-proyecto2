<?php
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\Request;
$almacenPrivado=require __DIR__.'/runtime.php';
$aplicacion=Application::configure(basePath: dirname(__DIR__))
 ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php', health:'/up')
 ->withMiddleware(function(Middleware $m){
  $m->trimStrings(except:['contrasena']);
  $m->redirectUsersTo('/panel');
  $m->web(append:[App\Http\Middleware\RegistrarAccesos::class,App\Http\Middleware\InertiaMiddleware::class]);
  $m->alias(['activo'=>App\Http\Middleware\Activo::class]);
 })
 ->withExceptions(function(Exceptions $e){
  $e->dontFlash(['contrasena','password']);
  $e->render(function(\PDOException $e,Request $r){
   if(str_starts_with((string)$e->getCode(),'08') || (string)$e->getCode()==='53300' || preg_match('/SQLSTATE\[(?:08[0-9A-Z]{3}|53300)\]/',$e->getMessage())){$r->attributes->set('infraestructura.fallo',true);return \Inertia\Inertia::render('Conexion',['detalle'=>'La base de datos no está disponible temporalmente o alcanzó su límite de conexiones. Espera un momento y vuelve a intentar.'])->toResponse($r)->setStatusCode(503);}
   if(str_starts_with((string)$e->getCode(),'23'))return back()->withErrors(['operacion'=>'No se puede completar: registro relacionado, duplicado o protegido.']);
  });
 })->create();
if($almacenPrivado)$aplicacion->useStoragePath($almacenPrivado);
return $aplicacion;

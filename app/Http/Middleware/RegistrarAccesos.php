<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use App\Academia\Auditoria;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
class RegistrarAccesos {
 public function handle(Request $r,Closure $next){
  $a=app(Auditoria::class);
  try {$respuesta=$next($r);}catch(\Throwable $e){if($e instanceof HttpExceptionInterface&&in_array($e->getStatusCode(),[403,429]))$a->evento($r,'acceso_denegado',$e->getStatusCode(),$r->user()?->id);throw $e;}
  if(in_array($respuesta->getStatusCode(),[403,429]))$a->evento($r,'acceso_denegado',$respuesta->getStatusCode(),$r->user()?->id);
  if($respuesta->getStatusCode()===200&&$a->esVisita($r))$a->visita($r,200);
  return $respuesta;
 }
}

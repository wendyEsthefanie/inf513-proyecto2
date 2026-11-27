<?php
namespace App\Academia;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\Usuario;
use BaconQrCode\Writer;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Common\ErrorCorrectionLevel;
class Pagos {
 public function autorizar(Usuario $usuario):void{abort_unless($usuario->activo&&Catalogo::accion($usuario->rol,'PAGOS','ver'),403);}
 // CU4 Trámites institucionales: vincula la solicitud de pago con una matrícula o trámite.
 public function crear(Usuario $usuario,array $d):string{
  $this->autorizar($usuario);abort_unless(Catalogo::accion($usuario->rol,'PAGOS','crear'),403);
  return app(Gestion::class)->transaccion(function()use($usuario,$d){
   $metodoUsuario=null;if(!empty($d['metodo_usuario_id'])){$metodoUsuario=DB::table('web_metodos_usuario')->where('id',$d['metodo_usuario_id'])->where('usuario_id',$usuario->id)->where('tipo',$d['metodo'])->where('activo',true)->first();if(!$metodoUsuario)throw ValidationException::withMessages(['metodo_usuario_id'=>'Selecciona uno de tus métodos activos y del tipo elegido.']);}
   $mat=!empty($d['matricula_id']);$tra=!empty($d['tramite_id']);
   if($mat===$tra)throw ValidationException::withMessages(['concepto'=>'Selecciona una matrícula o un trámite, no ambos.']);
   $registro=DB::table($mat?'matriculas':'tramites')->find($mat?$d['matricula_id']:$d['tramite_id']);abort_unless($registro,422,'No existe el concepto seleccionado.');
   $est=DB::table('estudiantes')->find($registro->estudiante_id);$pedido='WEB-'.(string)\Illuminate\Support\Str::uuid();
   DB::table('pagos')->insert(['pedido_id'=>$pedido,'correo_electronico'=>$est->correo_electronico,'monto'=>$d['monto'],'estado'=>'PENDIENTE','confirmacion'=>'PENDIENTE','usuario_id'=>$usuario->id,'estudiante_id'=>$est->id,'matricula_id'=>$mat?$registro->id:null,'tramite_id'=>$tra?$registro->id:null,'pendiente_vinculacion'=>false,'fecha_creacion'=>now(),'fecha_actualizacion'=>now()]);
   DB::table('web_pago_metodos')->insert(['pedido_id'=>$pedido,'metodo'=>$d['metodo'],'detalle'=>$d['detalle']??'','metodo_usuario_id'=>$metodoUsuario?->id]);return $pedido;
  });
 }
 public function confirmar(Usuario $usuario,string $pedido):void{
  $this->autorizar($usuario);abort_unless(Catalogo::accion($usuario->rol,'PAGOS','ejecutar'),403);
  app(Gestion::class)->transaccion(function()use($usuario,$pedido){
   $p=DB::table('pagos')->where('pedido_id',$pedido)->lockForUpdate()->first();abort_unless($p,404);
   $m=DB::table('web_pago_metodos')->where('pedido_id',$pedido)->first();
   abort_unless($m,422,'El pedido histórico no tiene método QR/efectivo simulado; no se modifica.');
   abort_if((bool)($p->pendiente_vinculacion??false),422,'Primero vincula el pago a una matrícula o trámite.');
   if($p->estado!=='PENDIENTE')throw ValidationException::withMessages(['pago'=>'El pedido ya está confirmado.']);
   DB::table('pagos')->where('pedido_id',$pedido)->update(['estado'=>'PAGADO','confirmacion'=>'SIMULADA','fecha_actualizacion'=>now()]);
   DB::table('web_pago_metodos')->where('pedido_id',$pedido)->update(['confirmado_por'=>$usuario->id,'fecha_confirmacion'=>now()]);
  });
 }
 public function qr(string $pedido,string $monto):string{
  // Es un identificador de demostración: no contiene cuentas ni datos bancarios.
  $payload=json_encode(['tipo'=>'SIMULACION_ACADEMICA_SIN_VALOR_BANCARIO','pedido'=>$pedido,'monto_bob'=>$monto],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
  $generador=new Writer(new ImageRenderer(new RendererStyle(320,4),new SvgImageBackEnd()));
  return $generador->writeString($payload,'UTF-8',ErrorCorrectionLevel::M());
 }
}

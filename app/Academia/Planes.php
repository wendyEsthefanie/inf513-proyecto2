<?php
namespace App\Academia;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\Usuario;
use Carbon\CarbonImmutable;
class Planes {
 public static function centavos(string $importe):int {if(!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/',$importe))throw ValidationException::withMessages(['total'=>'Ingresa un importe positivo con hasta dos decimales.']);[$entero,$decimal]=array_pad(explode('.',$importe),2,'');return (int)$entero*100+(int)str_pad($decimal,2,'0');}
 public static function importe(int $centavos):string{return intdiv($centavos,100).'.'.str_pad((string)($centavos%100),2,'0',STR_PAD_LEFT);}
 public function crear(Usuario $usuario,array $d):int {
  abort_unless($usuario->activo&&Catalogo::accion($usuario->rol,'PLANES','ver')&&Catalogo::accion($usuario->rol,'PLANES','crear'),403);
  $total=self::centavos((string)$d['total']);$cantidad=(int)$d['cuotas'];
  if($cantidad<2||$cantidad>24||$total<$cantidad)throw ValidationException::withMessages(['cuotas'=>'Elige entre 2 y 24 cuotas, de al menos Bs 0.01 cada una.']);
  return app(Gestion::class)->transaccion(function()use($usuario,$d,$total,$cantidad){
   $mat=!empty($d['matricula_id']);$tra=!empty($d['tramite_id']);if($mat===$tra)throw ValidationException::withMessages(['concepto'=>'Selecciona una matrícula o un trámite.']);
   $concepto=DB::table($mat?'matriculas':'tramites')->find($mat?$d['matricula_id']:$d['tramite_id']);if(!$concepto)throw ValidationException::withMessages(['concepto'=>'No existe la matrícula o el trámite seleccionado.']);
   $id=DB::table('web_planes')->insertGetId(['usuario_id'=>$usuario->id,'estudiante_id'=>$concepto->estudiante_id,'matricula_id'=>$mat?$concepto->id:null,'tramite_id'=>$tra?$concepto->id:null,'total'=>self::importe($total),'numero_cuotas'=>$cantidad,'detalle'=>$d['detalle']??'','fecha_creacion'=>now()]);
   $primero=CarbonImmutable::parse($d['primer_vencimiento']);
   for($i=0;$i<$cantidad;$i++){$monto=self::importe(intdiv($total,$cantidad)+($i<$total%$cantidad?1:0));$pedido=app(Pagos::class)->crear($usuario,['metodo'=>$d['metodo'],'metodo_usuario_id'=>$d['metodo_usuario_id']??null,'monto'=>$monto,'detalle'=>'Plan #'.$id.' · Cuota '.($i+1).'/'.$cantidad,'matricula_id'=>$mat?$concepto->id:null,'tramite_id'=>$tra?$concepto->id:null]);DB::table('web_cuotas')->insert(['plan_id'=>$id,'pedido_id'=>$pedido,'numero'=>$i+1,'vencimiento'=>$primero->addMonthsNoOverflow($i)->toDateString()]);}
   app(Gestion::class)->historial($usuario,'PLANES',$id,'crear_plan',null,['total'=>self::importe($total),'cuotas'=>$cantidad,'estudiante_id'=>$concepto->estudiante_id]);return $id;
  });
 }
}

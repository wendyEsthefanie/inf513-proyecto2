<?php
namespace App\Http\Controllers;
use App\Academia\Pagos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
class PagosController {
 public function index(Request $r,Pagos $s){
  $s->autorizar($r->user());$r->validate(['buscar'=>'nullable|string|max:120']);
  $contexto=app(\App\Academia\Navegacion::class)->contexto($r,$r->user(),'PAGOS',app(\App\Academia\Gestion::class));$filtros=$contexto['filtros']??[];
  $consulta=DB::table('pagos')->leftJoin('web_pago_metodos as w','w.pedido_id','=','pagos.pedido_id')->leftJoin('estudiantes as e','e.id','=','pagos.estudiante_id')->select('pagos.*','w.metodo','w.detalle','w.confirmado_por','e.nombre as estudiante_nombre');
  foreach($filtros as $campo=>$valor)$consulta->where('pagos.'.$campo,$valor);
  if($r->filled('buscar'))$consulta->where('pagos.pedido_id','ilike','%'.$r->buscar.'%');
  $mat=DB::table('matriculas as m')->join('estudiantes as e','e.id','=','m.estudiante_id')->selectRaw("'matricula' AS tipo,m.id,e.nombre");
  $tra=DB::table('tramites as t')->join('estudiantes as e','e.id','=','t.estudiante_id')->selectRaw("'tramite' AS tipo,t.id,e.nombre");
  if(isset($filtros['estudiante_id'])){$mat->where('e.id',$filtros['estudiante_id']);$tra->where('e.id',$filtros['estudiante_id']);}
  if(isset($filtros['matricula_id'])){$mat->where('m.id',$filtros['matricula_id']);$tra->whereRaw('1=0');}
  if(isset($filtros['tramite_id'])){$tra->where('t.id',$filtros['tramite_id']);$mat->whereRaw('1=0');}
  return Inertia::render('Pagos',['pagos'=>$consulta->orderByDesc('pagos.fecha_creacion')->limit(100)->get(),'conceptos'=>$mat->unionAll($tra)->get(),'buscar'=>$r->query('buscar',''),'contexto'=>$contexto,'metodos'=>DB::table('web_metodos_usuario')->where('usuario_id',$r->user()->id)->orderBy('id')->get(),'planesHabilitados'=>\App\Academia\Catalogo::accion($r->user()->rol,'PLANES','ver'),'acciones'=>array_values(array_filter(['crear','ejecutar'],fn($a)=>\App\Academia\Catalogo::accion($r->user()->rol,'PAGOS',$a)))]);
 }
 public function crear(Request $r,Pagos $s){$s->autorizar($r->user());$d=$r->validate(['metodo'=>'required|in:qr,efectivo','monto'=>'required|numeric|min:0.01|max:9999999999.99|decimal:0,2','detalle'=>'nullable|string|max:150','metodo_usuario_id'=>'nullable|integer|min:1','matricula_id'=>'nullable|integer|min:1','tramite_id'=>'nullable|integer|min:1']);$s->crear($r->user(),$d);return back()->with('mensaje','Solicitud de pago registrada.');}
 public function confirmar(Request $r,string $pedido,Pagos $s){$s->confirmar($r->user(),$pedido);return back()->with('mensaje','Pago confirmado.');}
 public function qr(Request $r,string $pedido,Pagos $s){$s->autorizar($r->user());$p=DB::table('pagos')->join('web_pago_metodos as w','w.pedido_id','=','pagos.pedido_id')->where('pagos.pedido_id',$pedido)->where('w.metodo','qr')->first();abort_unless($p,404);return response($s->qr($pedido,(string)$p->monto))->header('Content-Type','image/svg+xml')->header('Cache-Control','private, no-store');}
 public function metodo(Request $r){abort_unless(\App\Academia\Catalogo::accion($r->user()->rol,'PAGOS','ver')&&\App\Academia\Catalogo::accion($r->user()->rol,'PAGOS','crear'),403);$d=$r->validate(['tipo'=>'required|in:qr,efectivo','alias'=>'required|string|max:80']);if(DB::table('web_metodos_usuario')->where('usuario_id',$r->user()->id)->where('tipo',$d['tipo'])->where('alias',$d['alias'])->exists())throw \Illuminate\Validation\ValidationException::withMessages(['alias'=>'Ya tienes un método con este tipo y nombre.']);DB::table('web_metodos_usuario')->insert(['usuario_id'=>$r->user()->id,...$d,'activo'=>true]);return back()->with('mensaje','Método registrado para tu usuario.');}
 public function estadoMetodo(Request $r,int $id){abort_unless(\App\Academia\Catalogo::accion($r->user()->rol,'PAGOS','ver')&&\App\Academia\Catalogo::accion($r->user()->rol,'PAGOS','crear'),403);$d=$r->validate(['activo'=>'required|boolean']);$m=DB::table('web_metodos_usuario')->where('id',$id)->where('usuario_id',$r->user()->id)->first();abort_unless($m,404);DB::table('web_metodos_usuario')->where('id',$id)->update($d);return back()->with('mensaje','Estado del método actualizado. Los pagos históricos se conservan.');}
}

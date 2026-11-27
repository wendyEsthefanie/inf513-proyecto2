<?php
namespace App\Http\Controllers;
use App\Academia\Catalogo;
use App\Academia\Planes;
use App\Academia\Gestion;
use App\Academia\Navegacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
class PlanesController {
 public function index(Request $r){
  abort_unless(Catalogo::accion($r->user()->rol,'PLANES','ver')&&Catalogo::accion($r->user()->rol,'PAGOS','ver'),403);$r->validate(['page'=>'nullable|integer|min:1']);$contexto=app(Navegacion::class)->contexto($r,$r->user(),'PLANES',app(Gestion::class));
  $consulta=DB::table('web_planes as p')->join('estudiantes as e','e.id','=','p.estudiante_id')->join('usuarios as u','u.id','=','p.usuario_id')->select('p.*','e.nombre as estudiante_nombre','u.nombre as responsable');if(isset($contexto['filtros']['estudiante_id']))$consulta->where('p.estudiante_id',$contexto['filtros']['estudiante_id']);
  $planes=$consulta->orderByDesc('p.id')->paginate(15)->withQueryString();$cuotas=DB::table('web_cuotas as c')->join('pagos as p','p.pedido_id','=','c.pedido_id')->join('web_pago_metodos as m','m.pedido_id','=','p.pedido_id')->whereIn('c.plan_id',$planes->pluck('id'))->orderBy('c.numero')->get(['c.*','p.monto','p.estado','p.confirmacion','m.metodo'])->groupBy('plan_id');
  $planes->getCollection()->transform(function($p)use($cuotas){$p->cuotas=$cuotas[$p->id]??collect();$abonado=$p->cuotas->filter(fn($c)=>$c->estado==='PAGADO'&&$c->confirmacion==='SIMULADA')->sum(fn($c)=>Planes::centavos($c->monto));$p->abonado=Planes::importe($abonado);$p->saldo=Planes::importe(Planes::centavos($p->total)-$abonado);return $p;});
  $mat=DB::table('matriculas as m')->join('estudiantes as e','e.id','=','m.estudiante_id')->selectRaw("'matricula' AS tipo,m.id,e.nombre");$tra=DB::table('tramites as t')->join('estudiantes as e','e.id','=','t.estudiante_id')->selectRaw("'tramite' AS tipo,t.id,e.nombre");if(isset($contexto['filtros']['estudiante_id'])){$mat->where('e.id',$contexto['filtros']['estudiante_id']);$tra->where('e.id',$contexto['filtros']['estudiante_id']);}
  return Inertia::render('Planes',['planes'=>$planes,'contexto'=>$contexto,'conceptos'=>$mat->unionAll($tra)->get(),'metodos'=>DB::table('web_metodos_usuario')->where('usuario_id',$r->user()->id)->where('activo',true)->get(),'puedeCrear'=>Catalogo::accion($r->user()->rol,'PLANES','crear')&&Catalogo::accion($r->user()->rol,'PAGOS','crear'),'puedeConfirmar'=>Catalogo::accion($r->user()->rol,'PAGOS','ejecutar')]);
 }
 public function crear(Request $r,Planes $s){$d=$r->validate(['total'=>['required','regex:/^\d{1,10}(?:\.\d{1,2})?$/'],'cuotas'=>'required|integer|between:2,24','primer_vencimiento'=>'required|date_format:Y-m-d|after_or_equal:today','metodo'=>'required|in:qr,efectivo','metodo_usuario_id'=>'nullable|integer|min:1','detalle'=>'nullable|string|max:150','matricula_id'=>'nullable|integer|min:1','tramite_id'=>'nullable|integer|min:1']);$id=$s->crear($r->user(),$d);return back()->with('mensaje','Plan #'.$id.' creado con cuotas mensuales.');}
}

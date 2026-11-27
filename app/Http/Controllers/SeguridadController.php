<?php
namespace App\Http\Controllers;
use App\Academia\Catalogo;
use App\Academia\Seguridad;
use App\Academia\Auditoria;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
class SeguridadController {
 private const MENSAJES=['required'=>'Este campo es obligatorio.','present'=>'Debes enviar la lista de permisos.','array'=>'Envía una lista válida.','integer'=>'Ingresa un número entero.','boolean'=>'Selecciona una opción válida.','in'=>'La opción seleccionada no está permitida.','exists'=>'El registro seleccionado no existe.','distinct'=>'No repitas el mismo registro.','max'=>'El valor supera el límite permitido.','min'=>'El valor es menor al mínimo permitido.','string'=>'Ingresa un texto válido.'];
 private function autorizar(Request $r,string $accion='ver'):void{abort_unless(Catalogo::accion($r->user()->rol,'PERMISOS',$accion),403);}
 public function index(Request $r){$this->autorizar($r);return Inertia::render('Permisos',['roles'=>DB::table('web_roles')->get(),'recursos'=>DB::table('web_recursos')->orderBy('modulo_id')->orderBy('codigo')->get()->map(fn($x)=>[...(array)$x,'acciones'=>json_decode($x->acciones,true)]),'permisos'=>DB::table('web_permisos')->get(),'elementos'=>DB::table('web_menu')->orderBy('orden')->get(),'puedeEditar'=>Catalogo::accion($r->user()->rol,'PERMISOS','editar')]);}
 public function permisos(Request $r){
  $this->autorizar($r,'editar');$d=$r->validate(['rol'=>'required|in:director,secretaria,instructor','permisos'=>'present|array|max:200','permisos.*.recurso'=>'required|string','permisos.*.accion'=>'required|in:ver,crear,editar,eliminar,ejecutar'],self::MENSAJES);
  $disponibles=DB::table('web_recursos')->get()->keyBy('codigo');$nuevos=[];
  foreach($d['permisos'] as $p){$rec=$disponibles->get($p['recurso']);if(!$rec||!in_array($p['accion'],json_decode($rec->acciones,true)))throw ValidationException::withMessages(['permisos'=>'El recurso o la acción no están disponibles.']);$nuevos[$p['recurso'].':'.$p['accion']]=$p;}
  foreach($nuevos as $p)if($p['accion']!=='ver'&&!isset($nuevos[$p['recurso'].':ver']))throw ValidationException::withMessages(['permisos'=>'Concede también acceso de lectura al recurso.']);
  foreach(['ver','crear'] as $a)if(isset($nuevos['PLANES:'.$a])&&!isset($nuevos['PAGOS:'.$a]))throw ValidationException::withMessages(['permisos'=>'Los planes requieren el mismo permiso de pagos: '.$a.'.']);
  if(!isset($nuevos['INICIO:ver'])||($d['rol']==='director'&&(!isset($nuevos['PERMISOS:ver'])||!isset($nuevos['PERMISOS:editar']))))throw ValidationException::withMessages(['permisos'=>'Conserva el acceso al inicio y la administración de permisos de Dirección.']);
  DB::transaction(function()use($r,$d,$nuevos){DB::statement('SELECT pg_advisory_xact_lock(16062026)');DB::table('web_permisos')->where('rol_codigo',$d['rol'])->delete();foreach($nuevos as $p)DB::table('web_permisos')->insert(['rol_codigo'=>$d['rol'],'recurso_codigo'=>$p['recurso'],'accion'=>$p['accion']]);app(Auditoria::class)->evento($r,'permisos_actualizados',200,$r->user()->id,['rol'=>$d['rol'],'concesiones'=>count($nuevos)]);});app(Seguridad::class)->limpiar();return back()->with('mensaje','Permisos actualizados. Se aplican en la siguiente navegación.');
 }
 public function menu(Request $r){$this->autorizar($r,'editar');$d=$r->validate(['elementos'=>'required|array','elementos.*.id'=>'required|integer|distinct|exists:web_menu,id','elementos.*.titulo'=>'required|string|max:100','elementos.*.grupo'=>'nullable|string|max:80','elementos.*.orden'=>'required|integer|min:1|max:999','elementos.*.activo'=>'required|boolean'],self::MENSAJES);
  DB::transaction(function()use($r,$d){DB::statement('SELECT pg_advisory_xact_lock(16062026)');foreach($d['elementos'] as $m){$registro=DB::table('web_menu')->find($m['id']);if($registro->recurso_codigo==='PERMISOS'&&!$m['activo'])throw ValidationException::withMessages(['elementos'=>'El acceso de administración de permisos debe permanecer visible.']);DB::table('web_menu')->where('id',$m['id'])->update(['titulo'=>$m['titulo'],'grupo'=>$m['grupo']??'','orden'=>$m['orden'],'activo'=>$m['activo']]);}app(Auditoria::class)->evento($r,'menu_actualizado',200,$r->user()->id,['elementos'=>count($d['elementos'])]);});return back()->with('mensaje','Menú actualizado desde la base de datos.');
 }
 public function bitacora(Request $r){abort_unless(Catalogo::accion($r->user()->rol,'BITACORA','ver'),403);$r->validate(['tipo'=>['nullable',Rule::in(['visita','login_exitoso','login_fallido','cierre_sesion','acceso_denegado','permisos_actualizados','menu_actualizado'])],'pagina'=>'nullable|integer|min:1']);$consulta=DB::table('web_accesos as a')->join('web_paginas as p','p.id','=','a.pagina_id')->leftJoin('usuarios as u','u.id','=','a.usuario_id')->select('a.id','a.tipo','a.ip','a.resultado','a.fecha','p.titulo','p.ruta','u.nombre');if($r->filled('tipo'))$consulta->where('a.tipo',$r->tipo);return Inertia::render('Bitacora',['registros'=>$consulta->orderByDesc('a.id')->paginate(30)->withQueryString(),'tipo'=>$r->query('tipo',''),'resumen'=>DB::table('web_accesos')->selectRaw('tipo,count(*) AS cantidad')->groupBy('tipo')->pluck('cantidad','tipo'),'paginas'=>DB::table('web_paginas')->orderByDesc('visitas')->limit(10)->get(['titulo','ruta','visitas'])]);}
}

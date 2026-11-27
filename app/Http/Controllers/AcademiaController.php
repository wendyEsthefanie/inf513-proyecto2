<?php
namespace App\Http\Controllers;
use App\Academia\Catalogo;
use App\Academia\Gestion;
use App\Academia\Navegacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
class AcademiaController {
 // CU1 Usuarios y acceso: valida las credenciales y registra el inicio de sesión.
 public function login(Request $r){try{$d=$r->validate(['correo_electronico'=>'required|email|max:254','contrasena'=>'required|string']);}catch(ValidationException $e){app(\App\Academia\Auditoria::class)->evento($r,'login_fallido',422,null,null,is_string($r->input('correo_electronico'))?strtolower(trim($r->input('correo_electronico'))):null);throw $e;}$correo=strtolower(trim($d['correo_electronico']));if(!Auth::attempt(['correo_electronico'=>$correo,'password'=>$d['contrasena'],'activo'=>true])){app(\App\Academia\Auditoria::class)->evento($r,'login_fallido',401,DB::table('usuarios')->where('correo_electronico',$correo)->value('id'),null,$correo);throw ValidationException::withMessages(['correo_electronico'=>'Correo o contraseña incorrectos.']);}$r->session()->regenerate();app(\App\Academia\Auditoria::class)->evento($r,'login_exitoso',200,$r->user()->id);return redirect()->intended('/panel');}
 public function logout(Request $r){app(\App\Academia\Auditoria::class)->evento($r,'cierre_sesion',200,$r->user()->id);Auth::logout();$r->session()->invalidate();$r->session()->regenerateToken();return redirect('/login');}
 public function inicio(Request $r,Gestion $g){abort_unless(Catalogo::accion($r->user()->rol,'INICIO','ver'),403);$union=null;foreach(['PROSPECTOS','CURSOS','TRAMITES','ASIGNACIONES','ASISTENCIAS','EVALUACIONES'] as $e){if(!Catalogo::permitido($r->user()->rol,$e))continue;$consulta=$g->consulta($r->user(),$e)->selectRaw('count(*) as cantidad, ?::text as entidad',[$e]);$union=$union?$union->unionAll($consulta):$consulta;}return Inertia::render('Inicio',['indicadores'=>$union?->get()??[],'analitica'=>Catalogo::accion($r->user()->rol,'ESTADISTICAS','ver')?app(\App\Academia\Estadisticas::class)->resumen($r->user(),now()->subDays(29)->toDateString(),now()->toDateString()):null]);}
 public function modulo(Request $r,string $entidad,Gestion $g){$r->validate(['buscar'=>'nullable|string|max:150','pagina'=>'nullable|integer|min:1']);$meta=$g->autorizar($r->user(),$entidad);$contexto=app(Navegacion::class)->contexto($r,$r->user(),$entidad,$g);$opciones=[];
  foreach($meta['campos'] as $k=>$f)if($f['referencia']){
   $tabla=$f['referencia'];
   $ref=null;foreach(Catalogo::todos() as $key=>$m)if($m['tabla']===$tabla)$ref=$key;
   if($tabla==='usuarios'&&in_array($r->user()->rol,['director','secretaria']))$opciones[$k]=DB::table('usuarios')->where('activo',true)->limit(200)->get(['id','nombre','rol']);
   elseif($ref&&Catalogo::permitido($r->user()->rol,$ref))$opciones[$k]=$g->consulta($r->user(),$ref)->orderBy('id')->limit(200)->get()->map(fn($x)=>['id'=>$x->id,'nombre'=>$x->nombre??('Registro #'.$x->id)]);
  }
  return Inertia::render('Modulo',['entidad'=>$entidad,'meta'=>[...$meta,'acciones'=>array_values(array_filter(['crear','editar','eliminar','ejecutar'],fn($a)=>Catalogo::accion($r->user()->rol,$entidad,$a))),'editable'=>Catalogo::permitido($r->user()->rol,$entidad,true)&&count($meta['campos'])>0],...$g->listar($r->user(),$entidad,(string)$r->query('buscar',''),(int)$r->query('pagina',1),$contexto['filtros']??[]),'contexto'=>$contexto,'relacionados'=>Navegacion::relacionados($r->user(),$entidad),'buscar'=>$r->query('buscar',''),'opciones'=>$opciones]);
 }
 public function guardar(Request $r,string $entidad,Gestion $g,?int $id=null){$g->guardar($r->user(),$entidad,$r->except('_token'),$id);return back()->with('mensaje','Registro guardado correctamente.');}
 public function eliminar(Request $r,string $entidad,int $id,Gestion $g){$g->eliminar($r->user(),$entidad,$id);return back()->with('mensaje',$entidad==='USUARIOS'?'Usuario desactivado.':'Registro eliminado.');}
 public function accion(Request $r,string $accion,Gestion $g){$r->validate(['id'=>'required|integer|min:1']);$g->accion($r->user(),$accion,$r->integer('id'),$r->input('desde'),$r->input('hasta'));return back()->with('mensaje','Operación completada correctamente.');}
}

<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class Activo {
 public function handle(Request $r,Closure $next){if(!$r->user()?->activo){Auth::logout();$r->session()->invalidate();$r->session()->regenerateToken();return redirect('/login');}return $next($r);}
}

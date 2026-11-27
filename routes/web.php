<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AcademiaController as Academia;
use Inertia\Inertia;
Route::get('/',fn()=>Inertia::render('Institucion',['institucion'=>config('institucion')]))->name('institucion');
Route::get('/institucion',fn()=>redirect()->route('institucion',[],301));
Route::middleware('guest')->group(function(){Route::get('/login',fn()=>Inertia::render('Login'))->name('login');Route::post('/login',[Academia::class,'login'])->middleware('throttle:10,1');});
Route::middleware(['auth','activo'])->group(function(){
 Route::get('/panel',[Academia::class,'inicio'])->name('panel');Route::post('/logout',[Academia::class,'logout']);
 Route::get('/gestion/{entidad}',[Academia::class,'modulo']);
 Route::post('/gestion/{entidad}',[Academia::class,'guardar']);
 Route::put('/gestion/{entidad}/{id}',[Academia::class,'guardar'])->whereNumber('id');
 Route::delete('/gestion/{entidad}/{id}',[Academia::class,'eliminar'])->whereNumber('id');
 Route::post('/acciones/{accion}',[Academia::class,'accion']);
});

Route::middleware(['auth','activo'])->group(function(){
 Route::get('/pagos',[\App\Http\Controllers\PagosController::class,'index']);
 Route::post('/pagos',[\App\Http\Controllers\PagosController::class,'crear']);
 Route::post('/pagos/{pedido}/confirmar',[\App\Http\Controllers\PagosController::class,'confirmar']);
 Route::get('/pagos/{pedido}/qr',[\App\Http\Controllers\PagosController::class,'qr']);
});

Route::middleware(['auth','activo'])->group(function(){
 Route::get('/permisos',[\App\Http\Controllers\SeguridadController::class,'index']);
 Route::put('/permisos',[\App\Http\Controllers\SeguridadController::class,'permisos']);
 Route::put('/permisos/menu',[\App\Http\Controllers\SeguridadController::class,'menu']);
 Route::get('/bitacora',[\App\Http\Controllers\SeguridadController::class,'bitacora']);
});

Route::middleware(['auth','activo'])->group(function(){
 Route::get('/buscar',[\App\Http\Controllers\ConsultaController::class,'buscar']);
 Route::get('/estadisticas',[\App\Http\Controllers\ConsultaController::class,'estadisticas']);
 Route::get('/planes',[\App\Http\Controllers\PlanesController::class,'index']);
 Route::post('/planes',[\App\Http\Controllers\PlanesController::class,'crear']);
 Route::post('/pagos/metodos',[\App\Http\Controllers\PagosController::class,'metodo']);
 Route::put('/pagos/metodos/{id}',[\App\Http\Controllers\PagosController::class,'estadoMetodo'])->whereNumber('id');
});

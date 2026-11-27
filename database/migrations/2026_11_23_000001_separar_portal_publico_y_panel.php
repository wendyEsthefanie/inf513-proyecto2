<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up():void {
  DB::table('web_paginas')->where('recurso_codigo','INICIO')->update(['ruta'=>'/panel']);
  DB::table('web_paginas')->where('recurso_codigo','INSTITUCION')->update(['ruta'=>'/']);
  DB::table('web_menu')->where('recurso_codigo','INICIO')->update(['url'=>'/panel']);
  DB::table('web_menu')->where('recurso_codigo','INSTITUCION')->update(['url'=>'/']);
 }
 public function down():void {
  DB::table('web_paginas')->where('recurso_codigo','INSTITUCION')->update(['ruta'=>'/institucion']);
  DB::table('web_paginas')->where('recurso_codigo','INICIO')->update(['ruta'=>'/']);
  DB::table('web_menu')->where('recurso_codigo','INICIO')->update(['url'=>'/']);
  DB::table('web_menu')->where('recurso_codigo','INSTITUCION')->update(['url'=>'/institucion']);
 }
};

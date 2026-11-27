<?php
namespace App\Providers;
use Illuminate\Support\ServiceProvider;
use App\Database\RepositorioMigraciones;
class AppServiceProvider extends ServiceProvider {
 public function register():void {
  $this->app->extend('migration.repository',fn($repo,$app)=>new RepositorioMigraciones($app['db'],'migraciones'));
 }
}

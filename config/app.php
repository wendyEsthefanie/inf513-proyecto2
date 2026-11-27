<?php
return ['name'=>env('APP_NAME','ICAP'),'env'=>env('APP_ENV','local'),'debug'=>(bool)env('APP_DEBUG',false),'url'=>env('APP_URL','http://localhost:8092'),'asset_url'=>env('ASSET_URL'),'timezone'=>'America/La_Paz','locale'=>'es','fallback_locale'=>'es','key'=>env('APP_KEY'),'cipher'=>'AES-256-CBC'];

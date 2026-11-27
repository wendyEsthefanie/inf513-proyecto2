<?php
return ['driver'=>env('SESSION_DRIVER','file'),'lifetime'=>120,'expire_on_close'=>false,'encrypt'=>false,'files'=>storage_path('framework/sessions'),'cookie'=>'icap_academia_session','path'=>env('SESSION_PATH','/'),'domain'=>null,'secure'=>env('SESSION_SECURE_COOKIE'),'http_only'=>true,'same_site'=>'lax','lottery'=>[2,100]];

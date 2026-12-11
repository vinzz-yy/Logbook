<?php

return [

    /*
    |--------------------------------------------------------------------------
    | View Storage Paths
    |--------------------------------------------------------------------------
    |
    | The authored Blade templates live in the top-level Frontend folder so the
    | frontend remains a separate, single source of truth. Keeping that path in
    | the view config also lets Laravel resolve the branded error pages from
    | Frontend/views/errors when an HTTP exception is rendered.
    |
    */

    'paths' => [
        resource_path('views'),
        base_path('../Frontend/views'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Compiled View Path
    |--------------------------------------------------------------------------
    */

    'compiled' => env(
        'VIEW_COMPILED_PATH',
        realpath(storage_path('framework/views'))
    ),

];

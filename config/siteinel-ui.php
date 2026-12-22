<?php

return [

    /*
     * Where the settings screen is.
     */
    'path' => env('SITEINEL_UI_PATH', 'siteinel'),

    /*
     * Who may open it is decided by the gate "viewSiteinel"; until you define it, only a local site shows
     * the screen. Add middleware here when the screen needs a login first, such as "auth".
     */
    'middleware' => ['web'],

];

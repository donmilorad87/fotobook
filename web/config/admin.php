<?php

return [
    /*
    | The /adminportal account. `php artisan admin:ensure` (run when the app container starts and on deploy)
    | creates or updates it in the database from these values. Both empty = no admin account, portal unusable.
    */
    'username' => env('ADMIN_USERNAME'),
    'password' => env('ADMIN_PASSWORD'),
];

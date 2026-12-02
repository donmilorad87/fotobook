<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Infrastructure switches
    |--------------------------------------------------------------------------
    |
    | Both default to false, so the app runs on hosts that have neither service
    | (shared hosting). Local Docker sets both to true.
    |
    | redis:    true  = pictures fetched from Google Drive are cached in Redis.
    |           false = pictures are not cached; Redis is never contacted for them.
    |
    | rabbitmq: true  = image uploads go through RabbitMQ to rabbitmq:upload-worker.
    |           false = images are uploaded to Google Drive inside the request;
    |                   no broker and no worker are needed.
    |
    */
    'redis' => (bool) env('REDIS_ENABLED', false),
    'rabbitmq' => (bool) env('RABBITMQ_ENABLED', false),
];

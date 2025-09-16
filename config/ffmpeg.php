<?php

return [
    /*
    |--------------------------------------------------------------------------
    | FFmpeg Binary Path
    |--------------------------------------------------------------------------
    |
    | The path to the FFmpeg binary. In production, this will be relative to
    | the application's base path.
    |
    */
    'binary_path' => env('FFMPEG_BINARY', base_path('bin/ffmpeg')),

    /*
    |--------------------------------------------------------------------------
    | FFmpeg Timeout
    |--------------------------------------------------------------------------
    |
    | The maximum number of seconds to wait for FFmpeg operations to complete
    |
    */
    'timeout' => env('FFMPEG_TIMEOUT', 3600),
];

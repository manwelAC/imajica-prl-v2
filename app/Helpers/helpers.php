<?php

if (!function_exists('asset_with_env')) {
    function asset_with_env($path)
    {
        // Remove 'public/' prefix if it exists
        $path = preg_replace('#^public/#', '', ltrim($path, '/'));
        
        // Check if we're using a custom asset URL (like a CDN)
        $assetUrl = env('ASSET_URL');
        if ($assetUrl) {
            return rtrim($assetUrl, '/') . '/' . $path;
        }
        
        // Get the application URL
        $appUrl = rtrim(config('app.url'), '/');
        
        // Always prepend /public/ in the path
        return $appUrl . '/public/' . $path;
    }
}
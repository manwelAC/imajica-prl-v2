<?php

$os = PHP_OS_FAMILY;
$binDir = __DIR__ . '/../bin';
$ffmpegSource = __DIR__ . '/../ffmpeg-zip/ffmpeg-7.1.1-essentials_build/bin/ffmpeg' . ($os === 'Windows' ? '.exe' : '');

// Create bin directory if it doesn't exist
if (!is_dir($binDir)) {
    mkdir($binDir, 0755, true);
}

// Copy ffmpeg to bin directory
$ffmpegDest = $binDir . '/ffmpeg' . ($os === 'Windows' ? '.exe' : '');
if (file_exists($ffmpegSource)) {
    copy($ffmpegSource, $ffmpegDest);
    chmod($ffmpegDest, 0755);
    echo "FFmpeg copied to bin directory successfully.\n";
} else {
    echo "FFmpeg source not found. Please ensure ffmpeg is available in ffmpeg-zip directory or install it system-wide.\n";
}

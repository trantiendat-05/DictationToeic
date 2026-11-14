<?php
/**
 * Audio Streaming Helper with HTTP Range Support
 */

class AudioStreamer {
    public static function stream(string $test, string $file): void {
        // Bảo vệ chống directory traversal
        $safeTest = basename($test);
        $safeFile = basename($file);
        
        $baseDirClips = realpath(__DIR__ . '/../AUDIO_CLIPS');
        $baseDirAudio = realpath(__DIR__ . '/../AUDIO');

        $filePath = null;
        if ($baseDirClips && file_exists($baseDirClips . '/' . $safeTest . '/' . $safeFile)) {
            $filePath = realpath($baseDirClips . '/' . $safeTest . '/' . $safeFile);
        } elseif ($baseDirAudio && file_exists($baseDirAudio . '/' . $safeTest . '/' . $safeFile)) {
            $filePath = realpath($baseDirAudio . '/' . $safeTest . '/' . $safeFile);
        }

        if (!$filePath || !file_exists($filePath)) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            echo "Audio file not found: " . htmlspecialchars($safeFile);
            exit;
        }

        $size = filesize($filePath);
        $length = $size;
        $start = 0;
        $end = $size - 1;

        header('Content-Type: audio/mpeg');
        header('Cache-Control: public, max-age=86400');
        header('Accept-Ranges: bytes');

        if (isset($_SERVER['HTTP_RANGE'])) {
            $range = $_SERVER['HTTP_RANGE'];
            if (preg_match('/bytes=\h*(\d+)-(\d*)[\D.*]?/i', $range, $matches)) {
                $start = (int)$matches[1];
                if (!empty($matches[2])) {
                    $end = (int)$matches[2];
                }
            }
            if ($start > $end || $start >= $size) {
                http_response_code(416);
                header("Content-Range: bytes */$size");
                exit;
            }
            $length = $end - $start + 1;
            http_response_code(206);
            header("Content-Range: bytes $start-$end/$size");
        }

        header("Content-Length: $length");

        $fp = fopen($filePath, 'rb');
        fseek($fp, $start);
        $buffer = 1024 * 64;
        while (!feof($fp) && ($pos = ftell($fp)) <= $end) {
            if ($pos + $buffer > $end) {
                $buffer = $end - $pos + 1;
            }
            echo fread($fp, $buffer);
            flush();
        }
        fclose($fp);
        exit;
    }
}

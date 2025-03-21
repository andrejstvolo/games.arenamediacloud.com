<?php

namespace App\Services;

use App\Models\ClipDownload;
use App\Models\Highlight;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use FFMpeg\FFMpeg;
use FFMpeg\Coordinate\TimeCode;
use FFMpeg\Format\Video\X264;

class ClipDownloadService
{
    protected $ffmpeg;
    protected $storagePath;
    protected $tempPath;

    public function __construct()
    {
        $this->ffmpeg = FFMpeg::create();
        $this->storagePath = config('services.clip_downloads.storage_path', 'clips');
        $this->tempPath = storage_path('app/temp');
        Storage::makeDirectory($this->tempPath);
    }

    public function createDownloadRequest($userId, $highlightId, $format = 'mp4', $quality = 'high', $expiresIn = null)
    {
        return ClipDownload::createDownloadRequest($userId, $highlightId, $format, $quality, $expiresIn);
    }

    public function processPendingDownloads()
    {
        $pendingDownloads = ClipDownload::pending()
            ->valid()
            ->get();

        foreach ($pendingDownloads as $download) {
            try {
                $this->processDownload($download);
            } catch (\Exception $e) {
                Log::error('Failed to process clip download: ' . $e->getMessage(), [
                    'download_id' => $download->id,
                    'highlight_id' => $download->highlight_id
                ]);
                $download->markAsFailed($e->getMessage());
            }
        }
    }

    protected function processDownload(ClipDownload $download)
    {
        $download->markAsProcessing();
        $highlight = $download->highlight;

        // Download source video
        $sourcePath = $this->downloadSourceVideo($highlight->video_url);
        
        // Process video based on format and quality
        $processedPath = $this->processVideo(
            $sourcePath,
            $download->format,
            $download->quality
        );

        // Store processed video
        $storagePath = $this->storeProcessedVideo($processedPath, $download);

        // Update download record
        $download->markAsReady(
            $storagePath,
            Storage::size($storagePath)
        );

        // Cleanup temporary files
        $this->cleanupTempFiles($sourcePath, $processedPath);
    }

    protected function downloadSourceVideo($url)
    {
        $tempFile = $this->tempPath . '/' . uniqid() . '.mp4';
        file_put_contents($tempFile, file_get_contents($url));
        return $tempFile;
    }

    protected function processVideo($sourcePath, $format, $quality)
    {
        $video = $this->ffmpeg->open($sourcePath);
        $outputPath = $this->tempPath . '/' . uniqid() . '.' . $format;

        // Configure video format based on quality
        $format = $this->getVideoFormat($quality);

        // Process video
        $video->save($format, $outputPath);

        return $outputPath;
    }

    protected function getVideoFormat($quality)
    {
        switch ($quality) {
            case 'low':
                return (new X264('aac', 'libx264'))
                    ->setKiloBitrate(500)
                    ->setAudioKiloBitrate(128);
            case 'medium':
                return (new X264('aac', 'libx264'))
                    ->setKiloBitrate(1000)
                    ->setAudioKiloBitrate(192);
            case 'high':
            default:
                return (new X264('aac', 'libx264'))
                    ->setKiloBitrate(2000)
                    ->setAudioKiloBitrate(256);
        }
    }

    protected function storeProcessedVideo($processedPath, ClipDownload $download)
    {
        $filename = sprintf(
            '%s_%s_%s.%s',
            $download->highlight_id,
            $download->quality,
            uniqid(),
            $download->format
        );

        $storagePath = $this->storagePath . '/' . $filename;
        Storage::putFileAs(
            $this->storagePath,
            $processedPath,
            $filename
        );

        return $storagePath;
    }

    protected function cleanupTempFiles(...$files)
    {
        foreach ($files as $file) {
            if (file_exists($file)) {
                unlink($file);
            }
        }
    }

    public function getDownloadStream(ClipDownload $download)
    {
        if (!$download->isReady()) {
            throw new \Exception('Download is not ready');
        }

        if ($download->isExpired()) {
            throw new \Exception('Download has expired');
        }

        $download->markAsDownloaded();
        return Storage::download($download->file_path);
    }

    public function cleanupExpiredDownloads()
    {
        $expiredDownloads = ClipDownload::expired()->get();
        
        foreach ($expiredDownloads as $download) {
            if ($download->file_path) {
                Storage::delete($download->file_path);
            }
            $download->delete();
        }
    }

    public function getDownloadStats($userId)
    {
        return [
            'total_downloads' => ClipDownload::where('user_id', $userId)->count(),
            'completed_downloads' => ClipDownload::where('user_id', $userId)
                ->whereNotNull('downloaded_at')
                ->count(),
            'pending_downloads' => ClipDownload::where('user_id', $userId)
                ->where('status', 'pending')
                ->count(),
            'failed_downloads' => ClipDownload::where('user_id', $userId)
                ->where('status', 'failed')
                ->count(),
            'total_size' => ClipDownload::where('user_id', $userId)
                ->whereNotNull('file_size')
                ->sum('file_size')
        ];
    }
} 
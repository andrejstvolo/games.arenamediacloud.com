<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClipDownload;
use App\Models\Highlight;
use App\Services\ClipDownloadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ClipDownloadController extends Controller
{
    protected $clipDownloadService;

    public function __construct(ClipDownloadService $clipDownloadService)
    {
        $this->clipDownloadService = $clipDownloadService;
    }

    public function requestDownload(Request $request, Highlight $highlight)
    {
        $request->validate([
            'format' => 'nullable|in:mp4,mov,webm',
            'quality' => 'nullable|in:low,medium,high',
            'expires_in' => 'nullable|integer|min:1|max:168' // Max 1 week
        ]);

        try {
            $download = $this->clipDownloadService->createDownloadRequest(
                $request->user()->id,
                $highlight->id,
                $request->format ?? 'mp4',
                $request->quality ?? 'high',
                $request->expires_in ? now()->addHours($request->expires_in) : null
            );

            return response()->json([
                'message' => 'Download request created successfully',
                'data' => [
                    'download_id' => $download->id,
                    'status' => $download->status,
                    'download_url' => $download->getDownloadUrl()
                ]
            ], 201);
        } catch (\Exception $e) {
            Log::error('Failed to create download request: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to create download request',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getStatus(ClipDownload $download)
    {
        $this->authorize('view', $download);

        return response()->json([
            'data' => [
                'status' => $download->status,
                'format' => $download->format,
                'quality' => $download->quality,
                'file_size' => $download->file_size,
                'expires_at' => $download->expires_at,
                'downloaded_at' => $download->downloaded_at,
                'error_message' => $download->error_message,
                'download_url' => $download->isReady() ? $download->getDownloadUrl() : null
            ]
        ]);
    }

    public function download(ClipDownload $download)
    {
        $this->authorize('download', $download);

        try {
            return $this->clipDownloadService->getDownloadStream($download);
        } catch (\Exception $e) {
            Log::error('Failed to process download: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to process download',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getDownloads(Request $request)
    {
        $downloads = ClipDownload::where('user_id', $request->user()->id)
            ->with(['highlight'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return response()->json([
            'data' => $downloads
        ]);
    }

    public function getStats(Request $request)
    {
        $stats = $this->clipDownloadService->getDownloadStats($request->user()->id);

        return response()->json([
            'data' => $stats
        ]);
    }

    public function cancelDownload(ClipDownload $download)
    {
        $this->authorize('delete', $download);

        try {
            if ($download->file_path) {
                Storage::delete($download->file_path);
            }
            $download->delete();

            return response()->json([
                'message' => 'Download cancelled successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to cancel download: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to cancel download',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 
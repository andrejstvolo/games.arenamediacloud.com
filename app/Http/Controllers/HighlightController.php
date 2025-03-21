<?php

namespace App\Http\Controllers;

use App\Models\Highlight;
use App\Services\HighlightProcessingService;
use App\Services\SocialMediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Exception;

class HighlightController extends Controller
{
    protected $processingService;
    protected $socialMediaService;

    public function __construct(
        HighlightProcessingService $processingService,
        SocialMediaService $socialMediaService
    ) {
        $this->processingService = $processingService;
        $this->socialMediaService = $socialMediaService;
    }

    /**
     * Process a highlight
     */
    public function process(Request $request, Highlight $highlight)
    {
        try {
            $this->authorize('process', $highlight);
            
            $result = $this->processingService->processHighlight($highlight);

            return response()->json([
                'success' => true,
                'message' => 'Highlight processing started',
                'data' => $result
            ]);
        } catch (Exception $e) {
            Log::error("Failed to process highlight {$highlight->id}: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to process highlight',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Handle processing completion webhook
     */
    public function processingComplete(Request $request)
    {
        try {
            $data = $request->validate([
                'highlight_id' => 'required|exists:highlights,id',
                'clip_url' => 'required|url',
                'thumbnail_url' => 'required|url',
                'output_data' => 'required|array'
            ]);

            $result = $this->processingService->handleProcessingComplete($data);

            return response()->json([
                'success' => $result,
                'message' => $result ? 'Processing completion handled' : 'Failed to handle processing completion'
            ]);
        } catch (Exception $e) {
            Log::error('Failed to handle highlight processing completion: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to handle processing completion',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Handle processing failure webhook
     */
    public function processingFailed(Request $request)
    {
        try {
            $data = $request->validate([
                'highlight_id' => 'required|exists:highlights,id',
                'error' => 'required|string'
            ]);

            $result = $this->processingService->handleProcessingFailed($data);

            return response()->json([
                'success' => $result,
                'message' => $result ? 'Processing failure handled' : 'Failed to handle processing failure'
            ]);
        } catch (Exception $e) {
            Log::error('Failed to handle highlight processing failure: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to handle processing failure',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Export highlight to social media platforms
     */
    public function export(Request $request, Highlight $highlight)
    {
        try {
            $this->authorize('export', $highlight);

            $request->validate([
                'platforms' => 'required|array',
                'platforms.*' => 'required|string|in:facebook,twitter,instagram,youtube'
            ]);

            $result = $this->processingService->exportHighlight($highlight, $request->platforms);

            return response()->json([
                'success' => true,
                'message' => 'Highlight export started',
                'data' => $result
            ]);
        } catch (Exception $e) {
            Log::error("Failed to export highlight {$highlight->id}: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to export highlight',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Share highlight to social media
     */
    public function share(Request $request, Highlight $highlight)
    {
        try {
            $this->authorize('share', $highlight);

            $request->validate([
                'platform' => 'required|string|in:facebook,twitter,instagram,youtube',
                'include_video' => 'boolean',
                'include_thumbnail' => 'boolean'
            ]);

            $result = $this->socialMediaService->shareHighlight(
                $highlight,
                $request->platform,
                [
                    'include_video' => $request->include_video ?? true,
                    'include_thumbnail' => $request->include_thumbnail ?? true
                ]
            );

            return response()->json([
                'success' => true,
                'message' => 'Highlight shared successfully',
                'data' => $result
            ]);
        } catch (Exception $e) {
            Log::error("Failed to share highlight {$highlight->id}: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to share highlight',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 
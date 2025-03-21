<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\Caption;
use App\Services\CaptionService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class CaptionController extends Controller
{
    protected $captionService;

    public function __construct(CaptionService $captionService)
    {
        $this->captionService = $captionService;
    }

    /**
     * Create a new caption request for a game.
     */
    public function create(Request $request, Game $game): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'language' => 'nullable|string|in:en,es,fr,de,it,pt,ru,zh,ja,ko',
                'format' => 'nullable|string|in:srt,vtt,json',
                'settings' => 'nullable|array',
                'settings.model' => 'nullable|string|in:small,medium,large',
                'settings.punctuation' => 'nullable|boolean',
                'settings.profanity_filter' => 'nullable|boolean',
                'settings.speaker_detection' => 'nullable|boolean',
                'settings.confidence_threshold' => 'nullable|numeric|min:0|max:1',
                'settings.max_speakers' => 'nullable|integer|min:1|max:10',
                'settings.custom_vocabulary' => 'nullable|array',
                'settings.post_processing' => 'nullable|boolean'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $caption = $this->captionService->createCaption($game, $request->all());

            return response()->json([
                'message' => 'Caption request created successfully',
                'data' => $caption
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error creating caption request',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get the status of a caption request.
     */
    public function getStatus(Caption $caption): JsonResponse
    {
        try {
            $status = $this->captionService->getStatus($caption);

            return response()->json([
                'data' => $status
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error getting caption status',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Download a caption file.
     */
    public function download(Caption $caption): JsonResponse
    {
        try {
            if (!$caption->isReady()) {
                return response()->json([
                    'message' => 'Caption is not ready for download'
                ], 400);
            }

            $url = Storage::url($caption->caption_file_url);

            return response()->json([
                'data' => [
                    'download_url' => $url
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error generating download URL',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete a caption and its associated files.
     */
    public function delete(Caption $caption): JsonResponse
    {
        try {
            $success = $this->captionService->deleteCaption($caption);

            if (!$success) {
                return response()->json([
                    'message' => 'Error deleting caption'
                ], 500);
            }

            return response()->json([
                'message' => 'Caption deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error deleting caption',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * List captions for a game.
     */
    public function list(Game $game): JsonResponse
    {
        try {
            $captions = $game->captions()
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json([
                'data' => $captions
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error listing captions',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 
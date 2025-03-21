<?php

namespace App\Services;

use Exception;

class OverlayService {
    private $overlaysPath = __DIR__ . '/../../overlays/';
    private $assetsPath = __DIR__ . '/../../assets/';

    /**
     * Get available overlay templates
     */
    public function getTemplates(): array {
        return [
            'score_bug' => [
                'name' => 'Score Bug',
                'file' => 'score_bug_overlay.php',
                'preview' => '/assets/overlays/score_bug_preview.png',
                'settings' => [
                    'position' => ['top-left', 'top-right', 'bottom-left', 'bottom-right'],
                    'style' => ['minimal', 'standard', 'detailed'],
                    'show_time' => true,
                    'show_period' => true
                ]
            ],
            'player_lineup' => [
                'name' => 'Player Lineup',
                'file' => 'player_lineup_overlay.php',
                'preview' => '/assets/overlays/player_lineup_preview.png',
                'settings' => [
                    'layout' => ['horizontal', 'vertical'],
                    'show_stats' => true,
                    'show_photos' => true
                ]
            ],
            'game_overlay' => [
                'name' => 'Game Overlay',
                'file' => 'game_overlay.php',
                'preview' => '/assets/overlays/game_overlay_preview.png',
                'settings' => [
                    'theme' => ['default', 'dark', 'light'],
                    'show_sponsors' => true,
                    'show_social' => true
                ]
            ],
            'pregame' => [
                'name' => 'Pre-game',
                'file' => 'pregame_overlay.php',
                'preview' => '/assets/overlays/pregame_preview.png',
                'settings' => [
                    'countdown' => true,
                    'show_rosters' => true,
                    'show_previous_matches' => true
                ]
            ],
            'team_stats' => [
                'name' => 'Team Stats',
                'file' => 'team_stats_overlay.php',
                'preview' => '/assets/overlays/team_stats_preview.png',
                'settings' => [
                    'stats_type' => ['basic', 'detailed', 'full'],
                    'update_frequency' => 30,
                    'animation' => true
                ]
            ],
            'match_finished' => [
                'name' => 'Match Finished',
                'file' => 'match_finished_overlay.php',
                'preview' => '/assets/overlays/match_finished_preview.png',
                'settings' => [
                    'show_highlights' => true,
                    'show_mvp' => true,
                    'show_next_match' => true
                ]
            ]
        ];
    }

    /**
     * Get overlay settings for a game
     */
    public function getGameOverlays(string $gameId): array {
        $broadcastService = new BroadcastService();
        $games = $broadcastService->loadGames();
        
        foreach ($games['games'] as $game) {
            if ($game['id'] === $gameId) {
                return $game['overlays'];
            }
        }
        
        throw new Exception('Game not found');
    }

    /**
     * Update overlay settings for a game
     */
    public function updateGameOverlays(string $gameId, array $settings): bool {
        $broadcastService = new BroadcastService();
        $games = $broadcastService->loadGames();
        
        foreach ($games['games'] as &$game) {
            if ($game['id'] === $gameId) {
                $game['overlays'] = array_merge($game['overlays'], $settings);
                return $broadcastService->saveGames($games);
            }
        }
        
        throw new Exception('Game not found');
    }

    /**
     * Generate overlay HTML
     */
    public function generateOverlay(string $type, array $data): string {
        $templates = $this->getTemplates();
        
        if (!isset($templates[$type])) {
            throw new Exception('Invalid overlay type');
        }

        $template = $templates[$type];
        $filePath = $this->overlaysPath . $template['file'];
        
        if (!file_exists($filePath)) {
            throw new Exception('Overlay template not found');
        }

        // Extract data for the template
        extract($data);
        
        // Start output buffering
        ob_start();
        
        // Include the template
        include $filePath;
        
        // Get the buffer contents and clean the buffer
        return ob_get_clean();
    }

    /**
     * Upload overlay asset
     */
    public function uploadAsset(string $type, array $file): string {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        
        if (!in_array($file['type'], $allowedTypes)) {
            throw new Exception('Invalid file type');
        }

        $targetDir = $this->assetsPath . $type . '/';
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $filename = uniqid() . '_' . basename($file['name']);
        $targetPath = $targetDir . $filename;

        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
            return '/assets/' . $type . '/' . $filename;
        }

        throw new Exception('Failed to upload file');
    }

    /**
     * Delete overlay asset
     */
    public function deleteAsset(string $path): bool {
        $fullPath = $this->assetsPath . str_replace('/assets/', '', $path);
        
        if (file_exists($fullPath)) {
            return unlink($fullPath);
        }
        
        return false;
    }

    /**
     * Get custom CSS for overlays
     */
    public function getCustomCSS(string $gameId): string {
        $cssFile = $this->overlaysPath . 'custom/' . $gameId . '.css';
        
        if (file_exists($cssFile)) {
            return file_get_contents($cssFile);
        }
        
        return '';
    }

    /**
     * Save custom CSS for overlays
     */
    public function saveCustomCSS(string $gameId, string $css): bool {
        $customDir = $this->overlaysPath . 'custom/';
        if (!is_dir($customDir)) {
            mkdir($customDir, 0755, true);
        }

        return file_put_contents($customDir . $gameId . '.css', $css) !== false;
    }
} 
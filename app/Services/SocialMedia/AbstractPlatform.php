<?php

namespace App\Services\SocialMedia;

abstract class AbstractPlatform
{
    protected $config;
    protected $client;

    public function __construct(array $config)
    {
        $this->config = $config;
        $this->initializeClient();
    }

    /**
     * Initialize the platform-specific client
     */
    abstract protected function initializeClient();

    /**
     * Share content to the platform
     */
    abstract public function share(array $content): array;

    /**
     * Upload media to the platform
     */
    abstract protected function uploadMedia(string $filePath, array $options = []): string;

    /**
     * Validate platform configuration
     */
    protected function validateConfig(): bool
    {
        $required = $this->getRequiredConfig();
        foreach ($required as $key) {
            if (!isset($this->config[$key]) || empty($this->config[$key])) {
                throw new \Exception("Missing required configuration for {$key}");
            }
        }
        return true;
    }

    /**
     * Get required configuration keys
     */
    abstract protected function getRequiredConfig(): array;

    /**
     * Format content for the platform
     */
    protected function formatContent(array $content): array
    {
        return [
            'text' => $this->formatText($content['text']),
            'media' => $content['media'],
            'metadata' => $content['metadata']
        ];
    }

    /**
     * Format text according to platform requirements
     */
    abstract protected function formatText(string $text): string;
} 
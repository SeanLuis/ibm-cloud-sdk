<?php

namespace Sean\IbmPhpSdk\IBMCloud\WatsonX\TextExtraction;

use Sean\IbmPhpSdk\IBMCloud\WatsonX\Foundation\WatsonXService;
use Sean\IbmPhpSdk\IBMCloud\COS\CloudObjectStorage;
use Sean\IbmPhpSdk\IBMCloud\WatsonX\TextExtraction\Params\ExtractionParams;
use Sean\IbmPhpSdk\IBMCloud\Helpers\Endpoints;
use Sean\IbmPhpSdk\IBMCloud\Helpers\Config;

/**
 * WatsonX Text Extraction Service with Cloud Object Storage Integration
 * 
 * Provides text extraction using IBM COS for file storage and WatsonX for processing
 */
class TextExtraction extends WatsonXService
{
    private string $projectId;
    private CloudObjectStorage $cos;
    private string $bucket;
    private ?string $connectionAssetId;

    /**
     * Constructor
     * 
     * @param string $token IBM Cloud access token
     * @param string $projectId WatsonX project ID
     * @param CloudObjectStorage $cos Cloud Object Storage instance
     * @param string $bucket COS bucket name
     * @param string|null $connectionAssetId Connection asset ID (optional)
     * @param string $url WatsonX URL (default: https://us-south.ml.cloud.ibm.com)
     */
    public function __construct(
        string $token, 
        string $projectId, 
        CloudObjectStorage $cos, 
        string $bucket,
        ?string $connectionAssetId = null,
        string $url = 'https://us-south.ml.cloud.ibm.com'
    ) {
        parent::__construct($token, $url);
        $this->projectId = $projectId;
        $this->cos = $cos;
        $this->bucket = $bucket;
        $this->connectionAssetId = $connectionAssetId;
    }


    /**
     * Get current connection asset ID
     * 
     * @return string|null Current connection asset ID or null if not set
     */
    public function getConnectionAssetId(): ?string
    {
        return $this->connectionAssetId;
    }

    /**
     * Set connection asset ID manually
     * 
     * @param string $connectionAssetId Connection asset ID to use
     * @return void
     */
    public function setConnectionAssetId(string $connectionAssetId): void
    {
        $this->connectionAssetId = $connectionAssetId;
    }

    /**
     * Check if connection asset is available
     * 
     * @return bool True if connection asset ID is set, false otherwise
     */
    public function hasConnection(): bool
    {
        return $this->connectionAssetId !== null;
    }

    /**
     * Get connection information (if available)
     * 
     * @return array Connection status and information
     */
    public function getConnectionInfo(): array
    {
        return [
            'has_connection' => $this->hasConnection(),
            'connection_asset_id' => $this->connectionAssetId,
            'bucket' => $this->bucket,
            'project_id' => $this->projectId,
            'status' => $this->hasConnection() ? 'ready' : 'no_connection'
        ];
    }


    /**
     * Extract text from uploaded file using COS and WatsonX
     * 
     * @param string $fileContent File content (binary or base64)
     * @param string $fileName Original file name
     * @param array $parameters Optional extraction parameters
     * @param bool $cleanup Whether to delete files from COS after extraction
     * @return string Extracted text content
     * @throws \Exception
     */
    public function extractTextFromFile(
        string $fileContent, 
        string $fileName, 
        array $parameters = [], 
        bool $cleanup = true
    ): string {
        $cosFileName = $this->generateUniqueFileName($fileName);
        $resultsPath = $cosFileName . '_text_extraction_result/';

        try {
            // 1. Upload file to COS
            echo "Uploading file to COS: {$cosFileName}\n";
            $uploadSuccess = $this->cos->putObject($this->bucket, $cosFileName, $fileContent);
            
            if (!$uploadSuccess) {
                throw new \Exception('Failed to upload file to Cloud Object Storage');
            }

            // 2. Start text extraction
            echo "Starting text extraction...\n";
            $extractionResult = $this->startExtractionWithCOS($cosFileName, $resultsPath, $parameters);
            
            if (!isset($extractionResult['metadata']['id'])) {
                throw new \Exception('Failed to start text extraction: ' . json_encode($extractionResult));
            }

            $requestId = $extractionResult['metadata']['id'];
            echo "Extraction request ID: {$requestId}\n";

            // 3. Wait for completion
            echo "Waiting for extraction to complete...\n";
            $completedResult = $this->waitForCompletion($requestId, 300, 5);

            // 4. Download results from COS
            echo "Downloading results from COS...\n";
            $extractedText = $this->downloadResults($resultsPath);

            // 5. Cleanup COS files if requested
            if ($cleanup) {
                echo "Cleaning up COS files...\n";
                $this->cleanupCOSFiles($cosFileName, $resultsPath);
            }

            return $extractedText;

        } catch (\Exception $e) {
            // Cleanup on error
            if ($cleanup) {
                $this->cleanupCOSFiles($cosFileName, $resultsPath);
            }
            throw $e;
        }
    }

    /**
     * Start extraction with COS connection assets
     * 
     * @param string $cosFileName File name in COS
     * @param string $resultsPath Results path in COS
     * @param array $parameters Extraction parameters
     * @return array Extraction response
     * @throws \Exception
     */
    private function startExtractionWithCOS(string $cosFileName, string $resultsPath, array $parameters): array
    {
        if (!$this->connectionAssetId) {
            throw new \Exception('Connection asset ID is required for COS integration');
        }

        $endpoint = Endpoints::getTextExtractions();

        // Document reference (source file in COS)
        $documentReference = [
            'type' => 'connection_asset',
            'connection' => [
                'id' => $this->connectionAssetId
            ],
            'location' => [
                'bucket' => $this->bucket,
                'path' => $cosFileName,
                'file_name' => $cosFileName  // Required by API
            ]
        ];

        // Results reference (where to store results in COS)
        $resultsReference = [
            'type' => 'connection_asset',
            'connection' => [
                'id' => $this->connectionAssetId
            ],
            'location' => [
                'bucket' => $this->bucket,
                'path' => $resultsPath,
                'file_name' => $resultsPath  // Required by API
            ]
        ];

        // Default parameters if none provided
        if (empty($parameters)) {
            $parameters = [
                'requested_outputs' => ['md'],
                'mode' => 'high_quality',
                'ocr_mode' => 'enabled'
            ];
        }

        $requestData = [
            'project_id' => $this->projectId,
            'document_reference' => $documentReference,
            'results_reference' => $resultsReference,
            'parameters' => $parameters
        ];

        // Debug: Show request data
        echo "DEBUG: API Request JSON:\n" . json_encode($requestData, JSON_PRETTY_PRINT) . "\n\n";

        return $this->post($endpoint, $requestData);
    }

    /**
     * Download extraction results from COS
     * 
     * @param string $resultsPath Results path in COS
     * @return string Extracted text
     * @throws \Exception
     */
    private function downloadResults(string $resultsPath): string
    {
        // Try to download the markdown result file
        $markdownFile = $resultsPath . 'assembly.md';
        
        try {
            $extractedText = $this->cos->getObject($this->bucket, $markdownFile);
            
            if (empty($extractedText)) {
                throw new \Exception('Downloaded file is empty');
            }
            
            return $extractedText;
            
        } catch (\Exception $e) {
            // If markdown fails, try assembly.json
            $jsonFile = $resultsPath . 'assembly.json';
            
            try {
                $jsonContent = $this->cos->getObject($this->bucket, $jsonFile);
                $jsonData = json_decode($jsonContent, true);
                
                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw new \Exception('Invalid JSON in assembly file');
                }
                
                return $this->extractTextFromAssemblyJSON($jsonData);
                
            } catch (\Exception $jsonError) {
                throw new \Exception("Failed to download results: MD error: {$e->getMessage()}, JSON error: {$jsonError->getMessage()}");
            }
        }
    }

    /**
     * Extract text from assembly JSON format
     * 
     * @param array $assemblyData Assembly JSON data
     * @return string Extracted text
     */
    private function extractTextFromAssemblyJSON(array $assemblyData): string
    {
        $text = '';
        
        if (isset($assemblyData['elements'])) {
            foreach ($assemblyData['elements'] as $element) {
                if (isset($element['text'])) {
                    $text .= $element['text'] . "\n";
                }
            }
        }
        
        return trim($text);
    }

    /**
     * Clean up COS files after extraction
     * 
     * @param string $cosFileName Original file name in COS
     * @param string $resultsPath Results path in COS
     */
    private function cleanupCOSFiles(string $cosFileName, string $resultsPath): void
    {
        try {
            // Delete original file
            $this->cos->deleteObject($this->bucket, $cosFileName);
            
            // Delete result files
            $resultFiles = ['assembly.md', 'assembly.json'];
            foreach ($resultFiles as $file) {
                try {
                    $this->cos->deleteObject($this->bucket, $resultsPath . $file);
                } catch (\Exception $e) {
                    // Ignore individual file deletion errors
                }
            }
            
        } catch (\Exception $e) {
            // Log cleanup errors but don't throw
            error_log("COS cleanup warning: " . $e->getMessage());
        }
    }

    /**
     * Generate unique file name for COS
     * 
     * @param string $originalFileName Original file name
     * @return string Unique file name
     */
    private function generateUniqueFileName(string $originalFileName): string
    {
        $timestamp = time();
        $random = bin2hex(random_bytes(4));
        $extension = pathinfo($originalFileName, PATHINFO_EXTENSION);
        $baseName = pathinfo($originalFileName, PATHINFO_FILENAME);
        
        // Sanitize filename
        $baseName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $baseName);
        
        return "{$baseName}_{$timestamp}_{$random}" . ($extension ? ".{$extension}" : '');
    }

    /**
     * Wait for extraction to complete with detailed status updates
     * 
     * @param string $requestId Extraction request ID
     * @param int $maxWaitSeconds Maximum time to wait in seconds
     * @param int $pollInterval Polling interval in seconds
     * @return array Completed extraction results
     * @throws \Exception
     */
    public function waitForCompletion(string $requestId, int $maxWaitSeconds = 300, int $pollInterval = 5): array
    {
        $startTime = time();
        $lastStatus = '';
        
        while ((time() - $startTime) < $maxWaitSeconds) {
            $request = $this->getExtractionRequest($requestId);
            
            if (isset($request['entity']['results']['status'])) {
                $status = $request['entity']['results']['status'];
                $pagesProcessed = $request['entity']['results']['number_pages_processed'] ?? 0;
                
                if ($status !== $lastStatus) {
                    echo "Status: {$status}, Pages processed: {$pagesProcessed}\n";
                    $lastStatus = $status;
                }
                
                if ($status === 'completed') {
                    echo "✓ Extraction completed successfully!\n";
                    return $request;
                } elseif ($status === 'failed') {
                    throw new \Exception('Text extraction failed: ' . json_encode($request));
                }
            }
            
            sleep($pollInterval);
        }
        
        throw new \Exception("Text extraction timeout after {$maxWaitSeconds} seconds");
    }

    /**
     * Get text extraction request by ID
     * 
     * @param string $requestId Extraction request ID
     * @return array Extraction request details
     * @throws \Exception
     */
    public function getExtractionRequest(string $requestId): array
    {
        $endpoint = Endpoints::getTextExtractionById($requestId, $this->projectId);
        return $this->get($endpoint);
    }

    /**
     * List all text extraction requests
     * 
     * @param int $limit Maximum number of requests to return
     * @return array List of extraction requests
     * @throws \Exception
     */
    public function listExtractionRequests(int $limit = 100): array
    {
        $queryParams = [
            'project_id' => $this->projectId,
            'limit' => $limit
        ];
        
        $endpoint = Endpoints::getTextExtractions() . '&' . http_build_query($queryParams);
        return $this->get($endpoint);
    }

    /**
     * Delete extraction request
     * 
     * @param string $requestId Extraction request ID
     * @return array Deletion response
     * @throws \Exception
     */
    public function deleteExtractionRequest(string $requestId): array
    {
        $endpoint = Endpoints::getTextExtractionById($requestId, $this->projectId);
        return $this->delete($endpoint);
    }

    /**
     * Create from configuration
     * 
     * @param string $serviceName Configuration key
     * @return static
     * @throws \Exception
     */
    public static function createFromConfig(string $serviceName): static
    {
        $config = Config::getCredentials();
        
        if (!isset($config[$serviceName])) {
            throw new \Exception("Configuration for '{$serviceName}' not found");
        }
        
        $serviceConfig = $config[$serviceName];
        $cosConfig = $config['cos'] ?? [];
        
        // Required WatsonX configuration
        $watsonxRequired = ['api_key', 'url', 'project_id'];
        foreach ($watsonxRequired as $key) {
            if (!isset($serviceConfig[$key])) {
                throw new \Exception("Missing required WatsonX configuration: {$key}");
            }
        }
        
        // Required COS configuration
        $cosRequired = ['api_key', 'url', 'instance_id', 'bucket'];
        foreach ($cosRequired as $key) {
            if (!isset($cosConfig[$key])) {
                throw new \Exception("Missing required COS configuration: {$key}");
            }
        }

        // Create COS instance
        $cos = new CloudObjectStorage(
            $serviceConfig['api_key'], // Use same API key for COS
            $cosConfig['instance_id'],
            $cosConfig['url']
        );

        $instance = new static(
            $serviceConfig['api_key'],
            $serviceConfig['project_id'],
            $cos,
            $cosConfig['bucket'],
            $serviceConfig['url']
        );
        
        // Set connection asset ID if provided in config
        if (isset($serviceConfig['connection_asset_id'])) {
            $instance->setConnectionAssetId($serviceConfig['connection_asset_id']);
        }
        
        return $instance;
    }

    /**
     * Get service information
     * 
     * @return array
     */
    public function getServiceInfo(): array
    {
        return [
            'url' => $this->url,
            'project_id' => $this->projectId,
            'bucket' => $this->bucket,
            'connection_asset_id' => $this->connectionAssetId,
            'has_token' => !empty($this->token)
        ];
    }
}
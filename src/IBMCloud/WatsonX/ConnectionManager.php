<?php

namespace Sean\IbmPhpSdk\IBMCloud\WatsonX;

use Sean\IbmPhpSdk\IBMCloud\Helpers\HttpClient;

/**
 * IBM WatsonX Connection Manager
 * 
 * Manages Data Platform connections for WatsonX services including creation,
 * listing, searching, and caching. Handles the complexity of IBM Data Platform API
 * while providing a simple interface for connection management.
 * 
 * Key Features:
 * - Dynamic connection creation for COS buckets
 * - Connection search by name with local caching
 * - Automatic URL mapping between ML and Data Platform APIs
 * - Caching mechanism to avoid duplicate connections within session
 */
class ConnectionManager
{
    private string $token;
    private string $projectId;
    private string $mlUrl;
    
    /**
     * Local cache for created connections to avoid duplicates within session.
     * Format: ['projectId:connectionName' => 'connectionAssetId']
     * 
     * Note: Due to IBM API limitation, dynamically created connections may not
     * appear in listConnections() immediately, so we use local caching.
     */
    private static array $connectionCache = [];

    /**
     * Constructor
     * 
     * @param string $token IBM Cloud access token
     * @param string $projectId WatsonX project ID
     * @param string $mlUrl ML API URL (will be mapped to Data Platform URL)
     */
    public function __construct(string $token, string $projectId, string $mlUrl)
    {
        $this->token = $token;
        $this->projectId = $projectId;
        $this->mlUrl = $mlUrl;
    }

    /**
     * Create a dynamic data connection for COS bucket access.
     * Based on Python implementation from convert_docs.py
     * 
     * @param string $cosApiKey COS API key
     * @param string $cosAccessId COS access key ID  
     * @param string $cosSecretKey COS secret access key
     * @param string $cosEndpoint COS endpoint URL
     * @param string $bucket COS bucket name
     * @param string|null $connectionName Connection name (optional)
     * @return string|null Connection asset ID on success, null on failure
     */
    public function createDataConnection(
        string $cosApiKey,
        string $cosAccessId, 
        string $cosSecretKey,
        string $cosEndpoint,
        string $bucket,
        ?string $connectionName = null
    ): ?string {
        try {
            // Set default connection name if not provided
            if ($connectionName === null) {
                $connectionName = "Connection to {$bucket} bucket";
            }

            // Prepare connection metadata following IBM Data Platform API format
            $connectionMetaProps = [
                'name' => $connectionName,
                'datasource_type' => 'bluemixcloudobjectstorage',  // Fixed datasource type for COS
                'description' => "Connection to external bucket: {$bucket}",
                'properties' => [
                    'bucket' => $bucket,
                    'access_key' => $cosAccessId,
                    'secret_key' => $cosSecretKey,
                    'url' => $cosEndpoint  // Endpoint hostname
                ],
                'flags' => ['personal_credentials']  // Required for personal credentials
            ];

            // Create the connection
            $result = $this->createConnection($connectionMetaProps);
            
            if ($result) {
                // Debug: Log the full response to understand structure
                error_log("Connection creation response: " . json_encode($result));
                
                // Check for asset_id in different possible locations
                $connectionAssetId = $result['metadata']['asset_id'] 
                    ?? $result['metadata']['id'] 
                    ?? $result['id'] 
                    ?? null;
                
                if ($connectionAssetId) {
                    // Add to cache to avoid duplicates
                    $cacheKey = $this->projectId . ':' . $connectionName;
                    self::$connectionCache[$cacheKey] = $connectionAssetId;
                    
                    return $connectionAssetId;
                }
                
                error_log("Failed to extract connection ID from response");
            }
            
            return null;
            
        } catch (\Exception $e) {
            error_log("Error creating data connection: " . $e->getMessage());
            return null;
        }
    }

    /**
     * List all connections in the project.
     * 
     * @param int $limit Maximum number of connections to return
     * @return array List of connections
     * @throws \Exception
     */
    public function listConnections(int $limit = 100): array
    {
        try {
            $dataplatformUrl = $this->getDataPlatformUrl($this->mlUrl);
            $endpoint = '/v2/connections?project_id=' . urlencode($this->projectId) . '&limit=' . $limit;
            
            $response = $this->makeDataPlatformRequest('GET', $dataplatformUrl . $endpoint, []);
            
            return $response['resources'] ?? [];
            
        } catch (\Exception $e) {
            error_log("Failed to list connections: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Find connection by name.
     * 
     * Searches for existing connection by name. Due to IBM API limitations,
     * dynamically created connections may not appear in listings immediately.
     * This method uses local caching to find connections created in the same session.
     * 
     * @param string $name Connection name to search for
     * @return string|null Connection asset ID if found, null otherwise
     */
    public function findConnectionByName(string $name): ?string
    {
        // First check local cache
        $cacheKey = $this->projectId . ':' . $name;
        if (isset(self::$connectionCache[$cacheKey])) {
            error_log("Found connection '{$name}' in local cache: " . self::$connectionCache[$cacheKey]);
            return self::$connectionCache[$cacheKey];
        }
        
        try {
            $connections = $this->listConnections(100); // Max allowed by API
            
            foreach ($connections as $connection) {
                // Check different possible locations for name
                $connName = $connection['entity']['name'] 
                    ?? $connection['metadata']['name'] 
                    ?? $connection['name'] 
                    ?? null;
                
                if ($connName === $name) {
                    // Check different possible locations for ID
                    $connectionId = $connection['metadata']['asset_id'] 
                        ?? $connection['metadata']['id'] 
                        ?? $connection['id'] 
                        ?? null;
                    
                    if ($connectionId) {
                        // Add to cache
                        self::$connectionCache[$cacheKey] = $connectionId;
                        error_log("Found existing connection '{$name}' with ID: {$connectionId}");
                        return $connectionId;
                    }
                }
            }
            
            error_log("Connection with name '{$name}' not found");
            return null;
            
        } catch (\Exception $e) {
            error_log("Error finding connection by name: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get or create connection by name.
     * Searches for existing connection by name, creates new one if not found.
     * 
     * @param string $name Connection name
     * @param string $cosApiKey COS API key
     * @param string $cosAccessId COS access key ID
     * @param string $cosSecretKey COS secret access key
     * @param string $cosEndpoint COS endpoint URL
     * @param string $bucket COS bucket name
     * @return string|null Connection asset ID
     */
    public function getOrCreateConnection(
        string $name,
        string $cosApiKey,
        string $cosAccessId,
        string $cosSecretKey,
        string $cosEndpoint,
        string $bucket
    ): ?string {
        // First, try to find existing connection by name
        $existingId = $this->findConnectionByName($name);
        
        if ($existingId !== null) {
            error_log("Using existing connection '{$name}': {$existingId}");
            return $existingId;
        }
        
        // Connection not found, create new one
        error_log("Connection '{$name}' not found, creating new one...");
        
        $newId = $this->createDataConnection(
            $cosApiKey,
            $cosAccessId,
            $cosSecretKey,
            $cosEndpoint,
            $bucket,
            $name
        );
        
        if ($newId !== null) {
            error_log("Created new connection '{$name}': {$newId}");
        }
        
        return $newId;
    }

    /**
     * Create a connection using Data Platform API.
     * Connections API uses different base URL than ML API.
     * 
     * @param array $metaProps Connection metadata properties
     * @return array|null API response or null on failure
     */
    private function createConnection(array $metaProps): ?array
    {
        try {
            // Connections API uses Data Platform API endpoint, not ML API
            $dataplatformUrl = $this->getDataPlatformUrl($this->mlUrl);
            $endpoint = '/v2/connections?project_id=' . urlencode($this->projectId);
            
            $payload = [
                'name' => $metaProps['name'],
                'datasource_type' => $metaProps['datasource_type'],
                'description' => $metaProps['description'],
                'properties' => $metaProps['properties'],
                'flags' => $metaProps['flags'] ?? ['personal_credentials']
                // Note: project_id is passed as query parameter, not in payload
            ];

            // Make request to Data Platform API instead of ML API
            $response = $this->makeDataPlatformRequest('POST', $dataplatformUrl . $endpoint, $payload);
            
            return $response;
            
        } catch (\Exception $e) {
            error_log("Connection creation failed: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get Data Platform URL from ML URL using platform mapping.
     * Based on Python's PLATFORM_URLS_MAP.
     * 
     * @param string $mlUrl ML API URL
     * @return string Data Platform API URL
     */
    private function getDataPlatformUrl(string $mlUrl): string
    {
        // Platform URL mapping from Python ibm_watsonx_ai library
        $platformUrlsMap = [
            'https://us-south.ml.cloud.ibm.com' => 'https://api.dataplatform.cloud.ibm.com',
            'https://private.us-south.ml.cloud.ibm.com' => 'https://private.api.dataplatform.cloud.ibm.com',
            'https://eu-de.ml.cloud.ibm.com' => 'https://api.eu-de.dataplatform.cloud.ibm.com',
            'https://private.eu-de.ml.cloud.ibm.com' => 'https://private.api.eu-de.dataplatform.cloud.ibm.com',
            'https://eu-gb.ml.cloud.ibm.com' => 'https://api.eu-gb.dataplatform.cloud.ibm.com',
            'https://private.eu-gb.ml.cloud.ibm.com' => 'https://private.api.eu-gb.dataplatform.cloud.ibm.com',
            'https://jp-tok.ml.cloud.ibm.com' => 'https://api.jp-tok.dataplatform.cloud.ibm.com',
            'https://private.jp-tok.ml.cloud.ibm.com' => 'https://private.api.jp-tok.dataplatform.cloud.ibm.com',
            'https://au-syd.ml.cloud.ibm.com' => 'https://api.au-syd.dai.cloud.ibm.com',
            'https://private.au-syd.ml.cloud.ibm.com' => 'https://private.api.au-syd.dai.cloud.ibm.com',
            'https://ca-tor.ml.cloud.ibm.com' => 'https://api.ca-tor.dai.cloud.ibm.com',
            'https://private.ca-tor.ml.cloud.ibm.com' => 'https://private.api.ca-tor.dai.cloud.ibm.com'
        ];

        // Return mapped URL or fallback to generic pattern
        if (isset($platformUrlsMap[$mlUrl])) {
            return $platformUrlsMap[$mlUrl];
        }

        // Fallback: try to convert ML URL to Data Platform URL
        if (strpos($mlUrl, '.ml.cloud.ibm.com') !== false) {
            return str_replace('.ml.cloud.ibm.com', '.dataplatform.cloud.ibm.com', $mlUrl);
        }

        return $mlUrl; // Return original if no mapping found
    }

    /**
     * Make HTTP request to Data Platform API with proper authentication.
     * 
     * @param string $method HTTP method
     * @param string $url Full URL for request  
     * @param array $data Request payload
     * @return array API response
     * @throws \Exception
     */
    private function makeDataPlatformRequest(string $method, string $url, array $data): array
    {
        try {
            // Parse URL to get base URI and endpoint
            $parsedUrl = parse_url($url);
            $baseUri = $parsedUrl['scheme'] . '://' . $parsedUrl['host'];
            $endpoint = $parsedUrl['path'] . (isset($parsedUrl['query']) ? '?' . $parsedUrl['query'] : '');
            
            // Create HttpClient instance for Data Platform API
            $httpClient = new HttpClient($baseUri);
            
            // Prepare options for Guzzle
            $options = [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->token,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json'
                ]
            ];
            
            // Add JSON payload for non-GET requests
            if ($method !== 'GET' && !empty($data)) {
                $options['json'] = $data;
            }
            
            // Make the request using HttpClient
            switch (strtoupper($method)) {
                case 'GET':
                    return $httpClient->get($endpoint, $options);
                    
                case 'POST':
                    return $httpClient->post($endpoint, $options);
                    
                case 'PUT':
                    return $httpClient->put($endpoint, $options);
                    
                case 'DELETE':
                    return $httpClient->delete($endpoint, $options);
                    
                default:
                    throw new \Exception("Unsupported HTTP method: $method");
            }
            
        } catch (\Exception $e) {
            // Re-throw with more context
            throw new \Exception("Data Platform API request failed: " . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Get connection cache for debugging purposes.
     * 
     * @return array Current connection cache
     */
    public function getConnectionCache(): array
    {
        return self::$connectionCache;
    }

    /**
     * Clear connection cache (useful for testing).
     * 
     * @return void
     */
    public function clearConnectionCache(): void
    {
        self::$connectionCache = [];
    }

    /**
     * Get manager information for debugging.
     * 
     * @return array Manager configuration and status
     */
    public function getManagerInfo(): array
    {
        return [
            'project_id' => $this->projectId,
            'ml_url' => $this->mlUrl,
            'data_platform_url' => $this->getDataPlatformUrl($this->mlUrl),
            'has_token' => !empty($this->token),
            'cached_connections' => count(self::$connectionCache),
            'cache_keys' => array_keys(self::$connectionCache)
        ];
    }
}
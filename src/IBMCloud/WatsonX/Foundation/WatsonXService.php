<?php

namespace Sean\IbmPhpSdk\IBMCloud\WatsonX\Foundation;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Sean\IbmPhpSdk\IBMCloud\Helpers\Config;
use Sean\IbmPhpSdk\IBMCloud\Helpers\Endpoints;
use Sean\IbmPhpSdk\IBMCloud\Helpers\HttpClient;

/**
 * Base service class for WatsonX AI services
 */
class WatsonXService
{
    protected string $token;
    protected string $url;
    protected Client $httpClient;

    /**
     * Constructor
     * 
     * @param string $token IBM Cloud access token
     * @param string $url Service URL
     * @param Client|null $httpClient HTTP client
     */
    public function __construct(string $token, string $url, ?Client $httpClient = null)
    {
        $this->token = $token;
        $this->url = $url;
        $this->httpClient = $httpClient ?: new Client(['base_uri' => $url]);
    }

    /**
     * Make a GET request
     * 
     * @param string $endpoint
     * @param array $headers
     * @return array
     * @throws \Exception
     */
    protected function get(string $endpoint, array $headers = []): array
    {
        $defaultHeaders = [
            'Authorization' => 'Bearer ' . $this->token,
            'Accept' => 'application/json'
        ];

        $mergedHeaders = array_merge($defaultHeaders, $headers);

        try {
            $response = $this->httpClient->get($endpoint, [
                'headers' => $mergedHeaders
            ]);

            $content = $response->getBody()->getContents();
            $data = json_decode($content, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \Exception('Invalid JSON response: ' . json_last_error_msg());
            }

            return $data;

        } catch (RequestException $e) {
            $errorMessage = 'API request failed: ' . $e->getMessage();
            
            if ($e->hasResponse()) {
                $errorBody = $e->getResponse()->getBody()->getContents();
                $errorMessage .= ' Response: ' . $errorBody;
            }
            
            throw new \Exception($errorMessage, $e->getCode(), $e);
        }
    }

    /**
     * Make a POST request
     * 
     * @param string $endpoint
     * @param array $data
     * @param array $headers
     * @return array
     * @throws \Exception
     */
    protected function post(string $endpoint, array $data, array $headers = []): array
    {
        $defaultHeaders = [
            'Authorization' => 'Bearer ' . $this->token,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json'
        ];

        $mergedHeaders = array_merge($defaultHeaders, $headers);

        try {
            $response = $this->httpClient->post($endpoint, [
                'headers' => $mergedHeaders,
                'json' => $data
            ]);

            $content = $response->getBody()->getContents();
            $data = json_decode($content, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \Exception('Invalid JSON response: ' . json_last_error_msg());
            }

            return $data;

        } catch (RequestException $e) {
            $errorMessage = 'API request failed: ' . $e->getMessage();
            
            if ($e->hasResponse()) {
                $errorBody = $e->getResponse()->getBody()->getContents();
                $errorMessage .= ' Response: ' . $errorBody;
            }
            
            throw new \Exception($errorMessage, $e->getCode(), $e);
        }
    }

    /**
     * Make a DELETE request
     * 
     * @param string $endpoint
     * @param array $headers
     * @return array
     * @throws \Exception
     */
    protected function delete(string $endpoint, array $headers = []): array
    {
        $defaultHeaders = [
            'Authorization' => 'Bearer ' . $this->token,
            'Accept' => 'application/json'
        ];

        $mergedHeaders = array_merge($defaultHeaders, $headers);

        try {
            $response = $this->httpClient->delete($endpoint, [
                'headers' => $mergedHeaders
            ]);

            $content = $response->getBody()->getContents();
            
            // Handle empty response for successful deletion
            if (empty($content)) {
                return ['status' => 'deleted'];
            }
            
            $data = json_decode($content, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \Exception('Invalid JSON response: ' . json_last_error_msg());
            }

            return $data;

        } catch (RequestException $e) {
            $errorMessage = 'API request failed: ' . $e->getMessage();
            
            if ($e->hasResponse()) {
                $errorBody = $e->getResponse()->getBody()->getContents();
                $errorMessage .= ' Response: ' . $errorBody;
            }
            
            throw new \Exception($errorMessage, $e->getCode(), $e);
        }
    }

    /**
     * Create service from configuration
     * 
     * @param string $serviceName Service name in config (e.g., 'watsonx', 'text_extraction')
     * @return static
     * @throws \Exception
     */
    public static function createFromConfig(string $serviceName): static
    {
        $config = Config::getCredentials();
        
        if (!isset($config[$serviceName])) {
            throw new \Exception("Configuration for service '{$serviceName}' not found");
        }
        
        $serviceConfig = $config[$serviceName];
        
        if (!isset($serviceConfig['api_key']) || !isset($serviceConfig['url'])) {
            throw new \Exception("Missing required configuration for service '{$serviceName}': api_key and url are required");
        }
        
        return new static($serviceConfig['api_key'], $serviceConfig['url']);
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
            'has_token' => !empty($this->token),
            'endpoints' => [
                'generate' => Endpoints::getWatsonXGeneration(),
                'models' => Endpoints::getWatsonXModels(),
                'text_extractions' => Endpoints::getTextExtractions()
            ]
        ];
    }
}
<?php

namespace Sean\IbmPhpSdk\IBMCloud\WatsonX\Foundation;

use Sean\IbmPhpSdk\IBMCloud\WatsonX\Params\GenerationParams;
use Sean\IbmPhpSdk\IBMCloud\Helpers\Endpoints;

/**
 * IBM WatsonX Foundation Models - Model Inference
 * 
 * Provides text generation capabilities using IBM WatsonX AI foundation models
 */
class ModelInference extends WatsonXService
{
    private string $modelId;
    private string $projectId;
    private array $defaultParams;

    /**
     * Constructor
     * 
     * @param string $token IBM Cloud access token
     * @param string $modelId Foundation model ID (e.g., meta-llama/llama-3-3-70b-instruct)
     * @param string $projectId WatsonX project ID
     * @param string $url WatsonX URL (default: https://us-south.ml.cloud.ibm.com)
     * @param array $defaultParams Default generation parameters
     */
    public function __construct(
        string $token,
        string $modelId,
        string $projectId,
        string $url = 'https://us-south.ml.cloud.ibm.com',
        array $defaultParams = []
    ) {
        parent::__construct($token, $url);
        
        $this->modelId = $modelId;
        $this->projectId = $projectId;
        $this->defaultParams = array_merge([
            'decoding_method' => 'greedy',
            'max_new_tokens' => 3000,
            'min_new_tokens' => 0,
            'stop_sequences' => [],
            'repetition_penalty' => 1,
            'temperature' => 0,
            'top_k' => 1,
            'top_p' => 0.0000001
        ], $defaultParams);
    }

    /**
     * Generate text using the foundation model
     * 
     * @param string $prompt The input prompt
     * @param array $params Optional generation parameters
     * @return array Response containing generated text
     * @throws \Exception On API error
     */
    public function generate(string $prompt, array $params = []): array
    {
        $parameters = array_merge($this->defaultParams, $params);
        
        $payload = [
            'model_id' => $this->modelId,
            'input' => $prompt,
            'parameters' => $parameters,
            'project_id' => $this->projectId
        ];

        return $this->post(Endpoints::getWatsonXGeneration(), $payload);
    }

    /**
     * Generate text and extract only the generated content
     * 
     * @param string $prompt The input prompt
     * @param array $params Optional generation parameters
     * @return string Generated text content
     * @throws \Exception On API error or missing results
     */
    public function generateText(string $prompt, array $params = []): string
    {
        $response = $this->generate($prompt, $params);
        
        if (!isset($response['results'][0]['generated_text'])) {
            throw new \Exception('No generated text found in WatsonX response');
        }

        return trim($response['results'][0]['generated_text']);
    }

    /**
     * Get model information
     * 
     * @return array Model metadata
     */
    public function getModelInfo(): array
    {
        $serviceInfo = $this->getServiceInfo();
        return [
            'model_id' => $this->modelId,
            'project_id' => $this->projectId,
            'url' => $serviceInfo['url'],
            'default_params' => $this->defaultParams
        ];
    }
}
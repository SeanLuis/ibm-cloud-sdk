<?php

namespace Sean\IbmPhpSdk\IBMCloud\WatsonX\Foundation;

use Sean\IbmPhpSdk\IBMCloud\WatsonX\Enums\ModelIds;
use Sean\IbmPhpSdk\IBMCloud\WatsonX\Params\GenerationParams;
use Sean\IbmPhpSdk\IBMCloud\Helpers\Endpoints;

/**
 * WatsonX Foundation Models Factory
 * 
 * Provides convenience methods for creating and configuring foundation model instances
 */
class FoundationModels extends WatsonXService
{
    private string $projectId;

    /**
     * Constructor
     * 
     * @param string $token IBM Cloud access token
     * @param string $projectId WatsonX project ID
     * @param string $url WatsonX URL (default: https://us-south.ml.cloud.ibm.com)
     */
    public function __construct(string $token, string $projectId, string $url = 'https://us-south.ml.cloud.ibm.com')
    {
        parent::__construct($token, $url);
        $this->projectId = $projectId;
    }

    /**
     * Create a model instance for text summarization
     * 
     * @param string|null $modelId Optional model ID (defaults to Llama 3.3 70B)
     * @return ModelInference
     */
    public function createSummarizationModel(?string $modelId = null): ModelInference
    {
        $modelId = $modelId ?? ModelIds::LLAMA_3_3_70B_INSTRUCT;
        
        $params = [
            'decoding_method' => 'greedy',
            'max_new_tokens' => 3000,
            'min_new_tokens' => 0,
            'stop_sequences' => [],
            'repetition_penalty' => 1
        ];

        $serviceInfo = $this->getServiceInfo();
        return new ModelInference($this->token, $modelId, $this->projectId, $serviceInfo['url'], $params);
    }

    /**
     * Create a model instance for text categorization
     * 
     * @param string|null $modelId Optional model ID (defaults to Mistral Medium 2505)
     * @return ModelInference
     */
    public function createCategorizationModel(?string $modelId = null): ModelInference
    {
        // Use Mistral Medium 2505 instead of deprecated Mistral Large
        $modelId = $modelId ?? ModelIds::MISTRAL_MEDIUM_2505;
        
        $params = GenerationParams::createDeterministic()->toArray();
        $params['max_new_tokens'] = 300;

        $serviceInfo = $this->getServiceInfo();
        return new ModelInference($this->token, $modelId, $this->projectId, $serviceInfo['url'], $params);
    }

    /**
     * Create a model instance for source attribution
     * 
     * @param string|null $modelId Optional model ID (defaults to Llama 3.3 70B)
     * @return ModelInference
     */
    public function createSourceAttributionModel(?string $modelId = null): ModelInference
    {
        $modelId = $modelId ?? ModelIds::LLAMA_3_3_70B_INSTRUCT;
        
        $params = [
            'decoding_method' => 'greedy',
            'max_new_tokens' => 3000,
            'min_new_tokens' => 0,
            'stop_sequences' => [],
            'repetition_penalty' => 1
        ];

        $serviceInfo = $this->getServiceInfo();
        return new ModelInference($this->token, $modelId, $this->projectId, $serviceInfo['url'], $params);
    }

    /**
     * Create a custom model instance
     * 
     * @param string $modelId Model ID
     * @param array $params Custom parameters
     * @return ModelInference
     */
    public function createCustomModel(string $modelId, array $params = []): ModelInference
    {
        if (!ModelIds::isValidModel($modelId)) {
            throw new \InvalidArgumentException("Invalid model ID: $modelId");
        }

        $serviceInfo = $this->getServiceInfo();
        return new ModelInference($this->token, $modelId, $this->projectId, $serviceInfo['url'], $params);
    }

    /**
     * Get recommended models for different tasks
     * 
     * @return array Task to model mappings
     */
    public function getRecommendedModels(): array
    {
        return [
            'summarization' => ModelIds::LLAMA_3_3_70B_INSTRUCT,
            'categorization' => ModelIds::MISTRAL_MEDIUM_2505,
            'source_attribution' => ModelIds::LLAMA_3_3_70B_INSTRUCT,
            'general_text' => ModelIds::LLAMA_3_3_70B_INSTRUCT, // Use verified working model
            'coding' => ModelIds::GRANITE_13B_INSTRUCT_V2, // Use available model
            'vision' => ModelIds::LLAMA_3_2_11B_VISION_INSTRUCT,
            'embedding' => ModelIds::GRANITE_EMBEDDING_278M_MULTILINGUAL,
            'multilingual' => ModelIds::JAIS_13B_CHAT,
            'large_context' => ModelIds::LLAMA_4_MAVERICK_17B_128E_INSTRUCT_FP8
        ];
    }

    /**
     * List all available foundation models
     * 
     * @param int $limit Maximum number of models to return (default: 100)
     * @return array Available models with metadata
     * @throws \Exception
     */
    public function listAvailableModels(int $limit = 100): array
    {
        $endpoint = Endpoints::getWatsonXModels('2023-07-07', $limit);
        $response = $this->get($endpoint);
        
        if (!isset($response['resources'])) {
            throw new \Exception('Invalid response format from foundation models API');
        }
        
        return $response['resources'];
    }

    /**
     * Get available model IDs only
     * 
     * @return array List of available model IDs
     * @throws \Exception
     */
    public function getAvailableModelIds(): array
    {
        $models = $this->listAvailableModels();
        return array_column($models, 'model_id');
    }

    /**
     * Check if a model is available in the current instance
     * 
     * @param string $modelId Model ID to check
     * @return bool True if available, false otherwise
     */
    public function isModelAvailable(string $modelId): bool
    {
        try {
            $availableIds = $this->getAvailableModelIds();
            return in_array($modelId, $availableIds, true);
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Get models filtered by task type
     * 
     * @param string $taskId Task type (e.g., 'text_generation', 'code', etc.)
     * @return array Models that support the given task
     * @throws \Exception
     */
    public function getModelsByTask(string $taskId): array
    {
        $models = $this->listAvailableModels();
        
        return array_filter($models, function($model) use ($taskId) {
            if (!isset($model['tasks'])) {
                return false;
            }
            
            foreach ($model['tasks'] as $task) {
                if ($task['id'] === $taskId) {
                    return true;
                }
            }
            return false;
        });
    }

    /**
     * Test model connectivity
     * 
     * @param string $modelId Model ID to test
     * @return bool True if model is accessible
     */
    public function testModel(string $modelId): bool
    {
        try {
            // First check if model is available
            if (!$this->isModelAvailable($modelId)) {
                return false;
            }
            
            // Then test with a simple generation
            $model = $this->createCustomModel($modelId);
            $model->generateText("Test", ['max_new_tokens' => 1]);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
}
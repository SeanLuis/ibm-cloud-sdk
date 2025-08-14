<?php

namespace IBMCloud\Services;

use IBMCloud\WatsonX\Foundation\ModelInference;
use IBMCloud\WatsonX\Enums\ModelIds;
use IBMCloud\Utils\PromptTemplates;
use Exception;

/**
 * Categorisation Service
 * 
 * Provides AI-powered text categorization capabilities for civic proposals
 * using IBM WatsonX Foundation Models (Mistral Medium 2505)
 */
class CategorisationService
{
    private ModelInference $categorisationModel;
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
        $this->projectId = $projectId;
        
        // Initialize categorisation model using Mistral Medium 2505
        // Note: mistralai/mistral-large is deprecated, using mistral-medium-2505 instead
        $this->categorisationModel = new ModelInference(
            $token,
            ModelIds::MISTRAL_MEDIUM_2505,
            $projectId,
            $url
        );
    }

    /**
     * Categorize submission text into predefined categories
     * 
     * @param string $predefinedCategories Categories list (newline-separated or array)
     * @param string $submission Text to categorize
     * @return array List of applicable categories
     * @throws Exception
     */
    public function categorise($predefinedCategories, string $submission): array
    {
        // Convert categories to string if it's an array
        if (is_array($predefinedCategories)) {
            $categoriesString = implode("\n", $predefinedCategories);
        } else {
            $categoriesString = $predefinedCategories;
        }

        // Generate prompt using standardized template
        $prompt = sprintf(
            PromptTemplates::CATEGORISATION_PROMPT_TEMPLATE,
            $categoriesString,
            $submission
        );

        // Generate categorization using WatsonX with parameters matching Python implementation
        $result = $this->categorisationModel->generate($prompt, [
            'decoding_method' => 'sample',
            'max_new_tokens' => 300,
            'top_k' => 1,
            'top_p' => 0.0000001,
            'temperature' => 0,
            'random_seed' => 42
        ]);

        if (!isset($result['results'][0]['generated_text'])) {
            throw new Exception('Failed to generate categorization: ' . json_encode($result));
        }

        $generatedText = trim($result['results'][0]['generated_text']);

        // Parse the result - should be a list format
        return $this->parseCategorizationResult($generatedText);
    }

    /**
     * Parse the categorization result from the model
     * 
     * The model returns categories in various formats, this method normalizes them to an array
     * 
     * @param string $result Raw result from the model
     * @return array List of categories
     */
    private function parseCategorizationResult(string $result): array
    {
        // Clean up the result
        $result = trim($result);
        
        // If it looks like a Python list, try to parse it
        if (preg_match('/^\[.*\]$/', $result)) {
            // Remove brackets and split by comma
            $result = trim($result, '[]');
            $categories = array_map('trim', explode(',', $result));
            
            // Clean up quotes from each category
            $categories = array_map(function($cat) {
                return trim($cat, '"\'');
            }, $categories);
            
            return array_filter($categories); // Remove empty entries
        }
        
        // If it's comma-separated without brackets
        if (strpos($result, ',') !== false) {
            $categories = array_map('trim', explode(',', $result));
            
            // Clean up quotes from each category
            $categories = array_map(function($cat) {
                return trim($cat, '"\'');
            }, $categories);
            
            return array_filter($categories);
        }
        
        // If it's newline-separated
        if (strpos($result, "\n") !== false) {
            $categories = array_map('trim', explode("\n", $result));
            
            // Clean up quotes and list markers
            $categories = array_map(function($cat) {
                $cat = trim($cat, '"\'');
                $cat = preg_replace('/^[-*•]\s*/', '', $cat); // Remove list markers
                return $cat;
            }, $categories);
            
            return array_filter($categories);
        }
        
        // Single category
        return [trim($result, '"\'')];
    }

    /**
     * Get service information
     * 
     * @return array Service configuration details
     */
    public function getServiceInfo(): array
    {
        return [
            'project_id' => $this->projectId,
            'categorisation_model' => ModelIds::MISTRAL_MEDIUM_2505,
            'url' => $this->categorisationModel->getServiceInfo()['url'] ?? 'N/A'
        ];
    }
}
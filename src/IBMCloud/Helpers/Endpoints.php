<?php

namespace Sean\IbmPhpSdk\IBMCloud\Helpers;

class Endpoints
{
    // Natural Language Understanding
    public const NLU_ANALYZE = '/v1/analyze';
    
    // Cloud Object Storage
    public const COS_OBJECTS = '/v1/{bucket}/{object}';
    
    // WatsonX Foundation Models
    public const WATSONX_GENERATE = '/ml/v1/text/generation';
    public const WATSONX_MODELS = '/ml/v1/foundation_model_specs';
    
    // WatsonX Text Extraction
    public const WATSONX_TEXT_EXTRACTIONS = '/ml/v1/text/extractions';
    public const WATSONX_TEXT_EXTRACTION_BY_ID = '/ml/v1/text/extractions/{id}';
    
    // Authentication
    public const IAM_TOKEN = '/identity/token';
    
    /**
     * Get WatsonX generation endpoint with version
     * 
     * @param string $version API version (default: 2023-07-07)
     * @return string
     */
    public static function getWatsonXGeneration(string $version = '2023-07-07'): string
    {
        return self::WATSONX_GENERATE . '?version=' . $version;
    }
    
    /**
     * Get WatsonX models endpoint with version and limit
     * 
     * @param string $version API version (default: 2023-07-07)
     * @param int $limit Maximum number of models (default: 100)
     * @return string
     */
    public static function getWatsonXModels(string $version = '2023-07-07', int $limit = 100): string
    {
        return self::WATSONX_MODELS . '?version=' . $version . '&limit=' . $limit;
    }
    
    /**
     * Get text extractions endpoint with version
     * 
     * @param string $version API version (default: 2023-10-25)
     * @return string
     */
    public static function getTextExtractions(string $version = '2023-10-25'): string
    {
        return self::WATSONX_TEXT_EXTRACTIONS . '?version=' . $version;
    }
    
    /**
     * Get text extraction by ID endpoint with version and project
     * 
     * @param string $id Extraction ID
     * @param string $projectId Project ID
     * @param string $version API version (default: 2023-10-25)
     * @return string
     */
    public static function getTextExtractionById(string $id, string $projectId, string $version = '2023-10-25'): string
    {
        $endpoint = str_replace('{id}', $id, self::WATSONX_TEXT_EXTRACTION_BY_ID);
        return $endpoint . '?version=' . $version . '&project_id=' . $projectId;
    }
}
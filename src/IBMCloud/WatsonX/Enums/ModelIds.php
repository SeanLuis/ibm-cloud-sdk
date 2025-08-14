<?php

namespace Sean\IbmPhpSdk\IBMCloud\WatsonX\Enums;

/**
 * WatsonX Foundation Model IDs
 * 
 * Contains constants for available foundation models in IBM WatsonX
 */
class ModelIds
{
    // Meta Llama Models (Available)
    public const LLAMA_3_3_70B_INSTRUCT = 'meta-llama/llama-3-3-70b-instruct';
    public const LLAMA_2_13B_CHAT = 'meta-llama/llama-2-13b-chat';
    public const LLAMA_3_1_8B = 'meta-llama/llama-3-1-8b';
    public const LLAMA_3_2_11B_VISION_INSTRUCT = 'meta-llama/llama-3-2-11b-vision-instruct';
    public const LLAMA_3_2_90B_VISION_INSTRUCT = 'meta-llama/llama-3-2-90b-vision-instruct';
    public const LLAMA_4_MAVERICK_17B_128E_INSTRUCT_FP8 = 'meta-llama/llama-4-maverick-17b-128e-instruct-fp8';

    // Mistral Models (Available)
    public const MISTRAL_LARGE = 'mistralai/mistral-large';
    public const MISTRAL_MEDIUM_2505 = 'mistralai/mistral-medium-2505';
    public const MISTRAL_SMALL_3_1_24B_INSTRUCT_2503 = 'mistralai/mistral-small-3-1-24b-instruct-2503';
    public const PIXTRAL_12B = 'mistralai/pixtral-12b';

    // IBM Granite Models (Available)
    public const GRANITE_13B_INSTRUCT_V2 = 'ibm/granite-13b-instruct-v2';
    public const GRANITE_3_1_8B_BASE = 'ibm/granite-3-1-8b-base';
    public const GRANITE_3_2B_INSTRUCT = 'ibm/granite-3-2b-instruct';
    public const GRANITE_3_3_8B_INSTRUCT = 'ibm/granite-3-3-8b-instruct';
    public const GRANITE_3_8B_INSTRUCT = 'ibm/granite-3-8b-instruct';

    // Google Models (Available)
    public const FLAN_T5_XL = 'google/flan-t5-xl';

    // Other Models (Available)
    public const JAIS_13B_CHAT = 'core42/jais-13b-chat';
    public const ALLAM_1_13B_INSTRUCT = 'sdaia/allam-1-13b-instruct';

    // Embedding Models (Available)
    public const GRANITE_EMBEDDING_107M_MULTILINGUAL = 'ibm/granite-embedding-107m-multilingual';
    public const GRANITE_EMBEDDING_278M_MULTILINGUAL = 'ibm/granite-embedding-278m-multilingual';
    public const SLATE_125M_ENGLISH_RTRVR = 'ibm/slate-125m-english-rtrvr';
    public const SLATE_125M_ENGLISH_RTRVR_V2 = 'ibm/slate-125m-english-rtrvr-v2';
    public const SLATE_30M_ENGLISH_RTRVR = 'ibm/slate-30m-english-rtrvr';
    public const SLATE_30M_ENGLISH_RTRVR_V2 = 'ibm/slate-30m-english-rtrvr-v2';
    public const MULTILINGUAL_E5_LARGE = 'intfloat/multilingual-e5-large';
    public const ALL_MINILM_L12_V2 = 'sentence-transformers/all-minilm-l12-v2';
    public const ALL_MINILM_L6_V2 = 'sentence-transformers/all-minilm-l6-v2';
    public const MS_MARCO_MINILM_L_12_V2 = 'cross-encoder/ms-marco-minilm-l-12-v2';

    // Time Series Models (Available)
    public const GRANITE_TTM_1024_96_R2 = 'ibm/granite-ttm-1024-96-r2';
    public const GRANITE_TTM_1536_96_R2 = 'ibm/granite-ttm-1536-96-r2';
    public const GRANITE_TTM_512_96_R2 = 'ibm/granite-ttm-512-96-r2';

    /**
     * Get all available model IDs
     * 
     * @return array List of all model IDs
     */
    public static function getAllModels(): array
    {
        return [
            // Text Generation Models
            self::LLAMA_3_3_70B_INSTRUCT,
            self::LLAMA_2_13B_CHAT,
            self::LLAMA_3_1_8B,
            self::LLAMA_3_2_11B_VISION_INSTRUCT,
            self::LLAMA_3_2_90B_VISION_INSTRUCT,
            self::LLAMA_4_MAVERICK_17B_128E_INSTRUCT_FP8,
            self::MISTRAL_LARGE,
            self::MISTRAL_MEDIUM_2505,
            self::MISTRAL_SMALL_3_1_24B_INSTRUCT_2503,
            self::PIXTRAL_12B,
            self::GRANITE_13B_INSTRUCT_V2,
            self::GRANITE_3_1_8B_BASE,
            self::GRANITE_3_2B_INSTRUCT,
            self::GRANITE_3_3_8B_INSTRUCT,
            self::GRANITE_3_8B_INSTRUCT,
            self::FLAN_T5_XL,
            self::JAIS_13B_CHAT,
            self::ALLAM_1_13B_INSTRUCT,
            // Embedding Models
            self::GRANITE_EMBEDDING_107M_MULTILINGUAL,
            self::GRANITE_EMBEDDING_278M_MULTILINGUAL,
            self::SLATE_125M_ENGLISH_RTRVR,
            self::SLATE_125M_ENGLISH_RTRVR_V2,
            self::SLATE_30M_ENGLISH_RTRVR,
            self::SLATE_30M_ENGLISH_RTRVR_V2,
            self::MULTILINGUAL_E5_LARGE,
            self::ALL_MINILM_L12_V2,
            self::ALL_MINILM_L6_V2,
            self::MS_MARCO_MINILM_L_12_V2,
            // Time Series Models
            self::GRANITE_TTM_1024_96_R2,
            self::GRANITE_TTM_1536_96_R2,
            self::GRANITE_TTM_512_96_R2
        ];
    }

    /**
     * Get models recommended for text summarization
     * 
     * @return array List of model IDs suitable for summarization
     */
    public static function getSummarizationModels(): array
    {
        return [
            self::LLAMA_3_3_70B_INSTRUCT,
            self::LLAMA_4_MAVERICK_17B_128E_INSTRUCT_FP8,
            self::GRANITE_13B_INSTRUCT_V2,
            self::GRANITE_3_8B_INSTRUCT,
            self::MISTRAL_LARGE
        ];
    }

    /**
     * Get models recommended for text categorization
     * 
     * @return array List of model IDs suitable for categorization
     */
    public static function getCategorizationModels(): array
    {
        return [
            self::MISTRAL_MEDIUM_2505, // Verified working model
            self::MISTRAL_LARGE,
            self::LLAMA_3_3_70B_INSTRUCT, // Backup model
            self::GRANITE_13B_INSTRUCT_V2
        ];
    }

    /**
     * Get models for coding tasks
     * 
     * @return array List of model IDs suitable for coding
     */
    public static function getCodingModels(): array
    {
        return [
            self::GRANITE_3_1_8B_BASE,
            self::GRANITE_3_8B_INSTRUCT,
            self::GRANITE_3_3_8B_INSTRUCT,
            self::LLAMA_3_3_70B_INSTRUCT
        ];
    }

    /**
     * Get embedding models
     * 
     * @return array List of embedding model IDs
     */
    public static function getEmbeddingModels(): array
    {
        return [
            self::GRANITE_EMBEDDING_278M_MULTILINGUAL,
            self::GRANITE_EMBEDDING_107M_MULTILINGUAL,
            self::SLATE_125M_ENGLISH_RTRVR_V2,
            self::SLATE_30M_ENGLISH_RTRVR_V2,
            self::MULTILINGUAL_E5_LARGE,
            self::ALL_MINILM_L12_V2,
            self::ALL_MINILM_L6_V2,
            self::MS_MARCO_MINILM_L_12_V2
        ];
    }

    /**
     * Get multimodal/vision models
     * 
     * @return array List of vision model IDs
     */
    public static function getVisionModels(): array
    {
        return [
            self::LLAMA_3_2_11B_VISION_INSTRUCT,
            self::LLAMA_3_2_90B_VISION_INSTRUCT,
            self::PIXTRAL_12B
        ];
    }

    /**
     * Get time series forecasting models
     * 
     * @return array List of time series model IDs
     */
    public static function getTimeSeriesModels(): array
    {
        return [
            self::GRANITE_TTM_1024_96_R2,
            self::GRANITE_TTM_1536_96_R2,
            self::GRANITE_TTM_512_96_R2
        ];
    }

    /**
     * Check if a model ID is valid
     * 
     * @param string $modelId Model ID to validate
     * @return bool True if valid, false otherwise
     */
    public static function isValidModel(string $modelId): bool
    {
        return in_array($modelId, self::getAllModels(), true);
    }
}
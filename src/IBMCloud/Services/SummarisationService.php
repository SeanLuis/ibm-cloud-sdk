<?php

namespace IBMCloud\Services;

use IBMCloud\WatsonX\Foundation\ModelInference;
use IBMCloud\WatsonX\Enums\ModelIds;
use IBMCloud\Utils\TextUtils;
use IBMCloud\Utils\PromptTemplates;
use Exception;

/**
 * Summarisation Service
 * 
 * Provides AI-powered text summarization and source attribution capabilities
 * using IBM WatsonX Foundation Models (Llama 3.3 70B)
 */
class SummarisationService
{
    private ModelInference $summarisationModel;
    private ModelInference $sourceAttributionModel;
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
        
        // Initialize summarization model (Llama 3.3 70B for high-quality summaries)
        $this->summarisationModel = new ModelInference(
            $token,
            ModelIds::LLAMA_3_3_70B_INSTRUCT,
            $projectId,
            $url
        );
        
        // Initialize source attribution model (same model for consistency)
        $this->sourceAttributionModel = new ModelInference(
            $token,
            ModelIds::LLAMA_3_3_70B_INSTRUCT,
            $projectId,
            $url
        );
    }

    /**
     * Summarize submission text with specified parameters
     * 
     * @param string $submission Main submission text
     * @param string $summaryLengthBucket Summary length: "small", "medium", "large"
     * @param string $summaryStyle Summary style: "bullet point", "report", "balanced"
     * @param array $keywords Keywords to include in the summary
     * @param string $attachmentText Additional attachment text (optional)
     * @return string Generated summary
     * @throws Exception
     */
    public function summarise(
        string $submission,
        string $summaryLengthBucket,
        string $summaryStyle,
        array $keywords = [],
        string $attachmentText = ''
    ): string {
        // Count words from input to provide number of words to LLM (summary length is proportional to the input)
        $wordCount = TextUtils::countWords($submission . $attachmentText);

        // Calculate summary length based on bucket
        $summaryLength = $this->calculateSummaryLength($wordCount, $summaryLengthBucket);

        // Get style string
        $styleString = $this->getStyleString($summaryStyle);

        // Generate prompt
        $prompt = $this->getSummarisationPrompt($keywords, $styleString, $summaryLength, $submission, $attachmentText);

        // Generate summary using WatsonX
        $result = $this->summarisationModel->generate($prompt, [
            'max_new_tokens' => min($summaryLength * 2, 1000), // Allow some flexibility
            'temperature' => 0.1, // Low temperature for consistent summaries
            'top_k' => 50,
            'top_p' => 0.95,
            'decoding_method' => 'greedy'
        ]);

        if (!isset($result['results'][0]['generated_text'])) {
            throw new Exception('Failed to generate summary: ' . json_encode($result));
        }

        return trim($result['results'][0]['generated_text']);
    }

    /**
     * Attribute sources from original text to summary sections
     * 
     * @param string $submission Original submission text
     * @param string $summary Generated summary
     * @return array Source attribution data with character positions
     * @throws Exception
     */
    public function attributeSources(string $submission, string $summary): array
    {
        // Generate source attribution prompt
        $prompt = $this->getSourceAttributionPrompt($summary, $submission);

        // Generate attribution using WatsonX
        $result = $this->sourceAttributionModel->generate($prompt, [
            'max_new_tokens' => 1500,
            'temperature' => 0.1, // Low temperature for consistent attribution
            'top_k' => 50,
            'top_p' => 0.95,
            'decoding_method' => 'greedy'
        ]);

        if (!isset($result['results'][0]['generated_text'])) {
            throw new Exception('Failed to generate source attribution: ' . json_encode($result));
        }

        $generatedText = trim($result['results'][0]['generated_text']);

        // Extract JSON from the response
        $resultJson = TextUtils::extractJson($generatedText);

        // Add character positions for each attribution
        if (isset($resultJson['summary_attribution']) && is_array($resultJson['summary_attribution'])) {
            foreach ($resultJson['summary_attribution'] as $i => $attribution) {
                if (isset($attribution['source_attribution']) && isset($attribution['summary_section'])) {
                    // Find character positions in source text
                    $sourceLocations = TextUtils::findSubstringLocation($submission, $attribution['source_attribution']);
                    
                    // Find character positions in summary text
                    $summaryLocations = TextUtils::findSubstringLocation($summary, $attribution['summary_section']);

                    if ($sourceLocations && $summaryLocations) {
                        $resultJson['summary_attribution'][$i]['source_start'] = $sourceLocations[0];
                        $resultJson['summary_attribution'][$i]['source_end'] = $sourceLocations[1];
                        $resultJson['summary_attribution'][$i]['summ_start'] = $summaryLocations[0];
                        $resultJson['summary_attribution'][$i]['summ_end'] = $summaryLocations[1];
                    }
                }
            }
        }

        return $resultJson;
    }

    /**
     * Calculate summary length based on word count and bucket
     * 
     * @param int $wordCount Total word count of input text
     * @param string $summaryLengthBucket Length bucket: "small", "medium", "large"
     * @return int Calculated summary length in words
     * @throws Exception
     */
    private function calculateSummaryLength(int $wordCount, string $summaryLengthBucket): int
    {
        $summaryLength = match ($summaryLengthBucket) {
            'small' => intval($wordCount / 5),
            'medium' => intval($wordCount / 4),
            'large' => intval($wordCount / 3),
            default => throw new Exception("Incorrect size bucket: {$summaryLengthBucket}")
        };

        // Apply minimum and maximum constraints
        if ($summaryLength < 75) {
            // Allow for a reasonable summary, even if submission itself is very short
            $summaryLength = 75;
            error_log("Calculated summary length was too small. Setting summary_length to minimum: {$summaryLength}");
        } elseif ($summaryLength > 350) {
            // Allow for a reasonable summary, even if submission itself is very long
            $summaryLength = 350;
            error_log("Calculated summary length was too large. Setting summary_length to maximum: {$summaryLength}");
        } else {
            error_log("Calculated summary length: {$summaryLength}");
        }

        return $summaryLength;
    }

    /**
     * Get style formatting string for the summary
     * 
     * @param string $summaryStyle Style: "bullet point", "report", "balanced"
     * @return string Style instruction string
     * @throws Exception
     */
    private function getStyleString(string $summaryStyle): string
    {
        return match ($summaryStyle) {
            'bullet point' => 'The summary should use bullet points where possible',
            'report' => 'The summary should avoid bullet points and use only sentences and paragraphs.',
            'balanced' => '',
            default => throw new Exception("Invalid summary style: {$summaryStyle}")
        };
    }

    /**
     * Generate summarisation prompt using standardized template
     * 
     * @param array $keywords Keywords to include
     * @param string $styleString Style formatting instructions
     * @param int $summaryLength Target summary length in words
     * @param string $submission Main submission text
     * @param string $attachmentText Additional attachment text
     * @return string Complete prompt for summarization
     */
    private function getSummarisationPrompt(
        array $keywords,
        string $styleString,
        int $summaryLength,
        string $submission,
        string $attachmentText
    ): string {
        $keywordsString = !empty($keywords) ? implode(', ', $keywords) : '';
        
        return sprintf(
            PromptTemplates::SUMMARISATION_PROMPT_TEMPLATE,
            $keywordsString,
            $styleString,
            $summaryLength,
            $submission,
            $attachmentText
        );
    }

    /**
     * Generate source attribution prompt using standardized template
     * 
     * @param string $summary Generated summary
     * @param string $submission Original submission
     * @return string Complete prompt for source attribution
     */
    private function getSourceAttributionPrompt(string $summary, string $submission): string
    {
        return sprintf(
            PromptTemplates::SOURCE_ATTRIBUTION_PROMPT_TEMPLATE,
            $summary,
            $submission
        );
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
            'summarisation_model' => ModelIds::LLAMA_3_3_70B_INSTRUCT,
            'source_attribution_model' => ModelIds::LLAMA_3_3_70B_INSTRUCT,
            'url' => $this->summarisationModel->getServiceInfo()['url'] ?? 'N/A'
        ];
    }
}
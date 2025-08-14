<?php

namespace IBMCloud\Utils;

/**
 * Text processing utilities for civic proposal processing.
 */
class TextUtils
{
    /**
     * Count words in a text string.
     * 
     * @param string $text The text to count words in
     * @return int Number of words found
     */
    public static function countWords(string $text): int
    {
        // Use regex to find word boundaries, similar to Python's \b\w+\b pattern
        preg_match_all('/\b\w+\b/', $text, $matches);
        return count($matches[0]);
    }

    /**
     * Extract the first JSON structure found in a text string.
     * If none found, returns default structure for summary attribution.
     * 
     * @param string $text The text to extract JSON from
     * @return array Decoded JSON array
     */
    public static function extractJson(string $text): array
    {
        // Pattern to match JSON objects, handling nested structures and quoted strings
        $pattern = '/\{(?:[^{}]|"(?:\\\\.|[^"])*"|\'(?:\\\\.|[^\'])*\'|\{(?:[^{}]|"(?:\\\\.|[^"])*"|\'(?:\\\\.|[^\'])*\')*\})*\}/';
        
        if (preg_match($pattern, $text, $matches)) {
            $jsonString = $matches[0];
            $decoded = json_decode($jsonString, true);
            
            // Return decoded JSON if valid, otherwise return default structure
            return $decoded !== null ? $decoded : ['summary_attribution' => []];
        }
        
        // Return default structure if no JSON found
        return ['summary_attribution' => []];
    }

    /**
     * Find the character start and end positions of a substring within text.
     * 
     * @param string $text The text to search in
     * @param string $substring The substring to find
     * @return array|null Array with [start, end] positions or null if not found
     */
    public static function findSubstringLocation(string $text, string $substring): ?array
    {
        $startIndex = strpos($text, $substring);
        
        if ($startIndex === false) {
            return null; // Substring not found
        }
        
        $endIndex = $startIndex + strlen($substring);
        
        return [$startIndex, $endIndex];
    }
}
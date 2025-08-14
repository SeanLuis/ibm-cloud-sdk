<?php

namespace Sean\IbmPhpSdk\IBMCloud\WatsonX\Params;

/**
 * WatsonX Text Generation Parameters
 * 
 * Handles parameter validation and configuration for text generation requests
 */
class GenerationParams
{
    private array $params;

    /**
     * Constructor
     * 
     * @param array $params Initial parameters
     */
    public function __construct(array $params = [])
    {
        $this->params = $this->validateParams($params);
    }

    /**
     * Set decoding method
     * 
     * @param string $method 'greedy' or 'sample'
     * @return self
     * @throws \InvalidArgumentException
     */
    public function setDecodingMethod(string $method): self
    {
        if (!in_array($method, ['greedy', 'sample'], true)) {
            throw new \InvalidArgumentException("Invalid decoding method: $method");
        }
        
        $this->params['decoding_method'] = $method;
        return $this;
    }

    /**
     * Set maximum new tokens
     * 
     * @param int $tokens Maximum number of tokens to generate (1-4000)
     * @return self
     * @throws \InvalidArgumentException
     */
    public function setMaxNewTokens(int $tokens): self
    {
        if ($tokens < 1 || $tokens > 4000) {
            throw new \InvalidArgumentException("Max new tokens must be between 1 and 4000");
        }
        
        $this->params['max_new_tokens'] = $tokens;
        return $this;
    }

    /**
     * Set minimum new tokens
     * 
     * @param int $tokens Minimum number of tokens to generate (0-3999)
     * @return self
     * @throws \InvalidArgumentException
     */
    public function setMinNewTokens(int $tokens): self
    {
        if ($tokens < 0 || $tokens > 3999) {
            throw new \InvalidArgumentException("Min new tokens must be between 0 and 3999");
        }
        
        $this->params['min_new_tokens'] = $tokens;
        return $this;
    }

    /**
     * Set temperature for sampling
     * 
     * @param float $temperature Temperature value (0.0-2.0)
     * @return self
     * @throws \InvalidArgumentException
     */
    public function setTemperature(float $temperature): self
    {
        if ($temperature < 0.0 || $temperature > 2.0) {
            throw new \InvalidArgumentException("Temperature must be between 0.0 and 2.0");
        }
        
        $this->params['temperature'] = $temperature;
        return $this;
    }

    /**
     * Set top-k sampling parameter
     * 
     * @param int $topK Top-k value (1-100)
     * @return self
     * @throws \InvalidArgumentException
     */
    public function setTopK(int $topK): self
    {
        if ($topK < 1 || $topK > 100) {
            throw new \InvalidArgumentException("Top-k must be between 1 and 100");
        }
        
        $this->params['top_k'] = $topK;
        return $this;
    }

    /**
     * Set top-p sampling parameter
     * 
     * @param float $topP Top-p value (0.0-1.0)
     * @return self
     * @throws \InvalidArgumentException
     */
    public function setTopP(float $topP): self
    {
        if ($topP < 0.0 || $topP > 1.0) {
            throw new \InvalidArgumentException("Top-p must be between 0.0 and 1.0");
        }
        
        $this->params['top_p'] = $topP;
        return $this;
    }

    /**
     * Set repetition penalty
     * 
     * @param float $penalty Repetition penalty (1.0-2.0)
     * @return self
     * @throws \InvalidArgumentException
     */
    public function setRepetitionPenalty(float $penalty): self
    {
        if ($penalty < 1.0 || $penalty > 2.0) {
            throw new \InvalidArgumentException("Repetition penalty must be between 1.0 and 2.0");
        }
        
        $this->params['repetition_penalty'] = $penalty;
        return $this;
    }

    /**
     * Set stop sequences
     * 
     * @param array $sequences Array of stop sequences
     * @return self
     * @throws \InvalidArgumentException
     */
    public function setStopSequences(array $sequences): self
    {
        if (count($sequences) > 6) {
            throw new \InvalidArgumentException("Maximum 6 stop sequences allowed");
        }
        
        $this->params['stop_sequences'] = $sequences;
        return $this;
    }

    /**
     * Set random seed for reproducibility
     * 
     * @param int $seed Random seed
     * @return self
     */
    public function setSeed(int $seed): self
    {
        $this->params['seed'] = $seed;
        return $this;
    }

    /**
     * Get all parameters
     * 
     * @return array Parameter array
     */
    public function toArray(): array
    {
        return $this->params;
    }

    /**
     * Create parameters for deterministic generation
     * 
     * @return self
     */
    public static function createDeterministic(): self
    {
        return new self([
            'decoding_method' => 'sample',
            'temperature' => 0,
            'top_k' => 1,
            'top_p' => 0.0000001,
            'seed' => 42
        ]);
    }

    /**
     * Create parameters for creative generation
     * 
     * @return self
     */
    public static function createCreative(): self
    {
        return new self([
            'decoding_method' => 'sample',
            'temperature' => 0.7,
            'top_k' => 50,
            'top_p' => 0.9
        ]);
    }

    /**
     * Validate parameter values
     * 
     * @param array $params Parameters to validate
     * @return array Validated parameters
     * @throws \InvalidArgumentException
     */
    private function validateParams(array $params): array
    {
        $validParams = [
            'decoding_method', 'max_new_tokens', 'min_new_tokens',
            'temperature', 'top_k', 'top_p', 'repetition_penalty',
            'stop_sequences', 'seed'
        ];

        $validated = [];
        
        foreach ($params as $key => $value) {
            if (!in_array($key, $validParams, true)) {
                throw new \InvalidArgumentException("Invalid parameter: $key");
            }
            $validated[$key] = $value;
        }

        return $validated;
    }
}
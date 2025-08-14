<?php

namespace Sean\IbmPhpSdk\IBMCloud\WatsonX\TextExtraction\Models;

/**
 * Text Extraction Request Model
 * 
 * Represents a text extraction request configuration
 */
class ExtractionRequest
{
    private string $projectId;
    private array $documentReference;
    private array $resultsReference;
    private array $parameters;
    private array $custom;

    /**
     * Constructor
     * 
     * @param string $projectId WatsonX project ID
     * @param array $documentReference Document reference configuration
     * @param array $resultsReference Results reference configuration
     * @param array $parameters Optional extraction parameters
     * @param array $custom Optional custom properties
     */
    public function __construct(
        string $projectId,
        array $documentReference,
        array $resultsReference,
        array $parameters = [],
        array $custom = []
    ) {
        $this->projectId = $projectId;
        $this->documentReference = $documentReference;
        $this->resultsReference = $resultsReference;
        $this->parameters = $parameters;
        $this->custom = $custom;
    }

    /**
     * Create request for connection asset
     * 
     * @param string $projectId Project ID
     * @param string $documentConnectionId Document connection ID
     * @param string $documentFileName Document file name
     * @param string $resultsConnectionId Results connection ID
     * @param string $resultsFileName Results file name
     * @param array $parameters Extraction parameters
     * @return self
     */
    public static function createConnectionAssetRequest(
        string $projectId,
        string $documentConnectionId,
        string $documentFileName,
        string $resultsConnectionId,
        string $resultsFileName,
        array $parameters = []
    ): self {
        $documentRef = [
            'type' => 'connection_asset',
            'connection' => ['id' => $documentConnectionId],
            'location' => ['file_name' => $documentFileName]
        ];

        $resultsRef = [
            'type' => 'connection_asset',
            'connection' => ['id' => $resultsConnectionId],
            'location' => ['file_name' => $resultsFileName]
        ];

        return new self($projectId, $documentRef, $resultsRef, $parameters);
    }

    /**
     * Create request for inline content
     * 
     * @param string $projectId Project ID
     * @param string $content Base64 encoded content
     * @param string $fileName Original file name
     * @param array $parameters Extraction parameters
     * @return self
     */
    public static function createInlineRequest(
        string $projectId,
        string $content,
        string $fileName,
        array $parameters = []
    ): self {
        $documentRef = [
            'type' => 'inline',
            'content' => $content,
            'filename' => $fileName
        ];

        $resultsRef = [
            'type' => 'inline'
        ];

        return new self($projectId, $documentRef, $resultsRef, $parameters);
    }

    /**
     * Convert to array for API request
     * 
     * @return array
     */
    public function toArray(): array
    {
        $data = [
            'project_id' => $this->projectId,
            'document_reference' => $this->documentReference,
            'results_reference' => $this->resultsReference
        ];

        if (!empty($this->parameters)) {
            $data['parameters'] = $this->parameters;
        }

        if (!empty($this->custom)) {
            $data['custom'] = $this->custom;
        }

        return $data;
    }

    /**
     * Get project ID
     * 
     * @return string
     */
    public function getProjectId(): string
    {
        return $this->projectId;
    }

    /**
     * Get document reference
     * 
     * @return array
     */
    public function getDocumentReference(): array
    {
        return $this->documentReference;
    }

    /**
     * Get results reference
     * 
     * @return array
     */
    public function getResultsReference(): array
    {
        return $this->resultsReference;
    }

    /**
     * Get parameters
     * 
     * @return array
     */
    public function getParameters(): array
    {
        return $this->parameters;
    }

    /**
     * Set parameters
     * 
     * @param array $parameters
     * @return self
     */
    public function setParameters(array $parameters): self
    {
        $this->parameters = $parameters;
        return $this;
    }

    /**
     * Add parameter
     * 
     * @param string $key
     * @param mixed $value
     * @return self
     */
    public function addParameter(string $key, $value): self
    {
        $this->parameters[$key] = $value;
        return $this;
    }

    /**
     * Get custom properties
     * 
     * @return array
     */
    public function getCustom(): array
    {
        return $this->custom;
    }

    /**
     * Set custom properties
     * 
     * @param array $custom
     * @return self
     */
    public function setCustom(array $custom): self
    {
        $this->custom = $custom;
        return $this;
    }

    /**
     * Add custom property
     * 
     * @param string $key
     * @param mixed $value
     * @return self
     */
    public function addCustom(string $key, $value): self
    {
        $this->custom[$key] = $value;
        return $this;
    }
}
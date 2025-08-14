<?php

namespace Sean\IbmPhpSdk\IBMCloud\WatsonX\TextExtraction\Params;

/**
 * Text Extraction Parameters
 * 
 * Provides convenient methods for creating extraction parameter configurations
 */
class ExtractionParams
{
    // Output formats
    public const OUTPUT_ASSEMBLY = 'assembly';
    public const OUTPUT_MARKDOWN = 'md';
    public const OUTPUT_JSON = 'json';

    // Processing modes
    public const MODE_FAST = 'fast';
    public const MODE_HIGH_QUALITY = 'high_quality';

    // OCR modes
    public const OCR_ENABLED = 'enabled';
    public const OCR_DISABLED = 'disabled';
    public const OCR_AUTO = 'auto';

    // Common languages
    public const LANG_ENGLISH = 'en';
    public const LANG_FRENCH = 'fr';
    public const LANG_GERMAN = 'de';
    public const LANG_SPANISH = 'es';
    public const LANG_ITALIAN = 'it';
    public const LANG_PORTUGUESE = 'pt';
    public const LANG_DUTCH = 'nl';
    public const LANG_CHINESE = 'zh';
    public const LANG_JAPANESE = 'ja';
    public const LANG_KOREAN = 'ko';

    private array $parameters = [];

    /**
     * Constructor
     * 
     * @param array $parameters Initial parameters
     */
    public function __construct(array $parameters = [])
    {
        $this->parameters = $parameters;
    }

    /**
     * Create parameters for fast processing
     * 
     * @return self
     */
    public static function createFast(): self
    {
        return new self([
            'requested_outputs' => [self::OUTPUT_MARKDOWN],
            'mode' => self::MODE_FAST,
            'ocr_mode' => self::OCR_DISABLED
        ]);
    }

    /**
     * Create parameters for high-quality processing
     * 
     * @return self
     */
    public static function createHighQuality(): self
    {
        return new self([
            'requested_outputs' => [self::OUTPUT_ASSEMBLY, self::OUTPUT_MARKDOWN],
            'mode' => self::MODE_HIGH_QUALITY,
            'ocr_mode' => self::OCR_ENABLED
        ]);
    }

    /**
     * Create parameters for OCR processing
     * 
     * @param array $languages OCR languages (default: ['en'])
     * @return self
     */
    public static function createOCR(array $languages = [self::LANG_ENGLISH]): self
    {
        $params = new self([
            'requested_outputs' => [self::OUTPUT_ASSEMBLY, self::OUTPUT_MARKDOWN],
            'mode' => self::MODE_HIGH_QUALITY,
            'ocr_mode' => self::OCR_ENABLED
        ]);

        $params->setOCRLanguages($languages);
        return $params;
    }

    /**
     * Create parameters for document processing (PDF, DOCX, etc.)
     * 
     * @param bool $enableOCR Whether to enable OCR for scanned content
     * @return self
     */
    public static function createDocument(bool $enableOCR = true): self
    {
        return new self([
            'requested_outputs' => [self::OUTPUT_ASSEMBLY, self::OUTPUT_MARKDOWN],
            'mode' => self::MODE_HIGH_QUALITY,
            'ocr_mode' => $enableOCR ? self::OCR_ENABLED : self::OCR_DISABLED
        ]);
    }

    /**
     * Create parameters for image processing
     * 
     * @param array $languages OCR languages
     * @return self
     */
    public static function createImage(array $languages = [self::LANG_ENGLISH]): self
    {
        $params = new self([
            'requested_outputs' => [self::OUTPUT_ASSEMBLY, self::OUTPUT_MARKDOWN],
            'mode' => self::MODE_HIGH_QUALITY,
            'ocr_mode' => self::OCR_ENABLED
        ]);

        $params->setOCRLanguages($languages);
        return $params;
    }

    /**
     * Set requested output formats
     * 
     * @param array $outputs Array of output formats
     * @return self
     */
    public function setRequestedOutputs(array $outputs): self
    {
        $this->parameters['requested_outputs'] = $outputs;
        return $this;
    }

    /**
     * Add output format
     * 
     * @param string $output Output format
     * @return self
     */
    public function addOutput(string $output): self
    {
        if (!isset($this->parameters['requested_outputs'])) {
            $this->parameters['requested_outputs'] = [];
        }

        if (!in_array($output, $this->parameters['requested_outputs'])) {
            $this->parameters['requested_outputs'][] = $output;
        }

        return $this;
    }

    /**
     * Set processing mode
     * 
     * @param string $mode Processing mode (fast or high_quality)
     * @return self
     */
    public function setMode(string $mode): self
    {
        $this->parameters['mode'] = $mode;
        return $this;
    }

    /**
     * Set OCR mode
     * 
     * @param string $ocrMode OCR mode (enabled, disabled, auto)
     * @return self
     */
    public function setOCRMode(string $ocrMode): self
    {
        $this->parameters['ocr_mode'] = $ocrMode;
        return $this;
    }

    /**
     * Set OCR languages
     * 
     * @param array $languages Array of language codes
     * @return self
     */
    public function setOCRLanguages(array $languages): self
    {
        if (!isset($this->parameters['steps'])) {
            $this->parameters['steps'] = [];
        }

        $this->parameters['steps']['ocr'] = [
            'languages_list' => $languages
        ];

        return $this;
    }

    /**
     * Enable table processing
     * 
     * @param bool $enabled Whether to enable table processing
     * @return self
     */
    public function enableTableProcessing(bool $enabled = true): self
    {
        if (!isset($this->parameters['steps'])) {
            $this->parameters['steps'] = [];
        }

        $this->parameters['steps']['tables_processing'] = [
            'enabled' => $enabled
        ];

        return $this;
    }

    /**
     * Set custom parameter
     * 
     * @param string $key Parameter key
     * @param mixed $value Parameter value
     * @return self
     */
    public function setParameter(string $key, $value): self
    {
        $this->parameters[$key] = $value;
        return $this;
    }

    /**
     * Get parameter value
     * 
     * @param string $key Parameter key
     * @param mixed $default Default value if key doesn't exist
     * @return mixed
     */
    public function getParameter(string $key, $default = null)
    {
        return $this->parameters[$key] ?? $default;
    }

    /**
     * Check if parameter exists
     * 
     * @param string $key Parameter key
     * @return bool
     */
    public function hasParameter(string $key): bool
    {
        return isset($this->parameters[$key]);
    }

    /**
     * Remove parameter
     * 
     * @param string $key Parameter key
     * @return self
     */
    public function removeParameter(string $key): self
    {
        unset($this->parameters[$key]);
        return $this;
    }

    /**
     * Get all parameters as array
     * 
     * @return array
     */
    public function toArray(): array
    {
        return $this->parameters;
    }

    /**
     * Create from array
     * 
     * @param array $parameters Parameters array
     * @return self
     */
    public static function fromArray(array $parameters): self
    {
        return new self($parameters);
    }

    /**
     * Merge with another parameters object
     * 
     * @param ExtractionParams $other Other parameters
     * @return self
     */
    public function merge(ExtractionParams $other): self
    {
        $this->parameters = array_merge($this->parameters, $other->toArray());
        return $this;
    }

    /**
     * Get recommended parameters for file type
     * 
     * @param string $fileExtension File extension (without dot)
     * @return self
     */
    public static function forFileType(string $fileExtension): self
    {
        $fileExtension = strtolower($fileExtension);

        switch ($fileExtension) {
            case 'pdf':
                return self::createDocument(true);

            case 'docx':
            case 'doc':
            case 'rtf':
                return self::createDocument(false);

            case 'txt':
            case 'md':
                return self::createFast();

            case 'jpg':
            case 'jpeg':
            case 'png':
            case 'tiff':
            case 'tif':
            case 'bmp':
                return self::createImage();

            default:
                return self::createHighQuality();
        }
    }

    /**
     * Get available output formats
     * 
     * @return array
     */
    public static function getAvailableOutputs(): array
    {
        return [
            self::OUTPUT_ASSEMBLY,
            self::OUTPUT_MARKDOWN,
            self::OUTPUT_JSON
        ];
    }

    /**
     * Get available processing modes
     * 
     * @return array
     */
    public static function getAvailableModes(): array
    {
        return [
            self::MODE_FAST,
            self::MODE_HIGH_QUALITY
        ];
    }

    /**
     * Get available OCR modes
     * 
     * @return array
     */
    public static function getAvailableOCRModes(): array
    {
        return [
            self::OCR_ENABLED,
            self::OCR_DISABLED,
            self::OCR_AUTO
        ];
    }

    /**
     * Get supported languages
     * 
     * @return array
     */
    public static function getSupportedLanguages(): array
    {
        return [
            self::LANG_ENGLISH,
            self::LANG_FRENCH,
            self::LANG_GERMAN,
            self::LANG_SPANISH,
            self::LANG_ITALIAN,
            self::LANG_PORTUGUESE,
            self::LANG_DUTCH,
            self::LANG_CHINESE,
            self::LANG_JAPANESE,
            self::LANG_KOREAN
        ];
    }
}
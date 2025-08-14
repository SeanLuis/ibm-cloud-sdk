# IBM Cloud SDK for PHP

A comprehensive PHP SDK for IBM Cloud services with full support for WatsonX AI, including Foundation Models, Text Extraction, and Cloud Object Storage integration.

## Features

- **WatsonX Foundation Models** - Complete integration with IBM WatsonX AI for text generation
- **WatsonX Text Extraction** - Advanced document processing and text extraction from various file formats
- **Cloud Object Storage (COS)** - Full support for IBM Cloud Object Storage operations
- **Connection Manager** - Independent connection management for Data Platform API
- **Natural Language Understanding (NLU)** - Text analysis and entity extraction
- **Text-to-Speech (TTS)** - Convert text to natural-sounding audio
- **Speech-to-Text (STT)** - Transcribe audio to text

## Requirements

| Requirement       | Version Required | Link                               |
|-------------------|------------------|-----------------------------------|
| PHP               | >=8.1            | https://www.php.net/downloads     |
| GuzzleHTTP/Guzzle | ^7.5             | https://github.com/guzzle/guzzle  |
| Symfony/Yaml      | ^6.2             | https://github.com/symfony/yaml   |
| Symfony/Dotenv    | ^6.2             | https://github.com/symfony/dotenv |
| ext-yaml          | *                | PHP Extension                     |
| ext-fileinfo      | *                | PHP Extension                     |
| ext-curl          | *                | PHP Extension                     |
| ext-simplexml     | *                | PHP Extension                     |
| ext-json          | *                | PHP Extension                     |

## Installation

Install the SDK using Composer:

```bash
composer require nshkuro/ibm-cloud-sdk
```

## Configuration

Configure your IBM Cloud credentials using either YAML or ENV files:

### YAML Configuration (ibm-cloud.yaml)

```yaml
ibm:
    api_key: "<IBM_CLOUD_API_KEY>"
    url: "<IBM_CLOUD_URL>"

watsonx:
    api_key: "<WATSONX_API_KEY>"
    project_id: "<WATSONX_PROJECT_ID>"
    ml_url: "<WATSONX_ML_URL>"
    data_platform_url: "<DATA_PLATFORM_URL>"

cos:
    access_key: "<IBM_COS_ACCESS_KEY>"
    secret_key: "<IBM_COS_SECRET_KEY>"
    url: "<IBM_COS_URL>"
    region: "<IBM_COS_REGION>"
    bucket: "<IBM_COS_BUCKET>"
    instance_id: "<IBM_COS_INSTANCE_ID>"

nlu:
    api_key: "<IBM_NLU_API_KEY>"
    url: "<IBM_NLU_URL>"
    version: "<IBM_NLU_VERSION>"

tts:
    api_key: "<IBM_TTS_API_KEY>"
    url: "<IBM_TTS_URL>"
    version: "<IBM_TTS_VERSION>"
    
stt:
    api_key: "<IBM_STT_API_KEY>"
    url: "<IBM_STT_URL>"
    version: "<IBM_STT_VERSION>"
```

### Environment Variables (.env)

```dotenv
WATSONX_API_KEY=<WATSONX_API_KEY>
WATSONX_PROJECT_ID=<WATSONX_PROJECT_ID>
WATSONX_ML_URL=<WATSONX_ML_URL>
WATSONX_DATA_PLATFORM_URL=<DATA_PLATFORM_URL>

IBM_COS_ACCESS_KEY=<IBM_COS_ACCESS_KEY>
IBM_COS_SECRET_KEY=<IBM_COS_SECRET_KEY>
IBM_COS_URL=<IBM_COS_URL>
IBM_COS_REGION=<IBM_COS_REGION>
IBM_COS_BUCKET=<IBM_COS_BUCKET>
IBM_COS_INSTANCE_ID=<IBM_COS_INSTANCE_ID>

IBM_NLU_API_KEY=<IBM_NLU_API_KEY>
IBM_NLU_URL=<IBM_NLU_URL>
IBM_NLU_VERSION=<IBM_NLU_VERSION>

IBM_TTS_API_KEY=<IBM_TTS_API_KEY>
IBM_TTS_URL=<IBM_TTS_URL>
IBM_TTS_VERSION=<IBM_TTS_VERSION>

IBM_STT_API_KEY=<IBM_STT_API_KEY>
IBM_STT_URL=<IBM_STT_URL>
IBM_STT_VERSION=<IBM_STT_VERSION>

IBM_CLOUD_API_KEY=<IBM_CLOUD_APIKEY>
IBM_CLOUD_URL=<IBM_CLOUD_URL>
```

# WatsonX AI Integration

## WatsonX Foundation Models

The Foundation Models service provides access to IBM's advanced AI models for text generation, summarization, and more.

### Basic Usage

```php
use IBMCloud\WatsonX\Foundation\FoundationModels;
use IBMCloud\WatsonX\Params\GenerationParams;
use IBMCloud\WatsonX\Enums\ModelIds;

// Initialize the service
$fm = new FoundationModels($apiKey, $projectId, $wxUrl);

// Configure generation parameters
$params = new GenerationParams();
$params->setDecodingMethod('greedy')
       ->setMaxNewTokens(200)
       ->setTemperature(0.7)
       ->setTopP(0.9);

// Generate text
$prompt = "Explain the benefits of cloud computing in simple terms:";
$response = $fm->generateText(
    $prompt,
    ModelIds::GRANITE_13B_CHAT_V2,
    $params
);

echo $response['results'][0]['generated_text'];
```

### Supported Models

The SDK includes an extensive enum of supported models:

```php
use IBMCloud\WatsonX\Enums\ModelIds;

// Examples of available models
ModelIds::GRANITE_13B_CHAT_V2
ModelIds::LLAMA_3_70B_INSTRUCT
ModelIds::MIXTRAL_8X7B_INSTRUCT
ModelIds::FLAN_T5_XXL
// ... and many more
```

### Advanced Generation Parameters

```php
$params = new GenerationParams();
$params->setDecodingMethod('sample')
       ->setMaxNewTokens(500)
       ->setMinNewTokens(50)
       ->setTemperature(0.8)
       ->setTopP(0.95)
       ->setTopK(50)
       ->setRepetitionPenalty(1.1)
       ->setStopSequences(["\n\n", "END"])
       ->setIncludeStopSequence(false);
```

## WatsonX Text Extraction

The Text Extraction service processes documents and extracts structured text from various file formats including PDF, Excel, Word, and more.

### Basic Text Extraction

```php
use IBMCloud\WatsonX\TextExtraction\TextExtraction;
use IBMCloud\WatsonX\ConnectionManager;
use IBMCloud\COS\CloudObjectStorage;

// Initialize Cloud Object Storage
$cos = new CloudObjectStorage(
    $cosAccessKey,
    $cosSecretKey,
    $cosUrl
);

// Initialize Connection Manager
$connectionManager = new ConnectionManager($token, $projectId, $wxUrl);

// Create or get existing connection
$connectionId = $connectionManager->getOrCreateConnection(
    'My Text Extraction Connection',
    $cosUrl,
    $bucket,
    $cosAccessKey,
    $cosSecretKey
);

// Initialize Text Extraction with connection
$textExtraction = new TextExtraction(
    $token,
    $projectId,
    $cos,
    $bucket,
    $connectionId,
    $wxUrl
);

// Extract text from a file
$fileContent = file_get_contents('document.pdf');
$extractedText = $textExtraction->extractTextFromFile(
    $fileContent,
    'document.pdf'
);

echo $extractedText;
```

### Advanced Extraction with Parameters

```php
use IBMCloud\WatsonX\TextExtraction\Params\ExtractionParams;

// Configure extraction parameters
$params = new ExtractionParams();
$params->setOcrEnabled(true)
       ->setTableExtractionEnabled(true)
       ->setFormatConversion('markdown')
       ->setLanguageHint('en');

// Extract with custom parameters
$result = $textExtraction->extractTextFromFile(
    $fileContent,
    'complex_document.xlsx',
    $params
);
```

## Connection Manager

The Connection Manager provides independent management of Data Platform API connections, enabling reusable connections across services.

### Creating and Managing Connections

```php
use IBMCloud\WatsonX\ConnectionManager;

// Initialize Connection Manager
$connectionManager = new ConnectionManager($token, $projectId, $wxUrl);

// Create a new connection
$connectionId = $connectionManager->createDataConnection(
    'Production Data Connection',
    $cosUrl,
    $bucket,
    $accessKey,
    $secretKey,
    'Production connection for document processing'
);

// List all connections
$connections = $connectionManager->listConnections();
foreach ($connections as $connection) {
    echo "Connection: {$connection['entity']['name']} - ID: {$connection['metadata']['asset_id']}\n";
}

// Find connection by name
$existingConnectionId = $connectionManager->findConnectionByName('Production Data Connection');

// Get or create connection (reuses existing if found)
$connectionId = $connectionManager->getOrCreateConnection(
    'Reusable Connection',
    $cosUrl,
    $bucket,
    $accessKey,
    $secretKey
);
```

### Clean Architecture Pattern

The SDK follows clean architecture principles with separated concerns:

```php
// 1. Create independent Connection Manager
$connectionManager = new ConnectionManager($token, $projectId, $wxUrl);

// 2. Get/create connection ID
$connectionId = $connectionManager->getOrCreateConnection(...);

// 3. Pass connection ID to services that need it
$textExtraction = new TextExtraction(
    $token,
    $projectId,
    $cos,
    $bucket,
    $connectionId,  // Pass the connection ID
    $wxUrl
);

// Connection Manager can be reused across different services
$anotherService = new AnotherWatsonXService($token, $projectId, $connectionId);
```

## Cloud Object Storage (COS)

Enhanced Cloud Object Storage support with HMAC authentication:

### HMAC Authentication

```php
use IBMCloud\COS\CloudObjectStorage;

// Initialize COS with HMAC credentials
$cos = new CloudObjectStorage(
    $accessKey,
    $secretKey,
    $cosUrl,
    $region // optional
);

// Upload a file
$cos->putObject($bucket, 'file.txt', 'File content');

// Download a file
$content = $cos->getObject($bucket, 'file.txt');

// List objects
$objects = $cos->listObjects($bucket);

// Delete an object
$cos->deleteObject($bucket, 'file.txt');

// Copy object
$cos->copyObject($sourceBucket, 'source.txt', $destBucket, 'dest.txt');
```

## Natural Language Understanding (NLU)

Analyze text to extract entities, keywords, sentiment, and more:

```php
use IBMCloud\NLU\NaturalLanguageUnderstanding;
use IBMCloud\NLU\Params\NLUFeaturesParams;

// Initialize NLU
$nlu = new NaturalLanguageUnderstanding($token, $url, $version);

// Configure analysis features
$features = new NLUFeaturesParams([
    'entities' => [
        'sentiment' => true,
        'emotion' => true,
        'limit' => 10,
    ],
    'keywords' => [
        'sentiment' => true,
        'emotion' => true,
        'limit' => 10,
    ],
    'sentiment' => [
        'document' => true,
    ],
    'categories' => [
        'limit' => 5,
    ],
]);

// Analyze text
$text = "IBM Cloud provides powerful AI services for developers.";
$analysis = $nlu->analyze($text, $features);

// Access results
foreach ($analysis['keywords'] as $keyword) {
    echo "{$keyword['text']} - Relevance: {$keyword['relevance']}\n";
}
```

## Text-to-Speech (TTS)

Convert text to natural-sounding audio:

```php
use IBMCloud\TTS\TextToSpeech;
use IBMCloud\TTS\Enum\VoiceOptions;
use IBMCloud\TTS\Enum\AcceptOptions;

// Initialize TTS
$tts = new TextToSpeech($token, $url);

// Synthesize speech
$text = "Welcome to IBM Cloud SDK for PHP";
$audio = $tts->synthesize(
    $text,
    AcceptOptions::AUDIO_MP3,
    VoiceOptions::EN_US_ALLISON_V3_VOICE
);

// Save audio file
file_put_contents('output.mp3', $audio);
```

## Speech-to-Text (STT)

Transcribe audio to text:

```php
use IBMCloud\STT\SpeechToText;
use IBMCloud\STT\Params\SpeechToTextParams;
use IBMCloud\STT\Enum\MultimediaModels;

// Initialize STT
$stt = new SpeechToText($token, $url);

// Configure transcription parameters
$params = new SpeechToTextParams([
    'audio' => file_get_contents('audio.mp3'),
    'content_type' => 'audio/mp3',
    'model' => MultimediaModels::EN_US_BROADBAND,
    'timestamps' => true,
    'word_confidence' => true,
    'smart_formatting' => true
]);

// Transcribe audio
$transcript = $stt->recognize($params);
echo $transcript;
```

## Error Handling

The SDK provides comprehensive error handling:

```php
try {
    $result = $fm->generateText($prompt, $modelId, $params);
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage();
    
    if ($e->getCode() === 401) {
        echo "Authentication failed. Please check your API key.";
    } elseif ($e->getCode() === 429) {
        echo "Rate limit exceeded. Please try again later.";
    }
}
```

## Testing

Run the test suite:

```bash
# Run all tests
vendor/bin/phpunit ./tests

# Run specific service tests
vendor/bin/phpunit ./tests/WatsonX
vendor/bin/phpunit ./tests/COS
vendor/bin/phpunit ./tests/NLU
```

## Examples

Check the `examples/` directory for complete working examples:

- `watsonx_foundation_example.php` - Text generation with Foundation Models
- `text_extraction_excel_test.php` - Extract text from Excel files
- `text_extraction_clean_architecture.php` - Clean architecture pattern demonstration
- `simple_connection_example.php` - Basic connection management
- `cos_example.php` - Cloud Object Storage operations
- `nlu_example.php` - Natural Language Understanding analysis

## Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

1. Fork the repository
2. Create your feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

## Support

- **Issues**: https://github.com/nshkuro/ibm-cloud-sdk/issues
- **Source**: https://github.com/nshkuro/ibm-cloud-sdk
- **Documentation**: https://github.com/nshkuro/ibm-cloud-sdk/wiki

## License

This project is licensed under the Apache-2.0 License - see the LICENSE file for details.

## Acknowledgments

- Original SDK by Sean Luis
- WatsonX AI integration by Nikolay Shkuro
- IBM Cloud Services documentation and APIs

## Upcoming Features

| Service                                | Description                                           | Status          |
|---------------------------------------|-------------------------------------------------------|-----------------|
| WatsonX Foundation Models             | Text generation with advanced AI models              | ✅ Complete     |
| WatsonX Text Extraction               | Document processing and text extraction              | ✅ Complete     |
| Connection Manager                    | Independent Data Platform API connection management  | ✅ Complete     |
| Cloud Object Storage (COS)            | Store and retrieve files with HMAC auth             | ✅ Complete     |
| Natural Language Understanding (NLU)  | Analyze and understand text                         | ✅ Complete     |
| Speech to Text (STT)                  | Transcribe spoken language into text                | ✅ Complete     |
| Text to Speech (TTS)                  | Convert written text into spoken language           | ✅ Complete     |
| Watson Assistant                      | Chatbots and virtual assistants                     | 🕐 In Progress  |
| Language Translator                   | Text translation capabilities                       | 🕐 In Progress  |
| Visual Recognition                    | Image recognition and analysis                      | 🕐 In Progress  |
| Cloud Databases                       | Database integration                                | 🕐 In Progress  |
| Cloud Functions                       | Serverless computing                                | 🕐 In Progress  |
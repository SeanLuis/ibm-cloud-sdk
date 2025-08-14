<?php

namespace IBMCloud\Utils;

/**
 * Prompt templates for civic proposal processing with AI models.
 */
class PromptTemplates
{
    /**
     * Template for summarizing civic proposals and feedback.
     * 
     * Format placeholders:
     * {0} - Keywords to consider
     * {1} - Style string (bullet points or paragraph instructions)
     * {2} - Maximum summary length in tokens
     * {3} - Local feedback text
     * {4} - Attachment text
     */
    public const SUMMARISATION_PROMPT_TEMPLATE = <<<'TEMPLATE'
<|begin_of_text|><|start_header_id|>system<|end_header_id|>
You are a local council assistant dealing with a new Local Plans which guides decisions on where and what type of development will be permitted, including housing, employment and infrastructure. These plans are crucial for managing growth, addressing local needs, and ensuring sustainable development.

The key policies which must be considered include:
  Housing: Identifying the need for new homes and where they should be located. 
  Employment: Allocating land for businesses and economic growth. 
  Infrastructure: Planning for essential services like transportation, utilities, and community facilities. 
  Environmental Protection: Identifying areas for conservation and protection of natural resources. 
  Sustainability: Integrating sustainable development principles into all aspects of the plan. 

Your task is to assess feedback to the new Local Plan and summarize it.

Instructions:
  1. Review the Feedback and Attachments: Look at the content of each submission to understand its main concerns, themes, suggestions or issues. If provided, take inspiration from the covering letter to help you identify the main topics.
  2. Evaluate the key message for each topic and summarise the Feedback relating to key policies, but do not state the key policy titles in the summary
  3. If the Feedback includes place names, road names etc, include them in the summary
  4. List and summarise the main topics. Do not introduce any other headings like "main topics:".
  5. If relevant to the summary, consider including the following keywords: {0}
  6. {1}
  7. The total length of the summary should not exceed {2} tokens.

For each topic you summarise:
  • Provide a clear and very concise summary.

<|eot_id|><|start_header_id|>input<|end_header_id|>

Local feedback:

{3}


Attachments:

{4}


<|eot_id|><|start_header_id|>assistant<|end_header_id|>
TEMPLATE;

    /**
     * Template for source attribution and verification of summaries.
     * 
     * Format placeholders:
     * {0} - Summary text to verify
     * {1} - Original source text for attribution
     */
    public const SOURCE_ATTRIBUTION_PROMPT_TEMPLATE = <<<'TEMPLATE'
<|begin_of_text|><|start_header_id|>system<|end_header_id|>
You are a helpful assistant tasked with checking if a text summary is accurate. You will be presented with the summary and the original source text.

Instructions:

1. Review the summary and split it into sections
2. For each section, find a corresponding reference or references in the source text that contributes to the summary section

For each reference you provide:
    • Provide a clear definition of why the reference is attributed to the summary section
    • Do not change the source text

Give your answer in the following JSON format. Only provide one json at the end of your answer.

<|eot_id|><|start_header_id|>example json<|end_header_id|>

{
  "summary_attribution": [
    {
      "summary_section": "The cat is old and frail",
      "source_attribution": "They have a puppy and a senior cat. The cat is almost 20 years old and suffers with mobility and other health issues. ",
      "justification": "The original text mentions the family own a cat which is almost 20 years old which is old for a cat. The original text cites the cat's mobility issues.",
    }
  ]
}

<|eot_id|><|start_header_id|>input<|end_header_id|>w
Summary:

{0}

Original source text:

{1}

<|eot_id|><|start_header_id|>assistant<|end_header_id|>
TEMPLATE;

    /**
     * Template for categorizing civic feedback and proposals.
     * 
     * Format placeholders:
     * {0} - List of predefined categories
     * {1} - Feedback text to categorize
     */
    public const CATEGORISATION_PROMPT_TEMPLATE = <<<'TEMPLATE'
You are a local government planning bot. Your task is to assess local feedback and categorize it after <<<>>> into one or more of the following predefined categories:

{0}

If the text doesn't fit into any of the above categories, classify it as:
other

You will only respond with a list of the categories. Do not include the word "Category". Do not provide explanations or notes. If it only fits one category still return a list with just one entry.

<<<
Feedback: {1}
>>>
TEMPLATE;
}
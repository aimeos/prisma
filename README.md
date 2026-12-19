# PHP Prisma

Light-weight PHP package for integrating multi-media and text related Large Language Models (LLMs) into your applications using a unified interface.

<nav>
<div class="method-header"><a href="#supported-providers">Supported providers</a></div>
<ul class="method-list">
    <li><a href="#audio">Audio</a></li>
    <li><a href="#image">Image</a></li>
    <li><a href="#text">Text</a></li>
    <li><a href="#video">Video</a></li>
</ul>
<div class="method-header"><a href="#api-usage">API usage</a></div>
<ul class="method-list">
    <li><a href="#ensure">ensure</a><span>: Ensures that the provider has implemented the method</span></li>
    <li><a href="#has">has</a><span>: Tests if the provider has implemented the method</span></li>
    <li><a href="#model">model</a><span>: Use the model passed by its name</span></li>
    <li><a href="#observe">observe</a><span>: Get notified about each provider operation</span></li>
    <li><a href="#withclientoptions">withClientOptions</a><span>: Add options for the Guzzle HTTP client</span></li>
    <li><a href="#withclientretry">withClientRetry</a><span>: Configure automatic retry for failed HTTP requests</span></li>
    <li><a href="#withinternalhosts">withInternalHosts</a><span>: Allow requests to hosts with internal IP addresses</span></li>
    <li><a href="#withmaxresponsesize">withMaxResponseSize</a><span>: Set the maximum bytes read for a single provider response</span></li>
    <li><a href="#withsystemprompt">withSystemPrompt</a><span>: Add a system prompt for the LLM</span></li>
    <li><a href="#withmessages">withMessages</a><span>: Add prior conversation turns for multi-turn chat</span></li>
    <li><a href="#withmaxtokens">withMaxTokens</a><span>: Set the maximum number of output tokens</span></li>
    <li><a href="#withreasoning">withReasoning</a><span>: Enable or minimize model reasoning</span></li>
    <li><a href="#withthinkingbudget">withThinkingBudget</a><span>: Set the thinking/reasoning budget in tokens</span></li>
    <li><a href="#response-objects">Response objects</a><span>: How data is returned by the API</span></li>
    <li><a href="#citations">Citations</a><span>: Source references from provider responses</span></li>
    <li><a href="#finish-reason">Finish reason</a><span>: Why generation stopped</span></li>
    <li><a href="#tool-steps">Tool steps</a><span>: Inspect tool call history</span></li>
    <li><a href="#rate-limit">Rate limit</a><span>: Rate limit information from providers</span></li>
</ul>
<div class="method-header"><a href="#schemas">Schemas</a></div>
<ul class="method-list">
    <li><a href="#building-schemas">Building schemas</a><span>: Define tool parameters using the fluent Schema builder</span></li>
    <li><a href="#from-arrays">From arrays</a><span>: Create schemas from JSON Schema arrays</span></li>
    <li><a href="#type-reference">Type reference</a><span>: Available types and their methods</span></li>
</ul>
<div class="method-header"><a href="#tools">Tools</a></div>
<ul class="method-list">
    <li><a href="#creating-tools">Creating tools</a><span>: Create tools using the Tools facade</span></li>
    <li><a href="#provider-tools">Provider tools</a><span>: Built-in tools executed server-side</span></li>
    <li><a href="#tool-state">Tool state</a><span>: Inspect the configured call limit</span></li>
    <li><a href="#tool-approval">Tool approval</a><span>: Let a human approve tool calls</span></li>
    <li><a href="#error-handling">Error handling</a><span>: Customize how tool errors are returned</span></li>
    <li><a href="#concurrent-tools">Concurrent tools</a><span>: Run tools in parallel</span></li>
    <li><a href="#decorating-tools">Decorating tools</a><span>: Wrap tools with additional behavior</span></li>
</ul>
<div class="method-header"><a href="#audio-api">Audio API</a></div>
<ul class="method-list">
    <li><a href="#cancel">cancel</a><span>: Cancel a pending audio job</span></li>
    <li><a href="#compose">compose</a><span>: Generate music from a prompt</span></li>
    <li><a href="#demix">demix</a><span>: Separate an audio file into its individual tracks</span></li>
    <li><a href="#denoise">denoise</a><span>: Remove noise from an audio file</span></li>
    <li><a href="#describe">describe</a><span>: Describe the content of an audio file</span></li>
    <li><a href="#resume">resume</a><span>: Continue polling an audio job in another process</span></li>
    <li><a href="#revoice">revoice</a><span>: Exchange the voice in an audio file</span></li>
    <li><a href="#speak">speak</a><span>: Convert text to speech in an audio file</span></li>
    <li><a href="#synthesize">synthesize</a><span>: Generate sound effects from a prompt</span></li>
    <li><a href="#transcribe">transcribe</a><span>: Converts speech of an audio file to text</span></li>
</ul>
<div class="method-header"><a href="#image-api">Image API</a></div>
<ul class="method-list">
    <li><a href="#background">background</a><span>: Replace background according to the prompt</span></li>
    <li><a href="#cancel-1">cancel</a><span>: Cancel a pending image job</span></li>
    <li><a href="#describe-1">describe</a><span>: Describe the content of an image</span></li>
    <li><a href="#detext">detext</a><span>: Remove all text from the image</span></li>
    <li><a href="#erase">erase</a><span>: Erase parts of the image</span></li>
    <li><a href="#imagine">imagine</a><span>: Generate an image from the prompt</span></li>
    <li><a href="#inpaint">inpaint</a><span>: Edit an image area according to a prompt</span></li>
    <li><a href="#isolate">isolate</a><span>: Remove the image background</span></li>
    <li><a href="#recognize">recognize</a><span>: Recognize the text in an image (OCR)</span></li>
    <li><a href="#relocate">relocate</a><span>: Place the foreground object on a new background</span></li>
    <li><a href="#repaint">repaint</a><span>: Repaint an image according to the prompt</span></li>
    <li><a href="#resume-1">resume</a><span>: Continue polling an image job in another process</span></li>
    <li><a href="#uncrop">uncrop</a><span>: Extend/outpaint the image</span></li>
    <li><a href="#upscale">upscale</a><span>: Scale up the image</span></li>
    <li><a href="#vectorize">vectorize</a><span>: Creates embedding vectors from images</span></li>
</ul>
<div class="method-header"><a href="#text-api">Text API</a></div>
<ul class="method-list">
    <li><a href="#decide">decide</a><span>: Answer typed questions with probabilities</span></li>
    <li><a href="#stream">stream</a><span>: Stream text deltas as they arrive</span></li>
    <li><a href="#structure">structure</a><span>: Generate structured output from a prompt and schema</span></li>
    <li><a href="#translate">translate</a><span>: Translate texts from one language to another</span></li>
    <li><a href="#vectorize-1">vectorize</a><span>: Creates embedding vectors from texts</span></li>
    <li><a href="#write">write</a><span>: Generate text from the given prompt</span></li>
</ul>
<div class="method-header"><a href="#video-api">Video API</a></div>
<ul class="method-list">
    <li><a href="#cancel-2">cancel</a><span>: Cancel a pending video job</span></li>
    <li><a href="#describe-2">describe</a><span>: Describe the content of a video</span></li>
    <li><a href="#extend">extend</a><span>: Continue a video according to the prompt</span></li>
    <li><a href="#imagine-1">imagine</a><span>: Generate a video from text and optional media</span></li>
    <li><a href="#repaint-1">repaint</a><span>: Repaint a video according to the prompt</span></li>
    <li><a href="#resume-2">resume</a><span>: Continue polling a video job in another process</span></li>
    <li><a href="#uncrop-1">uncrop</a><span>: Extend/outpaint the video frame</span></li>
    <li><a href="#upscale-1">upscale</a><span>: Scale up a video</span></li>
</ul>
<div class="method-header"><a href="CUSTOM-PROVIDERS">Custom providers</a></div>
</nav>

## Supported providers

- [Adobe Firefly](https://developer.adobe.com/firefly-services/docs/firefly-api/)
- [Alibaba](https://www.alibabacloud.com/help/en/model-studio/model-api-reference/)
- [Anthropic](https://docs.anthropic.com/en/api)
- [API4AI](https://api4.ai/docs/bg-removal)
- [AudioPod AI](https://audiopod.ai/)
- [Azure OpenAI](https://learn.microsoft.com/en-us/azure/ai-services/openai/)
- [Bedrock (AWS)](https://docs.aws.amazon.com/bedrock/)
- [Black Forest Labs](https://docs.bfl.ai/quick_start/introduction)
- [BytePlus ModelArk](https://docs.byteplus.com/en/docs/ModelArk)
- [Clipdrop](https://clipdrop.co/apis)
- [Cohere](https://docs.cohere.com/docs/the-cohere-platform)
- [DeepL](https://developers.deepl.com/docs)
- [Deepgram](https://deepgram.com/)
- [Deepseek](https://api-docs.deepseek.com/)
- [ElevenLabs](https://elevenlabs.io/docs/overview/intro)
- [Google Gemini](https://aistudio.google.com/models/gemini-2-5-flash-image)
- [Google Translate](https://cloud.google.com/translate/docs/reference/rest/v2/translate)
- [Google VertexAI](https://cloud.google.com/vertex-ai/generative-ai/docs)
- [Groq](https://groq.com/)
- [fal](https://fal.ai/docs)
- [Hydracept](https://hydracept.com/)
- [Ideogram](https://ideogram.ai/api)
- [ImagineArt](https://platform.imagine.art/docs)
- [Kimi](https://platform.kimi.ai/docs/overview)
- [Kling](https://kling.ai/document-api/)
- [Luma](https://docs.agents.lumalabs.ai/)
- [Meta Model API](https://dev.meta.ai/docs/overview)
- [MiniMax](https://platform.minimax.io/docs/)
- [Mistral](https://docs.mistral.ai/api)
- [ModelsLab](https://docs.modelslab.com/)
- [Murf](https://murf.ai/api)
- [Ollama](https://ollama.com/)
- [OpenAI](https://openai.com/api/)
- [Openrouter](https://openrouter.ai/docs/quickstart)
- [Perplexity](https://docs.perplexity.ai/)
- [Photoroom](https://docs.photoroom.com/)
- [Recraft](https://www.recraft.ai/docs/api-reference/getting-started)
- [Requesty](https://docs.requesty.ai/api-reference/overview)
- [Replicate](https://replicate.com/docs)
- [Runway](https://docs.dev.runwayml.com/)
- [TypeSafe](https://docs.typesafe.ai/)
- [VoyageAI](https://docs.voyageai.com/)
- [xAI](https://docs.x.ai/)
- [Z.AI](https://docs.z.ai/api-reference)

Text generation also works with OpenAI-compatible services (beta) by passing their `url` to an existing provider, see
[OpenAI-compatible gateways](#openai-compatible-gateways):

Responses API (use `openai`):

- [Hugging Face Inference Providers](https://huggingface.co/docs/inference-providers/)
- [LiteLLM](https://docs.litellm.ai/)
- [LM Studio](https://lmstudio.ai/docs/developer)
- [Portkey](https://portkey.ai/docs/)
- [vLLM](https://docs.vllm.ai/)

Chat Completions (use `ollama`):

- [Cerebras](https://inference-docs.cerebras.ai/)
- [Fireworks AI](https://docs.fireworks.ai/)
- [Helicone](https://docs.helicone.ai/)
- [Hyperbolic](https://www.hyperbolic.ai/docs)
- [llama.cpp](https://github.com/ggml-org/llama.cpp)
- [LocalAI](https://localai.io/)
- [Nebius Token Factory](https://docs.tokenfactory.nebius.com/)
- [Novita](https://docs.novita.ai/)
- [NVIDIA NIM](https://docs.api.nvidia.com/)
- [OVHcloud AI Endpoints](https://www.ovhcloud.com/en/public-cloud/ai-endpoints/)
- [SambaNova](https://docs.sambanova.ai/)
- [Scaleway Generative APIs](https://www.scaleway.com/en/docs/generative-apis/)
- [SiliconFlow](https://docs.siliconflow.com/)
- [Together AI](https://docs.together.ai/)
- [Vercel AI Gateway](https://vercel.com/docs/ai-gateway)

### Audio

|                       | cancel | compose | demix | denoise | describe | resume | revoice | speak | synthesize | transcribe |
| :---                  | :---:  | :---:   | :---: | :---:   | :---:    | :---:  | :---:   | :---: | :---:      | :---:      |
| **Alibaba**           |        | -       | -     | -       | -        |        | -       | yes   | -          | -          |
| **AudioPod**          | -      | -       | yes   | yes     | -        | yes    | yes     | yes   | -          | yes        |
| **Azure**             |        | -       | -     | -       | -        |        | -       | beta  | -          | beta       |
| **Deepgram**          |        | -       | -     | -       | -        |        | -       | yes   | -          | yes        |
| **ElevenLabs**        |        | -       | -     | -       | -        |        | yes     | yes   | -          | yes        |
| **fal**               | beta   | beta    | beta  | beta    | beta     | beta   | beta    | beta  | beta       | beta       |
| **Google Gemini**     |        | -       | -     | -       | yes      |        | -       | -     | -          | -          |
| **Groq**              |        | -       | -     | -       | yes      |        | -       | yes   | -          | yes        |
| **Hydracept**         | yes    | yes     | -     | -       | -        | yes    | -       | yes   | yes        | -          |
| **Meta**              |        | -       | -     | -       | beta     |        | -       | -     | -          | beta       |
| **Mistral**           |        | -       | -     | -       | yes      |        | -       | -     | -          | yes        |
| **Murf**              |        | -       | -     | -       | -        |        | yes     | yes   | -          | -          |
| **OpenAI**            |        | -       | -     | -       | yes      |        | -       | yes   | -          | yes        |
| **Openrouter**        |        | -       | -     | -       | yes      |        | -       | yes   | -          | yes        |
| **Z.AI**              |        | -       | -     | -       | -        |        | -       | -     | -          | yes        |

### Image

|                       | background | cancel | describe | detext | erase | imagine | inpaint | isolate | recognize | relocate | repaint | resume | uncrop | upscale | vectorize |
| :---                  | :---:      | :---:  | :---:    | :---:  | :---: | :---:   | :---:   | :---:   | :---:     | :---:    | :---:   | :---:  | :---:  | :---:   | :---:     |
| **Adobe Firefly**     | beta       | beta   | -        | -      | -     | beta    | beta    | -       | -         | beta     | beta    | beta   | beta   | beta    | -         |
| **Alibaba**           | -          |        | -        | -      | -     | yes     | -       | -       | -         | -        | -       |        | -      | -       | yes       |
| **API4AI**            | -          |        | -        | -      | -     | -       | -       | beta    | -         | beta     | -       |        | -      | -       | -         |
| **Azure**             | -          |        | -        | -      | -     | -       | -       | -       | beta      | -        | -       |        | -      | -       | -         |
| **Bedrock**           | -          |        | -        | -      | -     | yes     | yes     | yes     | -         | -        | -       |        | -      | -       | yes       |
| **Black Forest Labs** | -          | -      | -        | -      | -     | beta    | beta    | -       | -         | -        | beta    | beta   | beta   | -       | -         |
| **Clipdrop**          | yes        |        | -        | yes    | yes   | yes     | -       | yes     | -         | -        | -       |        | yes    | yes     | -         |
| **Cohere**            | -          |        | -        | -      | -     | -       | -       | -       | -         | -        | -       |        | -      | -       | yes       |
| **fal**               | beta       | beta   | beta     | beta   | beta  | beta    | beta    | beta    | beta      | beta     | beta    | beta   | beta   | beta    | -         |
| **Google Gemini**     | -          |        | yes      | -      | -     | yes     | -       | -       | -         | -        | yes     |        | -      | -       | -         |
| **Groq**              | -          |        | yes      | -      | -     | -       | -       | -       | -         | -        | -       |        | -      | -       | -         |
| **Hydracept**         | -          | yes    | -        | -      | -     | yes     | -       | -       | -         | -        | -       | beta   | -      | -       | -         |
| **Ideogram**          | yes        | -      | yes      | yes    | yes   | yes     | yes     | yes     | -         | -        | yes     | yes    | -      | yes     | -         |
| **ImagineArt**        | -          |        | -        | -      | -     | beta    | -       | -       | -         | -        | -       | beta   | -      | -       | -         |
| **Meta**              | -          |        | -        | -      | -     | beta    | -       | -       | -         | -        | beta    |        | -      | -       | -         |
| **Mistral**           | -          |        | -        | -      | -     | -       | -       | -       | yes       | -        | -       |        | -      | -       | -         |
| **ModelsLab**         | -          | -      | -        | -      | -     | beta    | -       | -       | -         | -        | -       | beta   | -      | -       | -         |
| **OpenAI**            | -          |        | yes      | -      | -     | yes     | yes     | -       | -         | -        | -       |        | -      | -       | -         |
| **Openrouter**        | -          |        | yes      | -      | -     | yes     | -       | -       | yes       | -        | yes     |        | -      | -       | yes       |
| **Photoroom**         | yes        |        | -        | yes    | -     | yes     | -       | yes     | -         | yes      | yes     |        | -      | beta    | -         |
| **Recraft**           | yes        |        | -        | -      | yes   | yes     | yes     | yes     | -         | -        | yes     |        | yes    | yes     | -         |
| **Replicate**         | -          | beta   | -        | -      | -     | beta    | -       | -       | -         | -        | -       | beta   | -      | -       | -         |
| **VoyageAI**          | -          |        | -        | -      | -     | -       | -       | -       | -         | -        | -       |        | -      | -       | yes       |
| **xAI**               | -          |        | -        | -      | -     | beta    | -       | -       | -         | -        | beta    |        | -      | -       | -         |
| **Z.AI**              | -          |        | -        | -      | -     | yes     | -       | -       | -         | -        | -       |        | -      | -       | -         |

### Text

|                       | stream | decide | structure | translate | vectorize | write | citations | custom tools | provider tools | system prompt | thinking budget |
| :---                  | :---: | :---:  | :---:      | :---:     | :---:     | :---: | :---:     | :---:        | :---:          | :---:         | :---:           |
| **Alibaba**           | yes   |        | yes        |           | yes       | yes   | -         | yes          | yes            | yes           | yes             |
| **Anthropic**         | yes   |        | yes        |           | -         | yes   | yes       | yes          | yes            | yes           | yes             |
| **Azure**             | beta  |        | beta       | beta      | beta      | beta  | -         | yes          |                | yes           | yes             |
| **Bedrock**           | -     |        | yes        |           | yes       | yes   | -         | yes          |                | yes           | yes             |
| **Cohere**            | -     |        | yes        |           | yes       | yes   | -         | yes          |                | yes           | -               |
| **Deepseek**          | yes   |        | yes        |           | -         | yes   | -         | yes          |                | yes           | yes             |
| **fal**               | beta  |        | beta       | beta      | beta      | beta  | -         | yes          |                | yes           | yes             |
| **DeepL**             |       |        |            | yes       |           |       |           |              |                |               |                 |
| **Google Gemini**     | yes   |        | yes        |           | yes       | yes   | yes       | yes          | yes            | yes           | yes             |
| **Google**            |       |        |            | yes       |           |       |           |              |                |               |                 |
| **Groq**              | yes   |        | yes        |           | -         | yes   | -         | yes          |                | yes           | yes             |
| **Kimi**              | yes   |        | yes        |           | -         | yes   | -         | yes          |                | yes           | yes             |
| **Meta**              | beta  |        | beta       |           | -         | beta  | yes       | yes          | yes            | yes           | yes             |
| **Mistral**           | yes   |        | yes        |           | yes       | yes   | -         | yes          | yes            | yes           | yes             |
| **Ollama**            | beta  |        | beta       |           | beta      | beta  | -         | yes          |                | yes           | yes             |
| **OpenAI**            | yes   |        | yes        |           | yes       | yes   | yes       | yes          | yes            | yes           | yes             |
| **Openrouter**        | yes   |        | yes        |           | -         | yes   | -         | yes          | yes            | yes           | yes             |
| **Perplexity**        | beta  |        | beta       |           | -         | beta  | beta      | beta         | beta           | beta          | beta            |
| **Requesty**          | yes   |        | yes        |           | yes       | yes   | -         | yes          |                | yes           | yes             |
| **TypeSafe**          |       | beta   |            |           |           |       |           |              |                |               |                 |
| **Vertexai**          | beta  |        | beta       |           | beta      | beta  | yes       | yes          | yes            | yes           | yes             |
| **xAI**               | beta  |        | beta       |           | -         | beta  | yes       | yes          | yes            | yes           | yes             |
| **Z.AI**              | yes   |        | -          |           | -         | yes   | -         | yes          | yes            | yes           | yes             |

Thinking-budget entries indicate request mapping in Prisma. The selected model
must accept the mapped token budget or effort level; see [withThinkingBudget](#withthinkingbudget).

### Video

|                       | cancel | describe | extend | imagine | repaint | resume | uncrop | upscale |
| :---                  | :---:  | :---:    | :---:  | :---:   | :---:   | :---:  | :---:  | :---:   |
| **Alibaba**           | beta   | yes      | beta   | beta    | beta    | beta   | beta   | -       |
| **Bedrock**           | -      | beta     | -      | beta    | -       | beta   | -      | -       |
| **BytePlus**          | beta   | beta     | beta   | beta    | beta    | beta   | -      | -       |
| **fal**               | beta   | beta     | beta   | beta    | beta    | beta   | beta   | beta    |
| **Google Gemini**     |        | yes      | -      | -       | -       |        | -      | -       |
| **Google Omni**       |        | -        | -      | beta    | beta    |        | -      | -       |
| **Hydracept**         | yes    | -        | -      | yes     | -       | yes    | -      | -       |
| **ImagineArt**        | -      | -        | -      | beta    | -       | beta   | -      | -       |
| **Kling**             | -      | -        | -      | beta    | beta    | beta   | -      | -       |
| **Luma**              | -      | -        | -      | beta    | beta    | beta   | beta   | -       |
| **Meta**              |        | beta     | -      | -       | -       |        | -      | -       |
| **MiniMax**           | -      | -        | -      | beta    | -       | beta   | -      | -       |
| **Openrouter**        | -      | yes      | -      | beta    | -       | beta   | -      | -       |
| **Runway**            | beta   | -        | -      | beta    | beta    | beta   | -      | beta    |
| **xAI**               | -      | -        | beta   | beta    | beta    | beta   | -      | -       |

## Installation

```
composer req aimeos/prisma
```

## API usage

Basic usage:

```php
use Aimeos\Prisma\Prisma;

$image = Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'])
    ->model( '<modelname>' ) // if model can be selected
    ->ensure( 'imagine' ) // make sure interface is implemented
    ->imagine( 'a grumpy cat' )
    ->binary();

$texts = Prisma::text()
    ->using( 'deepl', ['api_key' => 'xxx'])
    ->ensure( 'translate' )
    ->translate( ['Hello'], 'de' )
    ->texts();
```

### OpenAI-compatible gateways

The `openai` text provider uses `v1/responses` for `write()`, `stream()` and
`structure()`. A gateway must implement the Responses API to work with these
methods. Override the base `url` (without `/v1`) to point to such a gateway:

```php
$text = Prisma::text()
    ->using( 'openai', ['api_key' => 'xxx', 'url' => 'https://my-gateway.example.com'] )
    ->model( 'my-model' )
    ->write( 'Hello' )
    ->text();
```

For gateways that expose only Chat Completions, use a matching provider such as
`ollama`, or implement one with `OpenaiApi::completions()` as shown in the
[custom provider guide](CUSTOM-PROVIDERS.md#openai-compatible-apis).

Always set `model()` because the default model names won't exist there. If the
service path has a prefix before `/v1`, the `url` must end with a slash.

### Anthropic-compatible gateways

The `anthropic` text provider sends the key as `x-api-key`. Gateways serving the
Messages API with a bearer token, like the Anthropic endpoint of AWS Bedrock,
need `'auth' => 'bearer'` and their base `url` ending with a slash:

```php
$text = Prisma::text()
    ->using( 'anthropic', [
        'api_key' => 'xxx', // Bedrock API key
        'auth' => 'bearer',
        'url' => 'https://bedrock-runtime.eu-central-1.amazonaws.com/anthropic/',
    ] )
    ->model( 'eu.anthropic.claude-sonnet-5' )
    ->write( 'Summarize this document', $files, ['effort' => 'medium', 'prompt_first' => true] )
    ->text();
```

The `effort` option is sent as `output_config.effort`. Anthropic places the files
before the prompt; `prompt_first` sends the prompt first instead. An empty prompt
sends the files alone.

### ensure

Ensures that the provider has implemented the method.

```php
public function ensure( string $method ) : self
```

* @param **string** `$method` Method name
* @return **Provider**
* @throws \Aimeos\Prisma\Exceptions\NotImplementedException

**Example:**

```php
\Aimeos\Prisma\Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'])
    ->ensure( 'imagine' );
```

### has

Tests if the provider has implemented the method.

```php
public function has( string $method ) : bool
```

* @param **string** `$method` Method name
* @return **bool** TRUE if implemented, FALSE if absent

**Example:**

```php
\Aimeos\Prisma\Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'])
    ->has( 'imagine' );
```

### model

Use the model passed by its name.

Used if the provider supports more than one model and allows to select
between the different models. Otherwise, it's ignored.

```php
public function model( ?string $model ) : self
```

* @param **string&#124;null** `$model` Model name
* @return **self** Provider interface

**Example:**

```php
\Aimeos\Prisma\Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'])
    ->model( 'dall-e-3' );
```

### observe

Get notified after each provider operation, e.g. for logging, metrics or cost tracking.

```php
public function observe( callable $callback ) : self
```

* @param **callable** `$callback` Function receiving an `Observation` object: `fn( Observation $o ) : void`
* @return **self** Same Prisma instance for fluent chaining

Call `observe()` before `using()`; the observers apply to the provider objects created
by that Prisma instance only:

```php
use Aimeos\Prisma\Prisma;
use Aimeos\Prisma\Values\Observation;

$response = Prisma::text()
    ->observe( function( Observation $o ) {
        Log::info( 'prisma', $o->toArray() );
    } )
    ->using( 'openai', ['api_key' => 'xxx'] )
    ->write( 'Summarize the text' );
```

The `Observation` object offers these read-only properties:

* `operation`: Method name, e.g. `write`, `imagine` or `cancel`
* `type`: Media type (`audio`, `image`, `text` or `video`)
* `provider`: Provider name passed to `using()`
* `model`: Model name reported by the provider or set by `model()`, NULL if unknown
* `durationMs`: Duration of the call in milliseconds
* `error`: Exception thrown by the provider or NULL on success; it's rethrown afterwards
* `usage`: `Usage` object or NULL, e.g. for jobs still running
* `meta`: `Meta` object or NULL

`toArray()` and `json_encode()` return the same data as array, with the error message instead
of the exception. Streams are reported when they are complete, asynchronous jobs when they are
submitted. Exceptions thrown by observers are logged with `error_log()` and don't affect the
operation.

### withClientOptions

Add options for the Guzzle HTTP client.

```php
public function withClientOptions( array $options ) : self
```

* @param **array&#60;string, mixed&#62;** `$options` Associative list of name/value pairs
* @return **self** Provider interface

**Example:**

```php
\Aimeos\Prisma\Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'])
    ->withClientOptions( ['timeout' => 120] );
```

### withClientRetry

Configure automatic retry for failed HTTP requests.

```php
public function withClientRetry( int $maxAttempts = 3, \Closure|int $delayMs = 100, ?\Closure $when = null ) : self
```

* @param **int** `$maxAttempts` Total number of attempts including the initial request
* @param **\Closure|int** `$delayMs` Fixed delay in ms or closure: fn(int $attempt, ?ResponseInterface $response): int
* @param **\Closure|null** `$when` Retry condition: fn(ResponseInterface $response, int $attempt): bool
* @return **self** Provider interface

By default, retries HTTP responses with status codes 429, 500, 502, 503, 504 and 529.
Connection failures without an HTTP response are not retried. Configure retry
and client options before the provider's first request.

**Examples:**

```php
// Fixed delay of 200ms between retries
\Aimeos\Prisma\Prisma::text()
    ->using( '<provider>', ['api_key' => 'xxx'])
    ->withClientRetry( 3, 200 );

// Exponential backoff
\Aimeos\Prisma\Prisma::text()
    ->using( '<provider>', ['api_key' => 'xxx'])
    ->withClientRetry( 3, fn( $attempt, $response ) => 100 * pow( 2, $attempt ) );

// Custom retry condition
\Aimeos\Prisma\Prisma::text()
    ->using( '<provider>', ['api_key' => 'xxx'])
    ->withClientRetry( 3, 100, fn( $response, $attempt ) => $response->getStatusCode() === 429 );
```

### withInternalHosts

Allow requests to hosts resolving to internal IP addresses.

By default, all requests are restricted to hosts resolving to public IP addresses, so users
who can change the base URL (`url` setting) or other provider settings can't reach internal
services like the loopback interface, private networks or the metadata service of cloud
servers. The host of every request, redirect and retry is resolved and the connection is
pinned to the checked address, so DNS rebinding can't bypass the check. Requests through a
proxy are rejected because the proxy resolves the host itself. Handlers set by
`withClientHandler()` must be Guzzle's `CurlHandler`, `CurlMultiHandler` or `StreamHandler`
because other handlers get requests to the IP address, which fail for HTTPS.

Allow internal hosts for local or private endpoints like Ollama, LM Studio or vLLM, API
gateways in your own network or if requests must be sent through a proxy. Only do that if
the provider settings can't be changed by untrusted users.

Files returned by the provider are downloaded with the same setting and the handler set by
`withClientHandler()`, but without the client options like the API key. Changing the
provider afterwards doesn't affect files that were already returned.

```php
public function withInternalHosts( bool $allow = true ) : self
```

* @param **bool** `$allow` TRUE to allow internal hosts and proxies, FALSE to allow public hosts only
* @return **self** Provider interface

**Example:**

```php
\Aimeos\Prisma\Prisma::text()
    ->using( 'ollama', ['url' => 'http://localhost:11434'])
    ->withInternalHosts();
```

### withMaxResponseSize

Set the maximum number of bytes read for a single provider response.

Bounds the bytes read through Prisma's JSON and SSE response readers, including text,
reasoning and tool-call arguments. Defaults to 64 MiB and applies to each HTTP response,
so each tool-loop turn has its own limit. Direct binary response reads and file downloads
are separate; use `$file->maxSize( $bytes )` to configure a file's URL download limit (`-1` for no limit).

```php
public function withMaxResponseSize( int $bytes ) : self
```

* @param **int** `$bytes` Maximum bytes per response (minimum 1)
* @return **self** Provider interface

**Example:**

```php
\Aimeos\Prisma\Prisma::text()
    ->using( '<provider>', ['api_key' => 'xxx'])
    ->withMaxResponseSize( 16 * 1024 * 1024 ); // cap responses at 16 MB
```

### withSystemPrompt

Add a system prompt for the LLM.

It may be used by providers supporting system prompts. Otherwise, it's
ignored.

```php
public function withSystemPrompt( ?string $prompt ) : self
```

* @param **string&#124;null** `$prompt` System prompt
* @return **self** Provider interface

**Example:**

```php
\Aimeos\Prisma\Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'])
    ->withSystemPrompt( 'You are a professional illustrator' );
```

### withMessages

Add prior conversation turns sent before the current prompt, so the model has
context from earlier exchanges in a multi-turn chat.

Each entry is an array with a `role` of `user` or `assistant` and a string
`content`. User turns may add a `files` key with an array of `File` objects for
multimodal input, subject to the provider's file support: images where the selected
model supports them; PDFs additionally on Anthropic; images, audio and video on
Openrouter; images, audio, video and PDFs on Google Gemini/Vertexai. Set system
context via [withSystemPrompt](#withsystemprompt). The current prompt passed to
`stream()`/`write()`/`structure()` is appended as the final user turn.

```php
public function withMessages( array $messages ) : self
```

* @param **array** `$messages` Conversation turns (`['role' => 'user'|'assistant', 'content' => '…', 'files' => []]`)
* @return **self** Provider interface

**Example:**

```php
\Aimeos\Prisma\Prisma::text()
    ->using( '<provider>', ['api_key' => 'xxx'] )
    ->withMessages( [
        ['role' => 'user', 'content' => 'Recommend a laptop'],
        ['role' => 'assistant', 'content' => 'Sure - what is your budget?'],
    ] )
    ->write( 'Around $1500' );
```

### withMaxTokens

Set the maximum number of output tokens for the response.

```php
public function withMaxTokens( ?int $tokens ) : self
```

* @param **int&#124;null** `$tokens` Maximum output tokens
* @return **self** Provider interface

**Example:**

```php
\Aimeos\Prisma\Prisma::text()
    ->using( '<provider>', ['api_key' => 'xxx'] )
    ->withMaxTokens( 4096 )
    ->write( 'Tell me a story' );
```

### withReasoning

Enable reasoning or ask supported providers to minimize it. Providers map
`false` to their closest native control; for example, Google Gemini and Ollama disable
thinking, OpenRouter excludes reasoning, and OpenAI uses minimal effort. Explicit
provider options passed to `write()`, `stream()` or `structure()` take precedence.

```php
public function withReasoning( bool $enabled = true ) : self
```

**Example:**

```php
$response = \Aimeos\Prisma\Prisma::text()
    ->using( '<provider>', ['api_key' => 'xxx'] )
    ->withReasoning( false )
    ->write( 'Answer briefly' );
```

Providers without a native reasoning control ignore this setting.

### withThinkingBudget

Set the thinking/reasoning budget in tokens for models that support extended
thinking. The budget is mapped to each provider's native format automatically:
token counts for Anthropic, OpenAI, Google Gemini and Bedrock; effort levels for other
OpenAI-API providers (&#8804; 1024 → low, &#8804; 8192 → medium, > 8192 → high).
Kimi uses its native low/high/max levels for those same three ranges. Mistral
applies the budget on its Chat Completions path; its Agents path for provider
tools does not map this setting.

```php
public function withThinkingBudget( ?int $budget ) : self
```

* @param **int&#124;null** `$budget` Thinking budget in tokens
* @return **self** Provider interface

**Example:**

```php
$response = \Aimeos\Prisma\Prisma::text()
    ->using( '<provider>', ['api_key' => 'xxx'] )
    ->withThinkingBudget( 5000 )
    ->withMaxTokens( 8192 )
    ->write( 'Solve this step by step' );

// Access the model's reasoning (if returned by the provider)
$thinking = $response->meta()->thinking();
```

### Response objects

The methods return a *DecisionResponse*, *FileResponse*, *TextResponse* or *VectorResponse* object that
contains the returned data with optional meta/usage/description information.

**DecisionResponse** objects:

```php
$answer = $response->answer( 'team' ); // answer for the question ID or NULL
$answers = $response->answers(); // all answers by question ID

$answer->type(); // provider specific question type or NULL
$answer->value(); // selected outcome, probability or rating depending on the question type
$answer->probabilities(); // probability per possible outcome, empty if not reported
$answer->confidence(); // certainty between 0 and 1 or NULL if not reported
$raw = $answer['legend'] ?? []; // provider specific keys stay reachable by subscript

// loop over all answers
foreach( $response as $id => $answer ) {
    echo $id . ': ' . $answer->value();
}
```

**FileResponse** objects:

```php
$base64 = $response->base64(); // first file as base64 data, waits for async requests
$file = $response->binary(); // first file as binary data, waits for async requests
$stream = $response->stream(); // first file as a readable PHP stream; close it after use
$url = $response->url(); // first URL, only if URLs are returned, otherwise NULL
$mime = $response->mimeType(); // image mime type, waits for async requests
$text = $response->description(); // image description if returned by provider
$bool = $response->ready(); // FALSE for async APIs until file is available
$file = $response->first(); // first available file object
$array = $response->files(); // all available file objects

// loop over all available files
foreach( $response as $name => $file ) {
    $file->binary();
}
```

File content is loaded and converted lazily when the requested representation is accessed.

**File** objects, e.g. returned by `first()` or `files()`:

```php
$binary = $file->binary(); // file content as binary data
$base64 = $file->base64(); // file content as base64 data
$stream = $file->stream(); // file content as readable PHP stream
$url = $file->url(); // file URL or NULL
$uri = $file->uri(); // file URL or the content as data URI
$dataUri = $file->dataUri(); // content as "data:<mime>;base64,..." URI
$mime = $file->mimeType(); // mime type of the file or NULL
$name = $file->filename(); // file name or NULL, set by as( 'name.png' )
$size = $file->bytes(); // size without reading the content, NULL if unknown (e.g. URLs not fetched yet)

// process large files with little memory
foreach( $file->chunks( 1024 * 1024 ) as $chunk ) {
    fwrite( $fh, $chunk );
}
```

**TextResponse** objects:

```php
$text = $response->text(); // first text content (non-streaming)
$text = $response->first(); // first available text
$texts = $response->texts(); // all texts (non-streaming)

// loop over all available texts
foreach( $response as $text ) {
    echo $text;
}
```

**VectorResponse** objects:

```php
$vector = $response->first(); // first embedding vector if only one input has been passed
$vectors = $response->vectors(); // embedding vectors for the passed inputs in the same order

// loop over all available vectors
foreach( $response as $vector ) {
    print_r( $vector );
}
```

Included **meta data** (optional):

```php
$meta = $response->meta();

$meta->id();               // provider response ID or NULL
$meta->model();            // model that produced the response or NULL
$meta->thinking();         // extended thinking/reasoning output or NULL
$meta->reasoningDetails(); // encrypted reasoning blocks for multi-turn continuity or NULL
```

`meta()` returns a `Values\Meta` object with typed accessors for the fields shared across
providers. It also behaves like the array it replaced, so provider-specific keys stay reachable
by subscript, iteration and `json_encode()`:

```php
$created = $response->meta()['created'] ?? null; // raw provider key
$raw = $response->meta()->all();                 // complete provider map as array
```

Included **usage data** (optional):

```php
$usage = $response->usage();

$usage->promptTokens();     // input tokens or NULL
$usage->completionTokens(); // generated output tokens or NULL
$usage->totalTokens();      // total tokens (falls back to prompt + completion) or NULL
$usage->cacheReadTokens();  // cached input tokens or NULL
$usage->cacheWriteTokens(); // tokens written to the provider cache or NULL
$usage->thoughtTokens();    // reasoning/thinking tokens or NULL
$usage->used();             // used units as float or NULL (tokens for text, credits/cost for media)
```

`usage()` returns a `Values\Usage` object whose typed accessors normalize the differing token
keys each provider reports (e.g. `input_tokens`, `prompt_tokens`, `promptTokenCount`,
`inputTokens` all map to `promptTokens()`). Accessors return `NULL` when a provider does not
report that figure. Like `meta()`, it stays array-compatible for raw keys:

```php
$used = $response->usage()['used'];  // raw key, still works
$raw = $response->usage()->all();    // complete provider map as array
```

### Citations

TextResponse objects include citations when returned by providers that support them
(Anthropic, Google Gemini, OpenAI, Perplexity, xAI). Each citation is a `Values\Citation` object
with four fields:

```php
$response = Prisma::text()
    ->using( 'openai', ['api_key' => 'xxx'] )
    ->write( 'What is the capital of France?' );

$citations = $response->citations(); // array of Citation objects

foreach( $citations as $citation ) {
    $citation->title();  // string|null — source title
    $citation->url();    // string|null — source URL
    $citation->text();   // string|null — output text that references the source
    $citation->source(); // string|null — verbatim quote from the source document
}
```

The `text` field contains the snippet from the model's **output** that cites the source
(populated by OpenAI, xAI, Google Gemini). The `source` field contains a verbatim quote from the
**input/source document** (populated by Anthropic). For Perplexity, only `title` and `url` are available.

Anthropic requires opting in via options:

```php
$response = Prisma::text()
    ->using( 'anthropic', ['api_key' => 'xxx'] )
    ->write( 'Summarize this document', $files, ['citations' => true] );
```

### Finish reason

TextResponse objects include a finish reason indicating why the model stopped generating:

```php
$response = Prisma::text()
    ->using( 'openai', ['api_key' => 'xxx'] )
    ->withTools( [$tool] )
    ->withMaxSteps( 5 )
    ->write( 'What is the weather in Berlin?' );

$reason = $response->reason(); // 'stop', 'tool', 'length', 'content', 'error', or 'unknown'
```

| Reason | Meaning |
| :--- | :--- |
| `stop` | The model finished normally (reached a natural end or stop sequence) |
| `tool` | The model stopped to request tool calls; returned when `withMaxSteps()` is exhausted mid-loop |
| `length` | Output was truncated because it hit the max token limit |
| `content` | Output was blocked or truncated by a safety/content filter |
| `error` | The provider returned an error during generation |
| `unknown` | The provider returned an unrecognized finish reason |

### Tool steps

After a tool-using request completes, inspect the full history of tool calls and their results via `steps()`:

```php
$response = Prisma::text()
    ->using( 'openai', ['api_key' => 'xxx'] )
    ->withTools( [$tool] )
    ->withMaxSteps( 5 )
    ->write( 'What is the weather in Berlin?' );

foreach( $response->steps() as $step ) {
    $step->id();        // tool call ID from the provider
    $step->name();      // tool name (e.g. 'weather')
    $step->arguments(); // arguments the model passed (e.g. ['city' => 'Berlin'])
    $step->result();    // result string returned to the model
}
```

### Rate limit

TextResponse and FileResponse objects can include rate limit information from the provider:

```php
$rateLimit = $response->rateLimit(); // RateLimit object or null

$rateLimit?->limit();      // int|null — request limit
$rateLimit?->remaining();  // int|null — remaining requests
$rateLimit?->reset();      // string|null — reset timestamp
$rateLimit?->retryAfter(); // int|null — retry after seconds
```

Returns `null` if the provider does not return rate limit headers.

A failed request throws an exception typed by its HTTP status, e.g. `RateLimitException`
for 429 or `OverloadedException` for 502, 503, 504 and 529, and `getCode()` returns the
status itself, so a caller running its own retries can tell a 500 from other failures.

## Schemas

Schemas define the parameters that tools accept. They are used by `Tools::make()` to tell the LLM what arguments a tool expects.

### Building schemas

Use the fluent `Schema` builder to define tool parameters:

```php
use Aimeos\Prisma\Schema\Schema;

$schema = Schema::for( 'search', [
    'query' => Schema::string()->description( 'Search query' )->required(),
    'limit' => Schema::integer()->description( 'Max results' )->min( 1 )->max( 100 ),
] );
```

`Schema::for()` creates a named schema with an object type. The first argument is the schema name, the second is an associative array of property names to types.

**Nested objects:**

```php
$schema = Schema::for( 'create_event', [
    'title' => Schema::string()->required(),
    'location' => Schema::object( [
        'city' => Schema::string()->required(),
        'country' => Schema::string(),
    ] )->required(),
] );
```

**Arrays:**

```php
$schema = Schema::for( 'tag', [
    'tags' => Schema::array()->items( Schema::string() )->min( 1 )->max( 10 )->required(),
    'scores' => Schema::array()->items( Schema::number() ),
] );
```

**Enums:**

```php
$schema = Schema::for( 'sort', [
    'order' => Schema::string()->enum( ['asc', 'desc'] )->required(),
] );

// Or from a BackedEnum:
$schema = Schema::for( 'sort', [
    'order' => Schema::string()->enum( SortOrder::class )->required(),
] );
```

**Strict mode and no additional properties** (for providers that support it, e.g. OpenAI):

```php
$schema = Schema::for( 'search', [
    'query' => Schema::string()->required(),
] )->strict()->withoutAdditionalProperties();
```

**Union types** allow a value to match any of several types (JSON Schema `anyOf`):

```php
$schema = Schema::for( 'result', [
    'value' => Schema::anyOf( [
        Schema::string(),
        Schema::object( [
            'code' => Schema::integer()->required(),
            'message' => Schema::string()->required(),
        ] ),
    ] )->description( 'Either a plain string or an error object' )->required(),
] );
```

Prisma adapts each `anyOf` branch for the target provider: object branches are
closed for OpenAI, Anthropic and Cohere. Google Gemini receives the JSON Schema
without OpenAPI filtering. The schema builder supports `anyOf`; it does not
provide a `oneOf` type.

**Reusable definitions** let you declare a sub-schema once and reference it from
multiple places (JSON Schema `$defs` and `$ref`). Register a definition with
`def()` and point to it with `Schema::ref()`:

```php
$schema = Schema::for( 'order', [
    'billing'  => Schema::ref( 'Address' )->required(),
    'shipping' => Schema::ref( 'Address' )->required(),
] )->def( 'Address', Schema::object( [
    'street' => Schema::string()->required(),
    'city'   => Schema::string()->required(),
] ) );
```

`Schema::ref( 'Address' )` resolves to the pointer `#/$defs/Address`; a value
already starting with `#` is used verbatim. Definitions are adapted to the target
provider just like inline schemas (objects are closed for OpenAI/Anthropic/Cohere;
Google Gemini receives the JSON Schema directly). For providers without native
schema support, such as Bedrock, they are passed through in the prompt as-is.

### From arrays

If you already have a JSON Schema array, use `Schema::fromArray()`:

```php
$schema = Schema::fromArray( 'search', [
    'type' => 'object',
    'properties' => [
        'query' => ['type' => 'string', 'description' => 'Search query'],
        'limit' => ['type' => 'integer'],
    ],
    'required' => ['query'],
] );
```

### Type reference

Scalar, array and object types support `description()`, `required()`, `nullable()`,
`title()` and `enum()`. Union and reference types preserve `description()`,
`title()` and the containing object's `required()` flag. To allow null in a union,
include a nullable branch; apply enums to individual branches or the referenced definition.

| Factory method | Type | Additional methods |
| :--- | :--- | :--- |
| `Schema::string()` | String | `min()`, `max()`, `pattern()`, `format()`, `default()` |
| `Schema::integer()` | Integer | `min()`, `max()`, `multipleOf()`, `default()` |
| `Schema::number()` | Number (float) | `min()`, `max()`, `multipleOf()`, `default()` |
| `Schema::boolean()` | Boolean | `default()` |
| `Schema::array()` | Array | `items()`, `min()`, `max()`, `unique()`, `default()` |
| `Schema::object()` | Object | `withoutAdditionalProperties()`, `default()`, `def()` |
| `Schema::anyOf()` | Union (`anyOf`) | `add()`, `default()` |
| `Schema::ref()` | Reference (`$ref`) | — |

## Tools

Tools enable LLMs to call functions during text generation. Prisma supports both custom tools (executed locally) and provider tools (executed server-side by the LLM provider).

### Creating tools

Create tools using the `Tools` facade:

**From scratch:**

```php
use Aimeos\Prisma\Schema\Schema;
use Aimeos\Prisma\Tools;

$tool = Tools::make( 'search', 'Search the web', Schema::for( 'search', [
    'query' => Schema::string()->description( 'Search query' )->required(),
] ), fn( $args ) => file_get_contents( 'https://api.example.com/search?q=' . $args['query'] ) );
```

**From a Laravel AI / MCP tool:**

```php
$tool = Tools::laravel( new MyLaravelTool() );
// or pass the fully qualified class name (resolved via the Laravel container):
$tool = Tools::laravel( MyLaravelTool::class );
```

The tool must extend `\Laravel\Mcp\Server\Tool` (MCP) or implement `\Laravel\Ai\Contracts\Tool` (AI). When a class name is given, the instance is resolved through the Laravel container (`app()`), so constructor dependencies are injected. MCP tools are executed via `handle()`; AI tools via `__invoke()` or `handle()`.

**From a Symfony #[AsTool] class:**

```php
$tool = Tools::symfony( MySymfonyTool::class );
// or with a specific tool name when the class has multiple #[AsTool] attributes:
$tool = Tools::symfony( MySymfonyTool::class, 'tool-name' );
```

**Using tools with a provider:**

```php
use Aimeos\Prisma\Prisma;
use Aimeos\Prisma\Schema\Schema;
use Aimeos\Prisma\Tools;

$tool = Tools::make( 'weather', 'Get current weather', Schema::for( 'weather', [
    'city' => Schema::string()->description( 'City name' )->required(),
] ), fn( $args ) => json_encode( ['temp' => '22°C', 'city' => $args['city']] ) );

$response = Prisma::text()
    ->using( 'openai', ['api_key' => 'xxx'] )
    ->withTools( [$tool] )
    ->withMaxSteps( 5 )
    ->write( 'What is the weather in Berlin?' );
```

`withMaxSteps()` controls the maximum number of tool-loop steps performed (default is 25). Raise it for workflows that need more tool calls, or lower it to cap cost.

> **Note:** Tool handlers can return any value. Strings are passed through as-is; all other return types (arrays, objects, numbers) are automatically JSON-encoded.

**Tool choice:**

`withToolChoice()` controls whether the model must use tools:

| Constant | Description |
|----------|-------------|
| `Provider::AUTO` | Model decides (default) |
| `Provider::REQUIRED` | Must use a tool |
| `Provider::NONE` | No tools |

```php
use Aimeos\Prisma\Providers\Base as Provider;

$provider->withToolChoice( Provider::REQUIRED );
```

The choice applies to the first tool-loop step. Supported choices vary: Deepseek,
fal, Meta, Openrouter, Requesty and Z.AI only send `AUTO`; Groq and xAI omit `NONE`.

**Limiting tool calls:**

```php
$tool = Tools::make( ... )->max( 3 ); // This specific tool can only be called 3 times per request
```

### Provider tools

Provider tools are built-in tools executed server-side by the LLM provider (e.g., web search, code execution). They don't require local function handlers. Create them using `Tools::provider()`:

```php
use Aimeos\Prisma\Prisma;
use Aimeos\Prisma\Tools;

$response = Prisma::text()
    ->using( 'anthropic', ['api_key' => 'xxx'] )
    ->withTools( [
        Tools::provider( 'web_search' ),
        Tools::provider( 'code_execution' ),
    ] )
    ->write( 'Search for the latest PHP version and write code to check it' );
```

**Available provider tools:**

| Tool name | Providers |
| :--- | :--- |
| `web_search` | Anthropic, OpenAI, Google Gemini, Vertexai, Meta, Mistral, xAI, OpenRouter, Perplexity, Alibaba, Z.AI |
| `web_search_premium` | Mistral |
| `code_execution` | Anthropic, OpenAI, Google Gemini, Vertexai, Mistral, xAI |
| `web_fetch` | Anthropic, Google Gemini, Vertexai |
| `file_search` | OpenAI |
| `image_generation` | Mistral |
| `document_library` | Mistral |

Provider tool names not supported by the chosen provider are silently ignored. Providers without any provider tool support (e.g. Bedrock, Cohere, Deepseek) ignore all provider tools.

OpenAI omits `web_search` for `structure()` in both native and JSON modes.

Perplexity uses the `fast` effort level by default, which already searches the web. Pass `Tools::provider( 'web_search' )->with( [...] )` only to configure the search (`filters`, `max_results`, `search_type`, `user_location`) or pick another level with the `effort` option.

Custom and provider tools can be mixed in a single `withTools()` call:

```php
$response = Prisma::text()
    ->using( 'anthropic', ['api_key' => 'xxx'] )
    ->withTools( [
        $customTool,
        Tools::provider( 'web_search' ),
        Tools::provider( 'code_execution' ),
    ] )
    ->withMaxSteps( 5 )
    ->write( 'Search and analyze' );
```

Pass provider-specific options using `with()`:

```php
Tools::provider( 'web_search' )->with( [
    'allowed_domains' => ['example.com', 'docs.example.com'],
    'blocked_domains' => ['spam.com'],
] );
```

Unknown or unsupported options are silently ignored by each provider.

**Normalized options** (translated automatically per provider):

| Option | Description | Supported by |
| :--- | :--- | :--- |
| `allowed_domains` | Only include results from these domains | Anthropic, OpenAI, OpenRouter |
| `blocked_domains` | Exclude results from these domains | Anthropic, xAI, OpenRouter |
| `search_context_size` | Search depth: `"low"`, `"medium"`, `"high"` | Meta, OpenAI, xAI |
| `user_location` | User location object for localized results | Meta, OpenAI, Anthropic |

**Provider-specific options:**

| Option | Provider | Tool | Description |
| :--- | :--- | :--- | :--- |
| `->max( N )` | Anthropic | web_search, web_fetch, code_execution | Maps the tool call limit to `max_uses`; `with()` does not pass this option through |
| `search_engine` | OpenRouter | web_search | `"auto"`, `"native"`, `"exa"` |
| `container` | OpenAI | code_execution | Container config (`['type' => 'auto']`) |
| `vector_store_ids` | OpenAI | file_search | Vector store IDs to search |
| `max_num_results` | OpenAI | file_search | Max results returned |
| `library_ids` | Mistral | document_library | Document library IDs |

### Tool state

The configured call limit is available via `limit()`:

```php
$tool = Tools::make( ... )->max( 3 );

$tool->limit(); // 3 — configured maximum calls
```

The remaining budget is tracked per request, not on the tool itself: every
`write()` / `stream()` / `structure()` call starts fresh, so a tool capped at 3 can be called
up to 3 times in each request. Every executed call counts against the budget,
including calls whose handler throws. Once the budget is exhausted within a
request, further calls to that tool return an error to the model.

### Tool approval

Tools with the `needs_approval` option are only executed if a callback registered by
`withToolApproval()` allows it, e.g. to let a user confirm actions with side effects:

```php
$tool = Tools::make( 'delete', 'Delete a file', $schema, fn( $args ) => unlink( $args['path'] ) )
    ->with( ['needs_approval' => true] );

$response = Prisma::text()
    ->using( 'openai', ['api_key' => 'xxx'] )
    ->withTools( [$tool] )
    ->withToolApproval( fn( string $name, array $arguments ) : bool => $user->confirms( $name, $arguments ) )
    ->write( 'Remove the old log files' );
```

The callback receives the tool name and the arguments of the model and must return `true`
to execute the tool. Denied calls and approval-required tools without a callback return
`Error: call to tool "..." was denied` to the model instead, so it can choose another
action. Pass `null` to remove the callback.

### Error handling

By default, when a tool handler throws an exception, the error message is returned to the model as `"Error: {message}"` instead of propagating the exception. You can override this with a custom error handler using `failed()`:

```php
$tool = Tools::make( 'search', 'Search the web', $schema, fn( $args ) => doSearch( $args ) )
    ->failed( function( \Throwable $e, array $arguments ) : string {
        Log::error( 'Tool failed', ['error' => $e->getMessage(), 'args' => $arguments] );
        return 'Search is currently unavailable, please try a different approach.';
    } );
```

The handler receives the thrown exception and the original arguments, and must return a string that is sent back to the model.

### Concurrent tools

Tools can be marked as concurrent so they are eligible to run in parallel when the configured concurrency strategy supports it:

```php
$schema = Schema::for( 'tool' );

$search = Tools::make( 'search', 'Search the web', $schema, fn( $args ) => '...' )->concurrent();
$weather = Tools::make( 'weather', 'Get weather', $schema, fn( $args ) => '...' )->concurrent();
$save = Tools::make( 'save', 'Save to database', $schema, fn( $args ) => '...' ); // sequential (default)
```

When the LLM calls multiple tools in a single step, all runnable calls are handed
to the configured concurrency strategy in the model's call order. A custom
strategy is responsible for checking `$step->tool()->isConcurrent()` and keeping
other tools sequential. You can also disable concurrency again:

```php
$tool->concurrent( false );
```

**Concurrency strategy:**

Prisma uses the `Sequential` strategy by default, which runs every step one after another. To run concurrent tools in parallel, provide your own strategy (see below). You can also set the strategy explicitly:

```php
use Aimeos\Prisma\Tools\Concurrency\Sequential;

$response = Prisma::text()
    ->using( 'openai', ['api_key' => 'xxx'] )
    ->withConcurrency( new Sequential() )
    ->withTools( [$search, $weather] )
    ->write( 'Search and get weather for Berlin' );
```

**Custom concurrency strategy:**

Implement the `Concurrency` interface to use your own execution strategy (e.g., async I/O, thread pools, or framework-specific solutions):

```php
use Aimeos\Prisma\Tools\Concurrency\Concurrency;
use Aimeos\Prisma\Tools\Step;

class CustomConcurrency implements Concurrency
{
    public function run( array $steps ) : array
    {
        foreach( $steps as $step )
        {
            if( $tool = $step->tool() )
            {
                $step->complete( $tool( $step->arguments() ) );
            }
        }

        return $steps;
    }
}
```

This example executes sequentially. Each `$steps` entry is a `Step` object with
`tool()`, `arguments()`, `id()`, `name()`, and `result()`. Complete the supplied
objects with `$step->complete()`; the tool loop reads those same instances.

> **Note:** Read-only tools that don't modify state should be marked as concurrent.

### Decorating tools

Use the `Decorator` abstract class to wrap tools with additional behavior:

```php
use Aimeos\Prisma\Tools\Adapter\Decorator;
use Aimeos\Prisma\Tools\Adapter\Adapter;

class LoggingTool extends Decorator
{
    private $logger;

    public function __construct( Adapter $adapter, $logger )
    {
        parent::__construct( $adapter );
        $this->logger = $logger;
    }

    public function __invoke( array $arguments ) : string
    {
        $this->logger->info( 'Tool called: ' . $this->name(), $arguments );
        return parent::__invoke( $arguments );
    }
}

$tool = new LoggingTool( Tools::make( 'search', 'Search', $schema, fn( $args ) => '...' ), $logger );
```

Decorators delegate all `Adapter` interface methods to the wrapped tool. Override any [adapter method](https://github.com/aimeos/prisma/blob/master/src/Tools/Adapter/Adapter.php) to add custom behavior.

## Audio API

### cancel

Cancel an asynchronous audio job, e.g. if its result isn't needed anymore.

```php
public function cancel( string $jobId ) : void
```

* @param **string** `$jobId` Job ID returned by `jobId()` of a pending response

**Supported providers:**

* [fal](https://docs.fal.ai/model-apis/model-endpoints/queue#cancelling-a-request): Queued and running requests; the job ID is the response URL
* [Hydracept](https://docs.hydracept.com): Pending and running jobs; the job ID is the Hydracept job ID

**Example:**

```php
use Aimeos\Prisma\Prisma;

Prisma::audio()
    ->using( 'fal', config( 'services.fal' ) )
    ->ensure( 'cancel' )
    ->cancel( $jobId );
```

See the video [cancel()](#cancel-2) method for details about the exceptions.

### compose

Generate music from a prompt.

```php
public function compose( string $prompt, array $options = [] ) : FileResponse;
```

* @param **string** `$prompt` Prompt describing the music
* @param **array&#60;string, mixed&#62;** `$options` Common and provider-specific options
* @return **FileResponse** Audio file response

The common option is `duration` (seconds). A provider maps the options it supports and
ignores the rest. Provider-native options can be supplied in the same array.

**Supported options:**

* [fal](https://fal.ai/models/fal-ai/elevenlabs/music/api) (any fal endpoint via `model()`)
* [Hydracept](https://docs.hydracept.com)

**Example:**

```php
use Aimeos\Prisma\Prisma;

$audio = Prisma::audio()
    ->using( 'hydracept', ['api_key' => 'xxx'] )
    ->ensure( 'compose' )
    ->compose( 'Calm piano with soft strings', ['duration' => 30] );
```

### demix

Separate an audio file into its individual tracks.

```php
public function demix( Audio $audio, int $stems, array $options = [] ) : FileResponse
```

* @param **Audio** `$audio` Input audio object
* @param **int** `$stems` Number of stems to separate into (e.g. 2 for vocals and accompaniment)
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **FileResponse** Audio file response

**Supported options:**

* AudioPod
* [fal](https://fal.ai/models/fal-ai/demucs/api) (any fal endpoint via `model()`)

fal uses Demucs with four stems (vocals, drums, bass, other) for up to four `$stems`,
six stems (plus guitar and piano) above, and returns the vocals only for one stem. The
files of the response are keyed by the stem name, e.g. `$response->files()['vocals']`.
Like all fal audio methods, `model()` selects another fal endpoint, all options are
passed to it unchanged and pending requests can be stopped with `cancel()`.

### denoise

Remove noise from an audio file.

```php
public function denoise( Audio $audio, array $options = [] ) : FileResponse
```

* @param **Audio** `$audio` Input audio object
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **FileResponse** Audio file response

**Supported options:**

* [AudioPod](https://docs.audiopod.ai/api-reference/noise-reduction)
* [fal](https://fal.ai/models/fal-ai/deepfilternet3/api) (any fal endpoint via `model()`)

### describe

Describe the content of an audio file.

```php
public function describe( Audio $audio, ?string $lang = null, array $options = [] ) : TextResponse
```

* @param **Audio** `$audio` Input audio object
* @param **string&#124;null** `$lang` ISO language code the description should be generated in
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **TextResponse** Response text

**Supported options:**

* [fal](https://fal.ai/models/openrouter/router/audio/api) (any OpenRouter audio model via the `model` option)
* Google Gemini
* Groq
* Meta
* Mistral
* OpenAI
* Openrouter

Google Gemini uploads audio files larger than 14 MiB to its Files API first (deleted by Gemini
after 48 hours) and returns the description when Gemini has processed the audio. The provider
object uploads each file object only once, so keep it to describe the same audio several times.
Waiting for the processing stops after the `poll_timeout` of the provider configuration (900 seconds
by default, `0` disables the deadline).

### resume

Continue polling an asynchronous audio job, e.g. in a later queue job.

```php
public function resume( string $jobId ) : FileResponse|TextResponse
```

* @param **string** `$jobId` Job ID returned by `jobId()` of a previous response
* @return **FileResponse|TextResponse** Audio response, a text response for transcriptions

**Supported providers:**

* AudioPod: Only for `demix()`, `denoise()`, `revoice()`, `speak()` and `transcribe()`; the job ID is the status path
* fal: Not for `describe()` and `transcribe()`, which return text; the job ID is the response URL of the `queue.fal.run` HTTPS host or the configured API host
* Hydracept: Only for `compose()`, `speak()` and `synthesize()`; the job ID is the Hydracept job ID

**Example:**

```php
use Aimeos\Prisma\Prisma;

$audio = Prisma::audio()
    ->using( 'audiopod', config( 'services.audiopod' ) )
    ->ensure( 'resume' )
    ->denoise( $audio );

$jobId = $audio->jobId(); // store it or pass it to a queue job

// later, e.g. in the queue job
$audio = Prisma::audio()
    ->using( 'audiopod', config( 'services.audiopod' ) )
    ->resume( $jobId );

if( $audio->ready() ) {
    $stream = $audio->stream();
}
```

AudioPod transcriptions resume as a `TextResponse`, so use `text()` and `structured()`
instead of `stream()` for job IDs of `transcribe()`.

See the video [resume()](#resume-2) method for a complete queue job example.

### revoice

Exchange the voice in an audio file.

```php
public function revoice( Audio $audio, string $voice, array $options = [] ) : FileResponse;
```

* @param **Audio** `$audio` Input audio object
* @param **string** `$voice` Voice name or identifier
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **FileResponse** Audio file response

**Supported options:**

* AudioPod
* [ElevenLabs](https://elevenlabs.io/docs/api-reference/speech-to-speech/convert)
* [fal](https://fal.ai/models/fal-ai/elevenlabs/voice-changer/api) (any fal endpoint via `model()`)
* [Murf](https://murf.ai/api/docs/api-reference/voice-changer/convert)

### speak

Converts text to speech.

```php
public function speak( string $text, ?string $voice = null, array $options = [] ) : FileResponse;
```

* @param **string** `$text` Text to be converted to speech
* @param **string&#124;null** `$voice` Voice identifier for speech synthesis
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **FileResponse** Audio file response

**Supported options:**

* [Alibaba](https://www.alibabacloud.com/help/en/model-studio/qwen-tts-api)
* [AudioPod](https://docs.audiopod.ai/api-reference/text-to-speech#generate-speech)
* [Azure](https://learn.microsoft.com/en-us/azure/ai-services/speech-service/rest-text-to-speech#convert-text-to-speech)
* [Deepgram](https://developers.deepgram.com/reference/text-to-speech/speak-request)
* [ElevenLabs](https://elevenlabs.io/docs/api-reference/text-to-speech/convert)
* [fal](https://fal.ai/models/elevenlabs/tts/eleven-v4/api) (any fal endpoint via `model()`)
* Groq
* [Hydracept](https://docs.hydracept.com)
* [Murf](https://murf.ai/api/docs/api-reference/text-to-speech/stream)
* [OpenAI](https://developers.openai.com/api/docs/guides/audio-chat-completions)
* Openrouter

*Note: OpenAI speaks the text with `gpt-audio-1.5` via Chat Completions, as its speech models shut down on 2027-01-06. Supported options are `instructions` for the speaking style and `response_format` with `mp3` (default), `wav`, `flac`, `opus` or `pcm`. Describe the speed in `instructions` instead of using the `speed` option.*

### synthesize

Generate sound effects from a prompt.

```php
public function synthesize( string $prompt, array $options = [] ) : FileResponse;
```

* @param **string** `$prompt` Prompt describing the sound effect
* @param **array&#60;string, mixed&#62;** `$options` Common and provider-specific options
* @return **FileResponse** Audio file response

The common option is `duration` (seconds). A provider maps the options it supports and
ignores the rest. Provider-native options can be supplied in the same array.

**Supported options:**

* [fal](https://fal.ai/models/elevenlabs/sound-effects/v3/api) (any fal endpoint via `model()`)
* [Hydracept](https://docs.hydracept.com)

**Example:**

```php
use Aimeos\Prisma\Prisma;

$audio = Prisma::audio()
    ->using( 'hydracept', ['api_key' => 'xxx'] )
    ->ensure( 'synthesize' )
    ->synthesize( 'Thunder rumbling in the distance', ['duration' => 5] );
```

*Note: Hydracept returns Ogg audio by default; pass `outputFormatPreference`, e.g. `mp3_44100_128`, to get MP3 instead.*

### transcribe

Converts speech to text.

```php
public function transcribe( Audio $audio, ?string $lang = null, array $options = [] ) : TextResponse
```

* @param **Audio** `$audio` Input audio object
* @param **string&#124;null** `$lang` ISO language code of the audio content
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **TextResponse** Transcription text response

**Supported options:**

* [AudioPod](https://docs.audiopod.ai/api-reference/speech-to-text)
* [Azure](https://learn.microsoft.com/en-us/azure/ai-services/speech-service/fast-transcription-create)
* Deepgram
* [ElevenLabs](https://elevenlabs.io/docs/api-reference/speech-to-text/convert)
* [fal](https://fal.ai/models/fal-ai/elevenlabs/speech-to-text/scribe-v2/api) (any fal endpoint via `model()`)
* Groq
* [Meta Muse Voice Transcribe](https://dev.meta.ai/docs/api-reference/voice/transcribe)
* [Mistral](https://docs.mistral.ai/api/endpoint/audio/transcriptions)
* [OpenAI](https://platform.openai.com/docs/api-reference/audio/createTranscription)
* Openrouter
* [Z.AI](https://docs.z.ai/api-reference/audio/audio-transcriptions)

*Note: Meta audio transcriptions only support mono 16-bit PCM WAV files at 16 or 24 kHz up to 10 minutes; `$lang` is mapped to the language name used by `languageBias`.*

*Note: OpenAI transcriptions use `gpt-transcribe`, which returns no timestamped segments in `structured()`. Use Groq or Openrouter (Whisper segments), Deepgram (sentences) or ElevenLabs (words) if you need timestamps.*

*Note: Z.AI audio transcriptions currently support only mono (single-channel) input files.*

Azure uses the regional endpoint `https://{region}.api.cognitive.microsoft.com` of the
`region` passed in the configuration (default: `eastus`). Use the endpoint of your Speech resource as
`url` instead if required:

```php
Prisma::audio()->using( 'azure', [
    'api_key' => 'xxx',
    'url' => 'https://myres.cognitiveservices.azure.com',
] );
```

## Image API

Most methods require an image object as input which contains a reference to the image that
should be processed. This object can be created by:

```php
use \Aimeos\Prisma\Files\Image;

$image = Image::fromUrl( 'https://example.com/image.php', 'image/png' );
$image = Image::fromLocalPath( 'path/to/image.png', 'image/png' );
$image = Image::fromBinary( 'PNG...', 'image/png' );
$image = Image::fromBase64( 'UE5H...', 'image/png' );
$image = Image::fromStream( $stream, 'image/png' );

// Laravel only:
$image = Image::fromStoragePath( 'path/to/image.png', 'public', 'image/png' );
```

`fromStream()` retains a forward-only resource until conversion is needed. See
the [custom provider guide](CUSTOM-PROVIDERS.md#file-types) for ownership details.

The `mimeType` parameter is optional. If omitted, Prisma detects it when requested;
URL-backed files fetch the first 64 KiB by a range request. Downloads are pinned to the public
addresses of the host and rejected if they would be sent through a proxy. For files on
internal hosts, call `withInternalHosts()` like for providers:

```php
$image = Image::fromUrl( 'http://10.0.0.5/image.png' )->withInternalHosts();
```

The optional third argument of `fromUrl()`, `bool $strict = true`, does the same if `false`.

**Note:** It's best to use **fromUrl()** if possible because all other formats (binary and
base64) can be derived from the URL content but URLs can't be created from binary/base64
data.

### background

Replace image background with a background described by the prompt.

```php
public function background( Image $image, string $prompt, array $options = [] ) : FileResponse
```

* @param **Image** `$image` Input image object
* @param **string** `$prompt` Prompt describing the new background
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **FileResponse** Response file

**Supported options:**

* [Adobe Firefly](https://developer.adobe.com/firefly-services/docs/firefly-api/api/#operation/generateObjectCompositeV3Async)
* Clipdrop
* [fal](https://fal.ai/models/fal-ai/bria/background/replace/api) (any fal endpoint via `model()`)
* [Ideogram](https://developer.ideogram.ai/v2/api-reference/images/replace-background/ideogram-3)
* [Photoroom](https://docs.photoroom.com/image-editing-api-plus-plan/ai-backgrounds)
* [Recraft](https://www.recraft.ai/docs/api-reference/endpoints#replace-background) ([masked background](https://www.recraft.ai/docs/api-reference/endpoints#generate-background))

**Example:**

```php
use Aimeos\Prisma\Prisma;
use \Aimeos\Prisma\Files\Image;

$image = Image::fromUrl( 'https://example.com/image.png' );

$fileResponse = Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'])
    ->background( $image, 'Golden sunset on a caribbean beach' );

$image = $fileResponse->binary();
```

### cancel

Cancel an asynchronous image job, e.g. if its result isn't needed anymore.

```php
public function cancel( string $jobId ) : void
```

* @param **string** `$jobId` Job ID returned by `jobId()` of a pending response

**Supported providers:**

* [Adobe Firefly](https://developer.adobe.com/firefly-services/docs/firefly-api/api/): Pending and running jobs; the job ID is the status URL
* [fal](https://docs.fal.ai/model-apis/model-endpoints/queue#cancelling-a-request): Queued and running requests; the job ID is the response URL
* [Hydracept](https://docs.hydracept.com): Pending and running jobs; the job ID is the Hydracept job ID
* [Replicate](https://replicate.com/docs/reference/http#predictions.cancel): Starting and processing predictions; the job ID is the prediction URL

**Example:**

```php
use Aimeos\Prisma\Prisma;

Prisma::image()
    ->using( 'replicate', config( 'services.replicate' ) )
    ->ensure( 'cancel' )
    ->cancel( $jobId );
```

Adobe throws a `BadRequestException` for finished jobs and a `NotFoundException` for
jobs that were already canceled. See the video [cancel()](#cancel-2) method for
details about the exceptions.

### describe

Describe the content of an image.

```php
public function describe( Image $image, ?string $lang = null, array $options = [] ) : TextResponse
```

* @param **Image** `$image` Input image object
* @param **string&#124;null** `$lang` ISO language code the description should be generated in
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **TextResponse** Response text

**Supported options:**

* [fal](https://fal.ai/models/openrouter/router/vision/api) (any OpenRouter vision model via the `model` option)
* Google Gemini
* Groq
* [Ideogram V4](https://developer.ideogram.ai/v2/api-reference/images/describe/ideogram-4)
* OpenAI
* Openrouter

**Example:**

```php
use Aimeos\Prisma\Prisma;
use \Aimeos\Prisma\Files\Image;

$image = Image::fromUrl( 'https://example.com/image.png' );

$textResponse = Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'])
    ->describe( $image, 'de' );

$text = $textResponse->text();
```

### detext

Remove all text from the image.

```php
public function detext( Image $image, array $options = [] ) : FileResponse
```

* @param **Image** `$image` Input image object
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **FileResponse** Response file

**Supported options:**

* Clipdrop
* [fal](https://fal.ai/models/fal-ai/image-editing/text-removal/api) (any fal endpoint via `model()`)
* [Ideogram](https://developer.ideogram.ai/v2/api-reference/layerize/ideogram-3)
* [Photoroom](https://docs.photoroom.com/image-editing-api-plus-plan/ai-text-removal)

**Example:**

```php
use Aimeos\Prisma\Prisma;
use \Aimeos\Prisma\Files\Image;

$image = Image::fromUrl( 'https://example.com/image.png' );

$fileResponse = Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'])
    ->detext( $image );

$image = $fileResponse->binary();
```

### erase

Erase parts of the image.

```php
public function erase( Image $image, Image $mask, array $options = [] ) : FileResponse
```

* @param **Image** `$image` Input image object
* @param **Image** `$mask` Mask image object
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **FileResponse** Response file

The mask must be an image with black parts (#000000) to keep and white parts (#FFFFFF)
to remove.

**Supported options:**

* [Clipdrop](https://clipdrop.co/apis/docs/cleanup)
* [fal](https://fal.ai/models/fal-ai/bria/eraser/api) (any fal endpoint via `model()`)
* [Ideogram](https://developer.ideogram.ai/v2/api-reference/remove-object/ideogram-1)
* [Recraft](https://www.recraft.ai/docs/api-reference/endpoints#erase-region)

**Example:**

```php
use Aimeos\Prisma\Prisma;
use \Aimeos\Prisma\Files\Image;

$image = Image::fromUrl( 'https://example.com/image.png' );
$mask = Image::fromBinary( 'PNG...' );

$fileResponse = Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'])
    ->erase( $image, $mask );

$image = $fileResponse->binary();
```

### imagine

Generate an image from the prompt.

```php
public function imagine( string $prompt, array $images = [], array $options = [] ) : FileResponse
```

* @param **string** `$prompt` Prompt describing the image
* @param **array&#60;int, \Aimeos\Prisma\Files\Image&#62;** `$images` List of reference image objects (provider-dependent)
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **FileResponse** Response file

The `size` option works for all providers except fal and Clipdrop: pass `"WIDTHxHEIGHT"`, an aspect ratio
like `"16:9"` or a list of them in the order of preference. Aspect ratios become a size of around one megapixel
with exactly that ratio. For providers with fixed sizes or aspect ratios, Prisma picks the one with the closest
aspect ratio of the same orientation (or square) and then the closest number of pixels, e.g. `1536x1024` for
`16:9` with OpenAI. For providers accepting any size, the size must be within their limits. Prisma sends the size
in the provider's own format, e.g. `1664*928` for Alibaba, `aspect_ratio` for Replicate or `width` and `height`
for Black Forest Labs. If no entry fits, the option is dropped and the provider uses its default size.
Native values like `"auto"` are passed unchanged:

```php
Prisma::image()
    ->using( 'gemini', ['api_key' => 'xxx'] )
    ->imagine( 'A watercolor lighthouse at dusk', [], ['size' => ['1536x1024', '1792x1024']] );

Prisma::image()
    ->using( 'openai', ['api_key' => 'xxx'] )
    ->imagine( 'A watercolor lighthouse at dusk', [], ['size' => '16:9'] );
```

**Supported options:**

* [Adobe Firefly](https://developer.adobe.com/firefly-services/docs/firefly-api/api/#operation/firefly_image_v5_generate_async_v4) ([Image3/4](https://developer.adobe.com/firefly-services/docs/firefly-api/api/#operation/generateImagesV3Async))
* [Alibaba Qwen/Wan/Z-Image](https://www.alibabacloud.com/help/en/model-studio/qwen-image-api)
* [Bedrock](https://docs.aws.amazon.com/bedrock/latest/userguide/model-parameters-diffusion-3-5-large.html)
* [Black Forest Labs](https://docs.bfl.ai/api-reference/utility/generate-an-image-with-flux-3-1)
* Clipdrop
* [fal FLUX.2](https://fal.ai/models/fal-ai/flux-2/api) ([Editing](https://fal.ai/models/fal-ai/flux-2/edit/api), any fal endpoint via `model()`)
* [Google Gemini](https://ai.google.dev/gemini-api/docs/image-generation#optional_configurations)
* [Hydracept](https://docs.hydracept.com)
* [ImagineArt](https://platform.imagine.art/docs)
* [Ideogram 4.6](https://developer.ideogram.ai/v2/api-reference/images/generate/ideogram-4-6) ([V3 fallback for reference and style options](https://developer.ideogram.ai/v2/api-reference/images/generate/ideogram-3))
* [Meta Muse Image](https://dev.meta.ai/docs/api-reference/images/create-image) ([Editing](https://dev.meta.ai/docs/api-reference/images/edit-image))
* [ModelsLab](https://docs.modelslab.com/image-generation/community-models/text2img)
* [OpenAI Dall-e-2](https://platform.openai.com/docs/guides/image-generation?image-generation-model=dall-e-2#customize-image-output)
* [OpenAI Dall-e-3](https://platform.openai.com/docs/guides/image-generation?image-generation-model=dall-e-3#customize-image-output)
* [OpenAI GPT image 1](https://platform.openai.com/docs/guides/image-generation?image-generation-model=gpt-image-1#customize-image-output)
* OpenAI GPT image 2.6 (default)
* Openrouter
* [Photoroom](https://docs.photoroom.com/image-editing-api-plus-plan/create-any-image)
* [Recraft](https://www.recraft.ai/docs/api-reference/endpoints#generate-image)
* [Replicate FLUX.2 klein](https://replicate.com/black-forest-labs/flux-2-klein-4b/api) (any Replicate model via `model()`)
* [xAI Grok Image](https://docs.x.ai/docs/guides/image-generations) ([Multi-image editing](https://docs.x.ai/developers/model-capabilities/images/multi-image-editing))
* [Z.AI](https://docs.z.ai/api-reference/image/generate-image)

fal hosts hundreds of models, so each method uses a default endpoint and `model()` selects
any other compatible fal endpoint. Prisma maps the prompt and images only and passes all
options to the endpoint unchanged, so use the input fields documented on the model page.
Files without URL larger than 5 MiB are uploaded to the
fal storage first instead of being sent as data URI. The provider object uploads each file object
only once, so keep it to process the same large file several times. Behind an API gateway, `url` replaces the
queue host (`https://queue.fal.run`), `rest_url` the storage host (`https://rest.fal.ai`) and
`run_url` the host of the text models (`https://fal.run`):

```php
Prisma::image()
    ->using( 'fal', ['api_key' => 'xxx'] )
    ->model( 'fal-ai/nano-banana-pro' )
    ->imagine( 'A watercolor lighthouse at dusk', [], ['aspect_ratio' => '16:9'] );
```

The fal `describe()` and `recognize()` methods queue a request at the OpenRouter vision endpoint
of fal and poll its result, but the text response can't be resumed. As `model()` selects the fal endpoint, the
`model` option selects the LLM (default: `google/gemini-3.8-flash`):

```php
Prisma::image()
    ->using( 'fal', ['api_key' => 'xxx'] )
    ->describe( Image::fromUrl( 'https://example.com/image.png' ), 'en', ['model' => 'anthropic/claude-sonnet-5'] );
```

Hydracept jobs belong to the `project_id` passed in the configuration and are polled for up to
900 seconds by default; set `poll_timeout` to another number of seconds or `0` to disable the
deadline. This applies to Hydracept audio and video jobs too:

```php
Prisma::image()->using( 'hydracept', [
    'api_key' => 'xxx',
    'project_id' => 'proj-1',
    'poll_timeout' => 300,
] );
```

*Note: Bedrock uses Stable Diffusion 3.5 Large in `us-west-2` by default, the only region offering Stability text to image models. A `url` in the configuration replaces it, also for the other Bedrock image methods, which use `us-east-1` otherwise.*

ImagineArt uses `imagineart-2.0` for prompts and switches to `imagineart-2.0-edit` when reference images are passed. Other catalog models can be selected with `model()`, e.g. `imagineart-1.5-pro` for the `style` option. Prisma maps `size` to the `1:1`, `16:9` and `9:16` aspect ratios of the default models and passes the native `aspect_ratio`, `style` and `resolution` options through, so only send the fields the selected model accepts. Reference images must be public HTTPS URLs because the API fetches them while the generation runs.

*Note: The Hydracept `billingMode`, `credentialSource`, `executionPreference` and `maximumCharge` options control billing and execution of a job, so don't pass end-user input to them unfiltered.*

**Example:**

```php
use Aimeos\Prisma\Prisma;

$fileResponse = Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'])
    ->imagine( 'Futuristic robot looking at a dashboard' );

$image = $fileResponse->binary();
```

Ideogram supports generating PNG images with transparency using `transparent => true`:

```php
$fileResponse = Prisma::image()
    ->using( 'ideogram', ['api_key' => 'xxx'] )
    ->imagine( 'A watercolor sunflower', [], [
        'transparent' => true,
        'quality' => 'high',
        'size' => '1:1',
    ] );
```

This uses [Ideogram 4.6](https://developer.ideogram.ai/v2/api-reference/images/generate/ideogram-4-6) with a
transparent background for `imagine()` and `repaint()`. Supported options are `size`, `quality` (`very_low`, `low`,
`medium` or `high`), `magic_prompt`, `seed` and `enable_copyright_detection`. For `repaint()`, `size => 'source'`
keeps the size of the input image. Ideogram option values are case-insensitive.
Reference images and other options, including V3 style controls, throw `BadRequestException` when
`transparent` is true. To use reference images, generate normally and then call `isolate()` on the result.
Omitting `transparent` or setting it to false keeps the existing 4.6/V3 routing.

Ideogram generation also supports `async => true`, independently of `transparent` and for V3 reference/style options.
Omitting `async` or setting it to false keeps synchronous behavior. Both modes return a `FileResponse` and
accept the same generation options. `background()` and `erase()` are always asynchronous and poll the same way.

```php
$provider = Prisma::image()->using( 'ideogram', [
    'api_key' => 'xxx',
    'poll_timeout' => 300,
] );

// Submit both jobs before accessing their files so generation can overlap.
$first = $provider->imagine( 'A watercolor landscape', [], ['async' => true] );
$second = $provider->imagine( 'A sunflower sticker', [], ['async' => true, 'transparent' => true] );

$generationId = $first->meta()['generation_id']; // Available immediately after submission
$ready = $first->ready(); // One status request; no polling loop or sleep
$landscape = $first->binary(); // Waits for completion if needed, then downloads the image
$sticker = $second->binary();
```

Each response polls its own [generation ID](https://developer.ideogram.ai/v2/api-reference/generations/get-generation).
File access, including `url()`, `first()`, `files()`, and iteration, waits for completion; completed responses do not poll again.
Submissions and individual status requests still use blocking HTTP. Waiting polls every two seconds, with a default
900-second deadline. Configure `poll_timeout` in the provider configuration in seconds; `0` disables the deadline.
Failed generations, generations without images and submissions without a generation ID throw `FailedException`, malformed responses and polling timeouts throw `PrismaException`.
To continue polling in another process, e.g. a queue job, see [resume()](#resume-1).
Completed metadata includes the generation ID, status, image metadata, and usage cost when supplied by Ideogram.

`async => true` throws `BadRequestException` for requests that require V3 reference/style options and for methods
other than `imagine()`, including `repaint()` with or without transparency. These calls are rejected before submission.

### inpaint

Edit an image by inpainting an area defined by a mask according to a prompt.

```php
public function inpaint( Image $image, Image $mask, string $prompt, array $options = [] ) : FileResponse
```

* @param **Image** `$image` Input image object
* @param **Image** `$mask` Input mask image object
* @param **string** `$prompt` Prompt describing the changes
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **FileResponse** Response file

The mask must be an image with black parts (#000000) to keep and white parts (#FFFFFF)
to edit.

**Supported options:**

* [Adobe Firefly](https://developer.adobe.com/firefly-services/docs/firefly-api/api/#operation/fillImagesV3Async)
* [Bedrock](https://docs.aws.amazon.com/bedrock/latest/userguide/stable-image-services.html#stable-image-services-8)
* [Black Forest Labs](https://docs.bfl.ai/api-reference/models/generate-an-image-with-flux1-fill-[pro]-using-an-input-image-and-mask)
* [fal](https://fal.ai/models/fal-ai/flux-pro/v1/fill/api) (any fal endpoint via `model()`)
* [Ideogram](https://developer.ideogram.ai/v2/api-reference/inpaint/ideogram-3)
* [OpenAI Dall-e-2](https://platform.openai.com/docs/guides/image-generation?image-generation-model=dall-e-2#customize-image-output)
* [OpenAI Dall-e-3](https://platform.openai.com/docs/guides/image-generation?image-generation-model=dall-e-3#customize-image-output)
* [OpenAI GPT image 1](https://platform.openai.com/docs/guides/image-generation?image-generation-model=gpt-image-1#customize-image-output)
* OpenAI GPT image 2.6 (default)
* [Recraft](https://www.recraft.ai/docs/api-reference/endpoints#image-inpainting)

**Example:**

```php
use Aimeos\Prisma\Prisma;
use \Aimeos\Prisma\Files\Image;

$image = Image::fromUrl( 'https://example.com/image.png' );
$mask = Image::fromBinary( 'PNG...' );

$fileResponse = Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'])
    ->inpaint( $image, $mask, 'add a pink flamingo' );

$image = $fileResponse->binary();
```

### isolate

Remove the image background.

```php
public function isolate( Image $image, array $options = [] ) : FileResponse
```

* @param **Image** `$image` Input image object
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **FileResponse** Response file

**Supported options:**

* [API4AI](https://api4.ai/moving-from-remove-bg-api)
* [Bedrock](https://docs.aws.amazon.com/bedrock/latest/userguide/stable-image-services.html)
* [Clipdrop](https://clipdrop.co/apis/docs/remove-background)
* [fal](https://fal.ai/models/fal-ai/birefnet/v2/api) (any fal endpoint via `model()`)
* [Ideogram](https://developer.ideogram.ai/v2/api-reference/remove-background/ideogram-1)
* [Photoroom](https://docs.photoroom.com/image-editing-api-plus-plan/hd-background-removal)
* [Recraft](https://www.recraft.ai/docs/api-reference/endpoints#remove-background)

**Example:**

```php
use Aimeos\Prisma\Prisma;
use \Aimeos\Prisma\Files\Image;

$image = Image::fromUrl( 'https://example.com/image.png' );

$fileResponse = Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'])
    ->isolate( $image );

$image = $fileResponse->binary();
```

### recognize

Recognizes the text in the given image (OCR).

```php
public function recognize( Image $image, array $options = [] ) : TextResponse;
```

* @param **Image** `$image` Input image object
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **TextResponse** Response text object

**Supported options:**

* [Azure](https://learn.microsoft.com/en-us/rest/api/computervision/image-analysis/analyze-image)
* [fal](https://fal.ai/models/openrouter/router/vision/api) (any OpenRouter vision model via the `model` option)
* [Mistral](https://docs.mistral.ai/api/endpoint/ocr#operation-ocr_v1_ocr_post)
* Openrouter

**Example:**

```php
use Aimeos\Prisma\Prisma;
use \Aimeos\Prisma\Files\Image;

$image = Image::fromUrl( 'https://example.com/image.png' );

$textResponse = Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'])
    ->recognize( $image );

$text = $textResponse->text();
```

Azure uses the regional endpoint `https://{region}.api.cognitive.microsoft.com` of the
`region` passed in the configuration (default: `eastus`). Use the endpoint of your Vision
resource as `url` instead if required:

```php
Prisma::image()->using( 'azure', [
    'api_key' => 'xxx',
    'url' => 'https://myres.cognitiveservices.azure.com',
] );
```

### relocate

Place the foreground object on a new background.

```php
public function relocate( Image $image, Image $bgimage, array $options = [] ) : FileResponse
```

* @param **Image** `$image` Input image with foreground object
* @param **Image** `$bgimage` Background image
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **FileResponse** Response file

**Supported options:**

* [Adobe Firefly](https://developer.adobe.com/firefly-services/docs/firefly-api/api/#operation/preciseComposite) ([adaptive](https://developer.adobe.com/firefly-services/docs/firefly-api/api/#operation/adaptiveComposite))
* [API4AI](https://api4.ai/moving-from-remove-bg-api)
* [fal](https://fal.ai/models/fal-ai/bria/background/replace/api) (any fal endpoint via `model()`)
* [Photoroom](https://docs.photoroom.com/image-editing-api-plus-plan/static-background)

**Example:**

```php
use Aimeos\Prisma\Prisma;
use \Aimeos\Prisma\Files\Image;

$image = Image::fromUrl( 'https://example.com/image.png' );
$bgimage = Image::fromUrl( 'https://example.com/background.png' );

$fileResponse = Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'])
    ->relocate( $image, $bgimage );

$image = $fileResponse->binary();
```

### repaint

Repaint an image according to the prompt.

```php
public function repaint( Image $image, string $prompt, array $options = [] ) : FileResponse
```

* @param **Image** `$image` Input image object
* @param **string** `$prompt` Prompt describing the changes
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **FileResponse** Response file

**Supported options:**

* [Adobe Firefly](https://developer.adobe.com/firefly-services/docs/firefly-api/api/#operation/firefly_image_v5_generate_async_v4)
* [Black Forest Labs](https://docs.bfl.ai/api-reference/utility/generate-an-image-with-flux-3-1)
* [fal](https://fal.ai/models/fal-ai/flux-pro/kontext/api) (any fal endpoint via `model()`)
* [Google Gemini](https://ai.google.dev/gemini-api/docs/image-generation#optional_configurations)
* [Ideogram 4.6](https://developer.ideogram.ai/v2/api-reference/images/remix/ideogram-4-6) ([V3 fallback for reference and style options](https://developer.ideogram.ai/v2/api-reference/images/remix/ideogram-3))
* [Meta Muse Image](https://dev.meta.ai/docs/api-reference/images/edit-image)
* Openrouter
* [Photoroom](https://docs.photoroom.com/image-editing-api-plus-plan/edit-with-ai)
* [Recraft](https://www.recraft.ai/docs/api-reference/endpoints#image-to-image)
* [xAI](https://docs.x.ai/developers/model-capabilities/images/editing)

**Example:**

```php
use Aimeos\Prisma\Prisma;
use \Aimeos\Prisma\Files\Image;

$image = Image::fromUrl( 'https://example.com/image.png' );

$fileResponse = Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'])
    ->repaint( $image, 'Use a van Goch style', ['transparent' => true] );

$image = $fileResponse->binary();
```

Transparent output is only supported by a few providers.

### resume

Continue polling an asynchronous image job, e.g. in a later queue job.

```php
public function resume( string $jobId ) : FileResponse
```

* @param **string** `$jobId` Job ID returned by `jobId()` of a previous response
* @return **FileResponse** Image response

**Supported providers:**

* Adobe Firefly: The job ID is the status URL and must point to a `firefly-*.adobe.io` HTTPS host or the configured API host
* Black Forest Labs: The job ID is the polling URL and must be an HTTPS URL of `api.bfl.ai` or a regional host like `api.eu1.bfl.ai`
* fal: The job ID is the response URL of the `queue.fal.run` HTTPS host or the configured API host
* Hydracept: The job ID is the Hydracept job ID
* ImagineArt: The job ID is the ImagineArt generation ID
* Ideogram: For `imagine()` with the `async` option, `background()` and `erase()`
* ModelsLab: Only for queued generations; the job ID is the fetch URL of the `modelslab.com` HTTPS host or the configured API host
* Replicate: Only for predictions not finished while the request was open; the job ID is the prediction URL of the `api.replicate.com` HTTPS host or the configured API host

**Example:**

```php
use Aimeos\Prisma\Prisma;

$image = Prisma::image()
    ->using( 'ideogram', config( 'services.ideogram' ) )
    ->ensure( 'resume' )
    ->imagine( 'A watercolor lighthouse at dusk', [], ['async' => true] );

$jobId = $image->jobId(); // store it or pass it to a queue job

// later, e.g. in the queue job
$image = Prisma::image()
    ->using( 'ideogram', config( 'services.ideogram' ) )
    ->resume( $jobId );

if( $image->ready() ) {
    $stream = $image->stream();
}
```

ModelsLab and Replicate return images directly if they finish fast enough. Then,
`jobId()` is NULL and the response is ready, so check `jobId()` before resuming.
See the video [resume()](#resume-2) method for a complete queue job example.

### uncrop

Extend/outpaint the image.

```php
public function uncrop( Image $image,  int $top, int $right, int $bottom, int $left, array $options = [] ) : FileResponse
```

* @param **Image** `$image` Input image object
* @param **int** `$top` Number of pixels to extend to the top
* @param **int** `$right` Number of pixels to extend to the right
* @param **int** `$bottom` Number of pixels to extend to the bottom
* @param **int** `$left` Number of pixels to extend to the left
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **FileResponse** Response file

**Supported options:**

* [Adobe Firefly](https://developer.adobe.com/firefly-services/docs/firefly-api/api/#operation/expandImagesV3Async)
* [Black Forest Labs](https://docs.bfl.ai/api-reference/models/expand-an-image-by-adding-pixels-on-any-side)
* Clipdrop
* [fal](https://fal.ai/models/fal-ai/bria/expand/api) (any fal endpoint via `model()`)
* [Recraft](https://www.recraft.ai/docs/api-reference/endpoints#image-outpainting)

**Example:**

```php
use Aimeos\Prisma\Prisma;
use \Aimeos\Prisma\Files\Image;

$image = Image::fromUrl( 'https://example.com/image.png' );

$fileResponse = Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'])
    ->uncrop( $image, 100, 200, 0, 50 );

$image = $fileResponse->binary();
```

### upscale

Scale up the image.

```php
public function upscale( Image $image, int $factor, array $options = [] ) : FileResponse
```

* @param **Image** `$image` Input image object
* @param **int** `$factor` Upscaling factor between 2 and the maximum value supported by the provider
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **FileResponse** Response file

**Supported options:**

* [Adobe Firefly](https://developer.adobe.com/firefly-services/docs/firefly-api/api/#operation/preciseUpsamplerV3Async)
* Clipdrop
* [fal](https://fal.ai/models/fal-ai/seedvr/upscale/image/api) (any fal endpoint via `model()`)
* [Ideogram](https://developer.ideogram.ai/v2/api-reference/upscale/auto) (factor 2, 4 or 8)
* [Photoroom](https://docs.photoroom.com/image-editing-api-plus-plan/preview-ai-upscale)
* [Recraft](https://www.recraft.ai/docs/api-reference/endpoints#crisp-upscale) ([creative upscale](https://www.recraft.ai/docs/api-reference/endpoints#creative-upscale))

**Example:**

```php
use Aimeos\Prisma\Prisma;
use \Aimeos\Prisma\Files\Image;

$image = Image::fromUrl( 'https://example.com/image.png' );

$fileResponse = Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'])
    ->upscale( $image, 4 );

$image = $fileResponse->binary();
```

### vectorize

Creates embedding vectors of the images' content.

```php
public function vectorize( array $images, ?int $size = null, array $options = [] ) : VectorResponse
```

* @param **array&#60;int, \Aimeos\Prisma\Files\Image&#62;** `$images` List of input image objects
* @param **int&#124;null** `$size` Size of the resulting vector or null for provider default
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **VectorResponse** Response vector object

**Supported options:**

* [Alibaba](https://www.alibabacloud.com/help/en/model-studio/multimodal-embedding-api-reference)
* Bedrock
* [Cohere](https://docs.cohere.com/reference/embed#request)
* Openrouter
* [VoyageAI](https://docs.voyageai.com/reference/multimodal-embeddings-api)

**Example:**

```php
use Aimeos\Prisma\Prisma;
use \Aimeos\Prisma\Files\Image;

$images = [
    Image::fromUrl( 'https://example.com/image.png' ),
    Image::fromUrl( 'https://example.com/image2.png' ),
];

$vectorResponse = Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'])
    ->vectorize( $images, 512 );

$vectors = $vectorResponse->vectors();
```

## Text API

### decide

Answers typed questions about the given state with probabilities instead of generated text,
e.g. yes/no questions, choices between options or ratings along levels.

```php
public function decide( string|array $state, array $questions, array $options = [] ) : DecisionResponse
```

* @param **string&#124;array&#60;int&#124;string, mixed&#62;** `$state` Text or structured data (e.g. chat logs, records) to evaluate
* @param **array&#60;string, array&#60;string, mixed&#62;&#62;** `$questions` Map of question ID to question definition in the provider format
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **DecisionResponse** One typed answer per question ID

Ask all questions about the same state in one call so the state is only sent once.
The answers are probabilistic decisions, so check `confidence()` or the probabilities
before acting on consequential answers. Pin a versioned model instead of an alias if
you tuned thresholds for a specific model version.

**Question formats:**

* [TypeSafe](https://docs.typesafe.ai/api#question-types): `noul` (yes/no, value is the probability of yes), `choice` (one of up to 255 options) and `score` (rating along 2 to 10 ordered levels)

**Example:**

```php
use Aimeos\Prisma\Prisma;

$response = Prisma::text()
    ->using( 'typesafe', ['api_key' => 'xxx'] )
    ->ensure( 'decide' )
    ->decide( 'Help! My payouts have been failing for 3 days.', [
        'urgent' => ['type' => 'noul', 'instructions' => 'Does this convey urgency?'],
        'team' => ['type' => 'choice', 'instructions' => 'Which team should handle this?', 'criteria' => [
            'billing' => 'Payments, invoicing, refunds',
            'technical' => 'Bugs, outages, integrations',
        ]],
        'anger' => ['type' => 'score', 'instructions' => 'How frustrated is the customer?', 'criteria' => [
            'Calm', 'Frustrated', 'Very angry'
        ]],
    ] );

$team = $response->answer( 'team' );

if( $team->confidence() > 0.7 ) {
    route( $team->value() ); // 'billing'
}
```

### stream

Generate text from the given prompt and stream it in text chunks. The returned `TextResponse` is backed by a live stream: iterate `TextResponse::stream()` to consume each chunk as it arrives. The text accessors (`text()`, `texts()`, `first()`, `output()`) and iterating the response drain the stream for you, so you can also ignore the live chunks and use the response like a non-streamed one. Streaming uses the provider's streaming variant of [write()](#write), with the same tools, system prompts, [conversation history](#withmessages) and options. Mistral with provider tools runs its Agents API eagerly and then yields the complete answer as one chunk.

> **Consume the stream before reading body metadata.** `usage()`, `steps()`, `meta()`, `citations()`, `reason()` and `structured()` are only populated **after** the stream has been consumed - either iterate `stream()` to completion or call one of the text accessors first (e.g. `text()`/`output()`). Read before the stream is drained, they return empty/default values. `rateLimit()` is the exception: it comes from the response headers and is available immediately, as are HTTP/auth errors, which surface from the `stream()` call itself rather than during iteration.

```php
public function stream( string $prompt, array $files = [], array $options = [] ) : TextResponse
```

* @param **string** `$prompt` Input prompt for text generation
* @param **array&#60;int, File&#62;** `$files` Files for multimodal input (images, audio, documents)
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **TextResponse** Streamed response text

Iterating `$response->stream()` yields:

* a **string** for every streamed text delta, and
* a **Step** for every executed tool call - once before it runs (`done() === false`) and once after it completed (`done() === true`). A tool rejected because of its call limit, invalid arguments or denied approval is not executed and is reported once (completed).

> The stream is single-pass and the same `Step` instance is reused for both notifications, so read `done()` / `result()` **inside** the loop (a stored reference reflects the final state).

**Supported providers:**

* [Alibaba](https://www.alibabacloud.com/help/en/model-studio/model-api-reference/)
* [Anthropic](https://docs.anthropic.com/en/api/messages-streaming)
* [Azure](https://learn.microsoft.com/en-us/azure/foundry/openai/how-to/responses)
* [Deepseek](https://api-docs.deepseek.com/api/create-chat-completion)
* [fal](https://fal.ai/models/openrouter/router/openai/v1/chat/completions/api)
* [Google Gemini](https://ai.google.dev/gemini-api/docs/text-generation)
* [Groq](https://console.groq.com/docs/text-chat)
* [Kimi](https://platform.kimi.ai/docs/guide/utilize-the-streaming-output-feature-of-kimi-api)
* [Meta](https://dev.meta.ai/docs/protocols/chat-completions)
* [Mistral](https://docs.mistral.ai/api/#tag/chat/operation/chat_completion_v1_chat_completions_post)
* [Ollama](https://github.com/ollama/ollama/blob/main/docs/openai.md)
* [OpenAI](https://platform.openai.com/docs/api-reference/responses-streaming)
* [Openrouter](https://openrouter.ai/docs/api-reference/streaming)
* [Perplexity](https://docs.perplexity.ai/docs/agent-api/output-control)
* [Requesty](https://docs.requesty.ai/features/streaming)
* [xAI](https://docs.x.ai/api/endpoints#chat-completions)
* Vertexai
* Z.AI

**Example:**

```php
use Aimeos\Prisma\Prisma;

$textResponse = Prisma::text()
    ->using( 'openai', ['api_key' => 'xxx'] )
    ->ensure( 'stream' )
    ->stream( 'Summarize the benefits of renewable energy' );

foreach( $textResponse->stream() as $delta ) {
    echo $delta; // print each text chunk as it arrives
}

$full = $textResponse->output(); // all collected text, including text across tool-loop steps
$usage = $textResponse->usage(); // token usage
```

**Multi-turn conversation:**

Pass the earlier turns with [withMessages()](#withmessages); the current prompt is appended as the next user message.

```php
use Aimeos\Prisma\Prisma;

$textResponse = Prisma::text()
    ->using( 'openai', ['api_key' => 'xxx'] )
    ->withMessages( [
        ['role' => 'user', 'content' => 'Recommend a laptop'],
        ['role' => 'assistant', 'content' => 'Sure - what is your budget?'],
    ] )
    ->ensure( 'stream' )
    ->stream( 'Around $1500' );

foreach( $textResponse->stream() as $delta ) {
    echo $delta;
}
```

**Streaming with tools:**

```php
use Aimeos\Prisma\Prisma;
use Aimeos\Prisma\Tools\Step;

$textResponse = Prisma::text()
    ->using( 'anthropic', ['api_key' => 'xxx'] )
    ->withTools( [$weatherTool] )
    ->ensure( 'stream' )
    ->stream( 'What is the weather in Berlin?' );

foreach( $textResponse->stream() as $chunk ) {
    if( !$chunk instanceof Step ) {
        echo $chunk;                                                        // text delta
    } elseif( $chunk->done() ) {
        printf( "\n[%s -> %s]\n", $chunk->name(), $chunk->result() );       // tool result
    } else {
        printf( "\n[calling %s(%s)]\n", $chunk->name(), json_encode( $chunk->arguments() ) ); // tool call
    }
}

$steps = $textResponse->steps(); // executed tool steps, same as write()
```

> **Performance:** the loop body runs once per chunk, synchronously in the read loop. For high-frequency sinks (broadcast, WebSocket, database), coalesce deltas - buffer them and flush every ~50ms or every N characters - instead of doing a round trip per chunk.

**Laravel SSE (`response()->eventStream()`):**

Because `stream()` returns an iterable response, it plugs straight into Laravel's native SSE helper - just delegate to its generator:

```php
use Aimeos\Prisma\Prisma;

Route::get( '/chat', function () {
    $response = Prisma::text()
        ->using( 'openai', config( 'services.openai' ) )
        ->ensure( 'stream' )
        ->stream( 'Summarize the benefits of renewable energy' );

    return response()->eventStream( function () use ( $response ) {
        foreach( $response->stream() as $chunk ) {
            if( is_string( $chunk ) ) {
                yield $chunk;
            }
        }
    } );
} );
```

### structure

Generate structured output from the given prompt and schema. The response JSON is parsed and available via the `structured()` method on the response object.

```php
public function structure( string $prompt, Schema $schema, array $files = [], array $options = [] ) : TextResponse
```

* @param **string** `$prompt` Input prompt for structured text generation
* @param **Schema** `$schema` Schema definition for the structured output
* @param **array&#60;int, File&#62;** `$files` Files for multimodal input (images, audio, documents)
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **TextResponse** Response text with structured data

> Supply prior conversation turns with [withMessages()](#withmessages); the current `$prompt` is appended as the final user message.

**Supported options:**

* [Alibaba](https://www.alibabacloud.com/help/en/model-studio/developer-reference/api-details)
* [Anthropic](https://docs.anthropic.com/en/docs/build-with-claude/structured-output)
* [Azure](https://learn.microsoft.com/en-us/azure/foundry/openai/how-to/responses)
* [Bedrock](https://docs.aws.amazon.com/bedrock/latest/APIReference/API_runtime_Converse.html)
* [Cohere](https://docs.cohere.com/reference/chat)
* [Deepseek](https://api-docs.deepseek.com/api/create-chat-completion)
* [fal](https://fal.ai/models/openrouter/router/openai/v1/chat/completions/api)
* [Google Gemini](https://ai.google.dev/gemini-api/docs/structured-output)
* [Groq](https://console.groq.com/docs/api-reference#chat-create)
* [Kimi](https://platform.kimi.ai/docs/guide/kimi-k3-quickstart#structured-output)
* [Meta](https://dev.meta.ai/docs/structured-output)
* [Mistral](https://docs.mistral.ai/api/#tag/chat/operation/chat_completion_v1_chat_completions_post)
* [Ollama](https://github.com/ollama/ollama/blob/main/docs/openai.md)
* [OpenAI](https://platform.openai.com/docs/api-reference/chat/create)
* [Openrouter](https://openrouter.ai/docs/api-reference/chat-completions)
* [Perplexity](https://docs.perplexity.ai/docs/agent-api/building-agents/shape-output)
* [Requesty](https://docs.requesty.ai/features/structured-outputs)
* Vertexai
* [xAI](https://docs.x.ai/api/endpoints#chat-completions)

**Example:**

```php
use Aimeos\Prisma\Prisma;
use Aimeos\Prisma\Schema\Schema;

$schema = Schema::for( 'person', [
    'name' => Schema::string(),
    'age' => Schema::integer(),
] );

$textResponse = Prisma::text()
    ->using( 'openai', ['api_key' => 'xxx'] )
    ->ensure( 'structure' )
    ->structure( 'Extract the person from: John is 30 years old', $schema );

$data = $textResponse->structured(); // ['name' => 'John', 'age' => 30]
$json = $textResponse->text(); // '{"name":"John","age":30}'
```

**Output mode:**

Providers with mode selection default to sending the schema through their native
structured-output API. Pass `['mode' => 'json']` to embed the schema in the prompt
and parse the JSON response instead; `['mode' => 'structured']` selects native
mode explicitly. Other values throw `BadRequestException` on these providers.
`Schema::strict()` controls the strict flag where supported and defaults to false.

Bedrock, Deepseek and Ollama always use JSON mode and ignore the option. Cohere
also ignores `mode`, but always sends `response_format.json_schema`. Mistral uses
prompt-based JSON through Chat Completions when custom tools are configured and
ignores `mode` on that path.

```php
$textResponse = Prisma::text()
    ->using( 'openai', ['api_key' => 'xxx'] )
    ->ensure( 'structure' )
    ->structure( 'Extract the person', $schema, [], ['mode' => 'json'] );
```

> **Warning:** `structured()` is the model's output parsed as-is — always treat it as untrusted. Guard two separate things:
>
> * **Shape** — it is not validated against your schema. Native strict mode is provider-enforced, but JSON mode (`['mode' => 'json']`, and the JSON-only providers above) gives no guarantee the result matches the schema. Check it with `$schema->validate( $data )` (returns `[]` when valid).
> * **Values** — even a schema-conformant result contains model-generated text. `validate()` verifies types and constraints, not safety, so never drop a value straight into SQL, a shell command, a file path, or markup. Use bound parameters, escaping, or allow-lists, exactly as you would for any user input.
>
> ```php
> $data = $textResponse->structured();
> $errors = $schema->validate( $data ); // [] when valid
> if( $errors ) {
>     // reject, retry, or handle the mismatch
> }
> ```

### translate

Translate one or more texts from one language to another.

```php
public function translate( array $texts, string $to, ?string $from = null, ?string $context = null, array $options = [] ) : TextResponse
```

* @param **array&#60;string&#62;** `$texts` Input texts to be translated
* @param **string** `$to` ISO language code to translate the text into
* @param **string&#124;null** `$from` ISO language code of the input text (optional, auto-detected if omitted)
* @param **string&#124;null** `$context` Context for the translation (optional)
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **TextResponse** Response text

**Supported options:**

* [Azure](https://learn.microsoft.com/en-us/azure/ai-services/translator/text-translation/reference/v3/translate)
* [DeepL](https://developers.deepl.com/docs/api-reference/translate/openapi-spec-for-text-translation)
* [fal](https://fal.ai/models/openrouter/router/openai/v1/chat/completions/api)
* [Google](https://docs.cloud.google.com/translate/docs/reference/rest/v2/translate#authorization)

**Example:**

```php
use Aimeos\Prisma\Prisma;

$textResponse = Prisma::text()
    ->using( 'deepl', ['api_key' => 'xxx'])
    ->ensure( 'translate' )
    ->translate( ['Hello', 'World'], 'de', 'en' );

$texts = $textResponse->texts(); // ['Hallo', 'Welt']
```

Azure uses the global Translator endpoint `https://api.cognitive.microsofttranslator.com`
by default. Pass the `region` of your resource if required or use the endpoint of your
resource as `translate_url` option instead:

```php
Prisma::text()
    ->using( 'azure', ['api_key' => 'xxx', 'region' => 'westeurope'] )
    ->translate( ['Hello'], 'de', null, null, [
        'translate_url' => 'https://myres.cognitiveservices.azure.com/translator/text/v3.0',
    ] );
```

fal translates the texts with the LLM selected by `model()` using structured output and
accepts the same options as `structure()`, e.g. `temperature` or `mode`. Texts are sent in
batches of up to 10,000 characters and up to five batches are translated at the same time.
The system prompt, messages and tools of the provider aren't used for translations.

### vectorize

Creates embedding vectors of the texts' content.

```php
public function vectorize( array $texts, ?int $size = null, array $options = [] ) : VectorResponse
```

* @param **array&#60;int, string&#62;** `$texts` List of input texts
* @param **int&#124;null** `$size` Size of the resulting vector or null for provider default
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **VectorResponse** Response vector object

**Supported options:**

* [Alibaba](https://www.alibabacloud.com/help/en/model-studio/embedding-api-details)
* [Azure](https://learn.microsoft.com/en-us/azure/ai-foundry/openai/latest#create-embedding)
* [Bedrock](https://docs.aws.amazon.com/bedrock/latest/userguide/titan-embedding-models.html)
* [Cohere](https://docs.cohere.com/reference/embed)
* [fal](https://fal.ai/models/openrouter/router/openai/v1/embeddings/api)
* [Google Gemini](https://ai.google.dev/api/embeddings)
* [Mistral](https://docs.mistral.ai/api/#tag/embeddings)
* [Ollama](https://github.com/ollama/ollama/blob/main/docs/openai.md)
* [OpenAI](https://platform.openai.com/docs/api-reference/embeddings/create)
* [Requesty](https://docs.requesty.ai/api-reference/endpoint/embeddings-create)
* Vertexai

**Example:**

```php
use Aimeos\Prisma\Prisma;

$vectorResponse = Prisma::text()
    ->using( 'openai', ['api_key' => 'xxx'])
    ->ensure( 'vectorize' )
    ->vectorize( ['The quick brown fox', 'jumps over the lazy dog'], 256 );

$vectors = $vectorResponse->vectors(); // one embedding vector per input text
```

### write

Generate text from the given prompt with optional multimodal file inputs (images, audio, documents).

```php
public function write( string $prompt, array $files = [], array $options = [] ) : TextResponse
```

* @param **string** `$prompt` Input prompt for text generation
* @param **array&#60;int, File&#62;** `$files` Files for multimodal input (images, audio, documents)
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **TextResponse** Response text

> Supply prior conversation turns with [withMessages()](#withmessages); the current `$prompt` is appended as the final user message.

**Supported options:**

* [Alibaba](https://www.alibabacloud.com/help/en/model-studio/model-api-reference/)
* [Anthropic](https://docs.anthropic.com/en/api/messages)
* Azure
* [Bedrock](https://docs.aws.amazon.com/bedrock/latest/userguide/conversation-inference-call.html)
* [Cohere](https://docs.cohere.com/reference/chat)
* [Deepseek](https://api-docs.deepseek.com/api/create-chat-completion)
* [fal](https://fal.ai/models/openrouter/router/openai/v1/chat/completions/api)
* [Google Gemini](https://ai.google.dev/gemini-api/docs/text-generation)
* [Groq](https://console.groq.com/docs/text-chat)
* [Kimi](https://platform.kimi.ai/docs/api/chat)
* [Meta](https://dev.meta.ai/docs/api-reference/chat-completions/create-chat-completion)
* [Mistral](https://docs.mistral.ai/api/#tag/chat/operation/chat_completion_v1_chat_completions_post)
* [Ollama](https://github.com/ollama/ollama/blob/main/docs/openai.md)
* [OpenAI](https://platform.openai.com/docs/api-reference/chat/create)
* [Openrouter](https://openrouter.ai/docs/api-reference/chat-completions)
* [Perplexity](https://docs.perplexity.ai/api-reference/agent-post)
* [Requesty](https://docs.requesty.ai/api-reference/endpoint/chat-completions-create)
* Vertexai
* [xAI](https://docs.x.ai/api/endpoints#chat-completions)
* Z.AI

**Example:**

```php
use Aimeos\Prisma\Prisma;

$textResponse = Prisma::text()
    ->using( 'openai', ['api_key' => 'xxx'])
    ->ensure( 'write' )
    ->write( 'Summarize the benefits of renewable energy' );

$texts = $textResponse->texts(); // ['Renewable energy offers...']
```

*Note: fal provides the models of OpenRouter by an OpenAI compatible API, so `model()` expects OpenRouter model IDs like `anthropic/claude-sonnet-5`. The default models are `openai/gpt-6-luna` and `openai/text-embedding-3-small` for `vectorize()`. Provider tools of OpenRouter like `web_search` aren't sent to fal.*

## Video API

### imagine

Generate a video from a prompt and optional input media.

```php
public function imagine( string $prompt, array $media = [], array $options = [] ) : FileResponse
```

* @param **string** `$prompt` Description of the video to generate
* @param **array** `$media` Semantic media roles: `start`, `end`, and `references`
* @param **array&#60;string, mixed&#62;** `$options` Common and provider-specific options
* @return **FileResponse** Generated video response

```php
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Prisma;

$video = Prisma::video()
    ->using( 'runway', ['api_key' => 'xxx'] )
    ->ensure( 'imagine' )
    ->imagine(
        'A paper boat crossing a rain-filled city street',
        [
            'start' => Image::fromUrl( 'https://example.com/start.png' ),
            'end' => Image::fromUrl( 'https://example.com/end.png' ),
            'references' => [],
        ],
        [
            'duration' => 5,
            'aspectRatio' => '16:9',
            'resolution' => '720p',
            'audio' => true,
        ]
    );

$url = $video->first()?->url();
```

The common media roles are:

* `start`: An `Image` used as the first frame
* `end`: An `Image` used as the last frame
* `references`: A list of `Audio`, `Image`, or `Video` reference files

Providers have different media capabilities. Unsupported file types, orphaned end
frames, and conflicting media combinations are omitted silently. When a provider
cannot combine frame interpolation with references, `start`/`end` takes precedence.
An audio-only reference set is also omitted when the provider requires an image or
video reference. Openrouter forwards end frames even without a start frame and
forwards audio-only references; the selected model determines whether they are accepted.

| Provider          | start | end | references |
| :---              | :---: | :---: | :---     |
| Alibaba Wan 3.0   | image | image | image, video, audio; frames take precedence |
| Bedrock Luma Ray  | image | image | -        |
| BytePlus Seedance | image | image | image, video, audio; audio requires a visual reference |
| fal Kling O3      | image | image | image, up to 7 |
| Google Omni       | image | -     | image    |
| Hydracept         | -     | -     | image    |
| ImagineArt        | image | image | image, audio |
| Kling             | image | image | image up to 10, video up to 5; frames take precedence |
| Luma Ray          | image | image | -        |
| MiniMax H3        | image | image | image, video, audio; frames take precedence |
| Openrouter        | image | image | image, video, audio |
| Runway            | image | image | -        |
| xAI Grok Imagine  | image | -     | image    |

Common options are `duration` (seconds), `aspectRatio`, `resolution`, `audio`,
`count`, `seed`, and `loop`. A provider maps the options it supports and ignores
the rest. Provider-native options can be supplied in the same array. Openrouter
uses `generate_audio` for audio generation; the common `audio` option is ignored.

Most video generation jobs are asynchronous. Accessing `first()`, `files()`,
`binary()`, or iterating the response waits and polls until the provider finishes.
Rate limited status requests don't abort waiting; the next poll waits as long as the
`Retry-After` header of the provider asks for, unless that exceeds the polling deadline
and the `RateLimitException` is thrown. Use `ready()` to perform one non-blocking status
poll; providers returning video data immediately are ready without polling. To continue
polling in another process, e.g. a queue job, see [resume()](#resume-2).

Alibaba, fal, Hydracept, ImagineArt and Openrouter video polling stop after 900 seconds by default. Set
`poll_timeout` in the provider configuration to another number of seconds, or to
`0` to disable the deadline. For changes to `fromAsync()` in custom providers,
see the [migration note](CUSTOM-PROVIDERS.md#async-operations).

**Supported options:**

* [Alibaba Wan 3.0](https://www.alibabacloud.com/help/en/model-studio/wan3-video-generation-api-reference)
* [Bedrock Luma Ray](https://docs.aws.amazon.com/bedrock/latest/userguide/model-parameters-luma.html)
* [BytePlus Seedance](https://docs.byteplus.com/en/docs/ModelArk/1366799)
* [fal Kling O3](https://fal.ai/models/fal-ai/kling-video/o3/pro/text-to-video/api) ([image](https://fal.ai/models/fal-ai/kling-video/o3/pro/image-to-video/api) and [reference](https://fal.ai/models/fal-ai/kling-video/o3/pro/reference-to-video/api) to video, any fal endpoint via `model()`)
* [Google Omni](https://ai.google.dev/gemini-api/docs/omni), using provider name `omni`
* [Hydracept](https://docs.hydracept.com)
* [ImagineArt](https://platform.imagine.art/docs)
* [Kling](https://kling.ai/document-api/api/video/4-0/text-to-video) ([image](https://kling.ai/document-api/api/video/4-0/image-to-video) and [Omni](https://kling.ai/document-api/api/video/4-0/video-omni) to video)
* [Luma Ray](https://docs.agents.lumalabs.ai/api/resources/generations/methods/create/)
* [MiniMax H3](https://platform.minimax.io/docs/api-reference/video-generation-v2-create)
* Openrouter
* [Runway](https://docs.dev.runwayml.com/api/)
* [xAI Grok Imagine](https://docs.x.ai/developers/model-capabilities/video/generation)

Bedrock Luma Ray also requires an S3 destination in the provider configuration:
`['api_key' => 'xxx', 's3_uri' => 's3://bucket/prefix']`. The video is stored there
and the response contains its `s3://` URL, see [resume()](#resume-2) for copying it.

*Note: Bedrock video uses `us-west-2` by default because Luma Ray is only available there. A `url` in the configuration replaces it for all Bedrock video methods.*

*Note: Kling uses `kling-4.0` for text, frame and reference to video. A model set by `model()`, e.g. `kling-4.0-flash`, is used for all three endpoints, so it must support the media passed. Kling 4.0 always generates audio, so `audio => false` has no effect, and supports `dynamic_range` (`sdr` or `hdr`) for 1080p and 4k videos. Reference images and videos get the IDs `image_1`, `image_2`, ... and `video_1`, ... in the order passed, which the prompt can refer to, e.g. as `@image_1`. Kling expects an API key from the Kling console; access/secret key pairs of the legacy API aren't supported.*

*Note: fal uses the Kling O3 text, image or reference to video endpoint depending on the media passed and `model()` replaces all three. Prisma maps `duration` (as string), `aspectRatio` and `audio`, all other options are passed to the endpoint unchanged. Use the native format of other models, e.g. `['duration' => '8s']` for `fal-ai/veo3.1`.*

ImagineArt uses `seedance-2.5` for prompts, `seedance-2.5-frames` with a start frame and `seedance-2.5-references` with reference media. Other catalog models can be selected with `model()`, e.g. `kling-4.5`, and must then support the media passed. Prisma maps `aspectRatio` and `audio` and passes `duration`, `resolution` and the native catalog fields through as given, so only send the fields and types the selected model accepts, e.g. the duration as string (`'5'`) for models like `kling-4.0`. Input media must be public HTTPS URLs.

*Note: Hydracept videos are limited to 8 seconds and reference images are only used if the selected execution target supports them.*

### cancel

Cancel an asynchronous video job, e.g. if its result isn't needed anymore.

```php
public function cancel( string $jobId ) : void
```

* @param **string** `$jobId` Job ID returned by `jobId()` of a pending response

**Supported providers:**

* [Alibaba](https://www.alibabacloud.com/help/en/model-studio/manage-asynchronous-tasks): Only queued tasks, running tasks can't be canceled
* [BytePlus](https://docs.byteplus.com/en/docs/ModelArk/1521720): Only queued tasks, finished tasks are deleted instead
* [fal](https://docs.fal.ai/model-apis/model-endpoints/queue#cancelling-a-request): Queued and running requests; the job ID is the response URL
* [Hydracept](https://docs.hydracept.com): Pending and running jobs; the job ID is the Hydracept job ID
* [Runway](https://docs.dev.runwayml.com/api/): Pending and running tasks, finished tasks are deleted instead

**Example:**

```php
use Aimeos\Prisma\Prisma;

Prisma::video()
    ->using( 'runway', config( 'services.runway' ) )
    ->ensure( 'cancel' )
    ->cancel( $jobId );
```

Canceling uses your API key too, so keep the same ownership checks as for
[resume()](#resume-2) and never cancel job IDs passed by users.

Jobs that can't be canceled throw an exception, e.g. a `BadRequestException` for
running or finished Alibaba tasks. Polling a canceled job throws a `FailedException`
and deleted jobs throw a `NotFoundException`. BytePlus and Runway delete a task that
finished in the meantime together with its result, so don't cancel a job whose video
you may still want. Canceling twice isn't a no-op:
Runway throws a `NotFoundException` for tasks that were already canceled or deleted,
which is safe to ignore:

```php
use Aimeos\Prisma\Exceptions\NotFoundException;

try {
    Prisma::video()->using( 'runway', config( 'services.runway' ) )->cancel( $jobId );
} catch( NotFoundException $e ) {
    // already canceled or deleted
}
```

### describe

Describe the content of a video file.

```php
public function describe( Video $video, ?string $lang = null, array $options = [] ) : TextResponse
```

* @param **Video** `$video` Input video object
* @param **string&#124;null** `$lang` ISO language code the description should be generated in
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **TextResponse** Response text

**Supported options:**

* [Alibaba Qwen](https://www.alibabacloud.com/help/en/model-studio/vision-model)
* [Amazon Nova](https://docs.aws.amazon.com/nova/latest/userguide/modalities-video.html)
* [BytePlus Seed](https://docs.byteplus.com/en/docs/ModelArk/1895586)
* [fal](https://fal.ai/models/openrouter/router/video/api) (any OpenRouter video model via the `model` option)
* [Google Gemini](https://ai.google.dev/gemini-api/docs/video-understanding)
* [Meta Muse Spark](https://dev.meta.ai/docs/video-understanding)
* Openrouter

Google Gemini uploads videos larger than 14 MiB to its Files API first (deleted by Gemini after
48 hours) and returns the description when Gemini has processed the video. The provider object
uploads each file object only once, so keep it to describe the same video several times. Waiting
for the processing stops after the `poll_timeout` of the provider configuration (900 seconds by
default, `0` disables the deadline):

```php
$gemini = Prisma::video()->using( 'gemini', ['api_key' => 'xxx'] );

$english = $gemini->describe( $video, 'en' );
$german = $gemini->describe( $video, 'de' ); // reuses the uploaded video
```

OpenRouter sends videos without URL inline, so pass large videos by URL.

### extend

Continue a video according to the prompt.

```php
public function extend( Video $video, string $prompt, array $options = [] ) : FileResponse
```

* @param **Video** `$video` Input video object
* @param **string** `$prompt` Prompt describing the continuation
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **FileResponse** Extended video response

```php
use Aimeos\Prisma\Files\Video;
use Aimeos\Prisma\Prisma;

$source = Video::fromUrl( 'https://example.com/video.mp4', 'video/mp4' );

$video = Prisma::video()
    ->using( 'xai', ['api_key' => 'xxx'] )
    ->ensure( 'extend' )
    ->extend( $source, 'The camera pulls back to reveal the city skyline', [
        'duration' => 6,
    ] );

$url = $video->first()?->url();
```

Most extension jobs are asynchronous and use the same lazy polling behavior as
`imagine()`. Providers ignore options they don't support. `duration` is supported
by all three providers, and xAI interprets it as the duration of the new continuation.
Alibaba passes the source video as reference, so the prompt should describe the continuation. BytePlus also
supports `direction` with `forward` (default) or `backward`. fal uses Veo 3.1 by default,
which continues videos of up to 8 seconds by 7 seconds and doesn't map `duration`; all
options are passed to the endpoint unchanged.

**Supported options:**

* [Alibaba Wan 3.0](https://www.alibabacloud.com/help/en/model-studio/wan3-video-generation-api-reference)
* [BytePlus Seedance](https://docs.byteplus.com/en/docs/ModelArk/2291680)
* [fal Veo 3.1](https://fal.ai/models/fal-ai/veo3.1/extend-video/api) (any fal endpoint via `model()`)
* [xAI Grok Imagine](https://docs.x.ai/developers/model-capabilities/video/extension)

### repaint

Repaint a video according to the prompt.

```php
public function repaint( Video $video, string $prompt, array $media = [], array $options = [] ) : FileResponse
```

* @param **Video** `$video` Input video object
* @param **string** `$prompt` Prompt describing the changes
* @param **array** `$media` Semantic media role `references`
* @param **array&#60;string, mixed&#62;** `$options` Common and provider-specific options
* @return **FileResponse** Repainted video response

```php
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Files\Video;
use Aimeos\Prisma\Prisma;

$source = Video::fromUrl( 'https://example.com/video.mp4', 'video/mp4' );
$reference = Image::fromUrl( 'https://example.com/style.png', 'image/png' );

$video = Prisma::video()
    ->using( 'runway', ['api_key' => 'xxx'] )
    ->ensure( 'repaint' )
    ->repaint( $source, 'Use the colors and clothing from the reference image', [
        'references' => [$reference],
    ] );

$url = $video->first()?->url();
```

Most repaint jobs are asynchronous and use the same lazy polling behavior as
`imagine()`. Unsupported reference types and references beyond provider limits are
omitted silently. Calls using the third argument for options remain supported.

| Provider          | references |
| :---              | :---       |
| Alibaba Wan 3.0   | image, video, audio |
| BytePlus Seedance | image, video, audio |
| fal Kling O3      | image, up to 4 |
| Google Omni       | image |
| Kling Omni        | image, up to 10 |
| Luma Ray          | image keyframes |
| Runway            | image keyframes, up to 5 |
| xAI Grok Imagine  | - |

Luma uses the first reference at frame `0` by default. Multiple Luma references
require `keyframeIndexes`, for example `[0, 48]`. Runway distributes references
across the video by default; normalized positions can be supplied using
`referencePositions`, for example `[0.0, 1.0]`. Kling keeps the original sound of
the video if the `audio` option is `true` and generates new audio otherwise. fal
maps `audio` to `keep_audio` of Kling O3, which keeps the original sound by default.

**Supported options:**

* [Alibaba Wan 3.0](https://www.alibabacloud.com/help/en/model-studio/wan3-video-generation-api-reference)
* [BytePlus Seedance](https://docs.byteplus.com/en/docs/ModelArk/2291680)
* [fal Kling O3](https://fal.ai/models/fal-ai/kling-video/o3/pro/video-to-video/edit/api) (any fal endpoint via `model()`)
* [Google Omni](https://ai.google.dev/gemini-api/docs/omni), using provider name `omni`
* [Kling Omni](https://kling.ai/document-api/api/video/4-0/video-omni)
* [Luma Ray](https://docs.agents.lumalabs.ai/api/resources/generations/methods/create/)
* [Runway](https://docs.dev.runwayml.com/api/)
* [xAI Grok Imagine](https://docs.x.ai/developers/model-capabilities/video/editing)

### resume

Continue polling an asynchronous video job, e.g. in a later queue job.

```php
public function resume( string $jobId ) : FileResponse
```

* @param **string** `$jobId` Job ID returned by `jobId()` of a previous response
* @return **FileResponse** Video response

To poll in a queue job, pass the job ID returned by `jobId()` to the job and call
`resume()` of the same provider created with the same configuration there. Pending
responses can't be serialized because they contain the polling closure, but the job
ID is a short string that stays valid across Prisma updates while jobs are waiting in
the queue:

```php
use Aimeos\Prisma\Prisma;

$video = Prisma::video()
    ->using( 'runway', config( 'services.runway' ) )
    ->ensure( 'resume' )
    ->imagine( 'A paper boat crossing a rain-filled city street' );

PollVideo::dispatch( $video->jobId() )->delay( 10 );
```

Each `imagine()` call starts a new job the provider charges for. Don't submit in code
that is retried automatically, e.g. in a queue job with several `$tries`, and dispatch
or store the job ID right after submitting. `withClientRetry()` repeats submit
requests that failed with a server error too, even if the provider started the job.

Job IDs are trusted input: `resume()` and `cancel()` send requests authenticated with
your API key for any job ID they get, and Adobe, AudioPod, Black Forest Labs, fal,
ModelsLab and Replicate use status paths or URLs as job IDs. Only pass job IDs from your own queue payloads
or database, never from users, e.g. in status requests of the browser. Store the job ID
together with the user who started the job and look it up by your own record ID, so
users can't poll or cancel the jobs of others. `meta()` contains the latest status
response of the provider, so don't return it or `json_encode( $response )` to users
unfiltered.

Laravel queue job polling once per attempt:

```php
use Aimeos\Prisma\Exceptions\FailedException;
use Aimeos\Prisma\Exceptions\ForbiddenException;
use Aimeos\Prisma\Exceptions\NotFoundException;
use Aimeos\Prisma\Exceptions\RateLimitException;
use Aimeos\Prisma\Prisma;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Storage;

class PollVideo implements ShouldQueue
{
    use InteractsWithQueue, Queueable;

    public string $jobId;


    public function __construct( string $jobId )
    {
        $this->jobId = $jobId;
    }


    public function handle() : void
    {
        $video = Prisma::video()
            ->using( 'runway', config( 'services.runway' ) )
            ->resume( $this->jobId );

        try {
            if( !$video->ready() ) {
                $this->release( min( 60, $video->retryAfter() * $this->attempts() ) ); // videos take minutes
                return;
            }

            // result URLs expire, so store the file right away
            Storage::writeStream( 'videos/boat.mp4', $video->stream() );
        } catch( FailedException | ForbiddenException | NotFoundException $e ) {
            $this->fail( $e ); // failed, canceled or expired jobs and files won't succeed
        } catch( RateLimitException $e ) {
            $this->release( $e->retryAfter() ?? $video->retryAfter() );
        }
    }


    public function retryUntil() : \DateTimeInterface
    {
        return now()->addHour();
    }
}
```

Where the configuration comes from is up to the application.

`ready()` performs a single status request and throws a `FailedException` if the
provider reports a failed or canceled job or a finished job has no results, which
retrying won't change. Providers delete jobs and result files after some time, so
resuming an expired job or downloading an expired file throws a `NotFoundException`,
or a `ForbiddenException` for expired signed URLs. A failed job doesn't change any more,
so it isn't polled again: `ready()` and the file accessors throw the same
`FailedException` for every later call instead of reporting a response without files.
Empty and malformed job IDs throw a `BadRequestException` before any request is sent. Rate
limits are temporary: `RateLimitException::retryAfter()` returns the seconds from the
`Retry-After` header of the provider, or NULL if it's not sent. `retryAfter()` of the
response returns the polling interval of the provider in seconds, the seconds of the
`Retry-After` header after a rate limited poll, or zero if the job completed or failed. Other
exceptions like network errors may be temporary too and the queue retries them.
Released and failed attempts count as attempts in Laravel, so limit the total polling
time with `retryUntil()` instead of `$tries`. The provider `poll_timeout` of Alibaba, fal,
Hydracept, Ideogram, ImagineArt and Openrouter starts again with each `resume()` call, so it doesn't
limit the total polling time in the queue.

While a job is pending, `meta()` contains the data of the latest status response,
e.g. `progress` from 0.0 to 1.0 for Runway or a `progress` array with `phase`, `step` and
optional `percent` and `etaSeconds` for Hydracept. That's why `meta()` and `rateLimit()` never
wait for the job, while the other accessors of text responses, e.g. `text()`, `usage()` or `empty()`,
wait until it completes.

`stream()` downloads the file into a temporary stream, which uses a temporary file for
larger downloads instead of memory, and downloads it again on each call. `binary()` and
`base64()` keep the whole file in memory, so prefer `stream()` for videos. The download
is limited to 64 MiB by default; use `$video->first()?->maxSize( $bytes )` for longer
videos or `-1` for no limit. Downloads taking longer than 10 minutes are aborted.

Amazon Bedrock stores the video in the configured `s3_uri` and returns its `s3://`
URL, which Prisma can't download, so `stream()` and `binary()` throw an exception.
Copy the file within S3 instead, e.g. using a Laravel S3 disk for that bucket:

```php
$url = $video->first()?->url(); // s3://bucket/prefix/abc123/output.mp4
Storage::disk( 's3' )->copy( ltrim( (string) parse_url( $url, PHP_URL_PATH ), '/' ), 'videos/boat.mp4' );
```

Bedrock job IDs contain the region, so resume them with the same regional `url`
configuration.

To test queue jobs without requests to the provider, fake pending, failed and ready
jobs as described in [Fake provider](CUSTOM-PROVIDERS.md#fake-provider).

### uncrop

Extend/outpaint a video frame according to the prompt.

```php
public function uncrop( Video $video, string $prompt, float $top, float $right, float $bottom, float $left, array $options = [] ) : FileResponse
```

* @param **Video** `$video` Input video object
* @param **string** `$prompt` Prompt describing the extended scene
* @param **float** `$top` Fraction of the source height to add at the top
* @param **float** `$right` Fraction of the source width to add at the right
* @param **float** `$bottom` Fraction of the source height to add at the bottom
* @param **float** `$left` Fraction of the source width to add at the left
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **FileResponse** Extended video response

```php
use Aimeos\Prisma\Files\Video;
use Aimeos\Prisma\Prisma;

$source = Video::fromUrl( 'https://example.com/video.mp4', 'video/mp4' );

$video = Prisma::video()
    ->using( 'luma', ['api_key' => 'xxx'] )
    ->ensure( 'uncrop' )
    ->uncrop(
        $source,
        'Extend the flower garden naturally beyond the frame',
        0,
        0.25,
        0,
        0.25,
        ['resolution' => '720p']
    );

$url = $video->first()?->url();
```

Each edge value is a fraction of the corresponding source dimension and is
limited to the range from `0` to `1`. Alibaba maps these values to its outpainting
scales. Luma maps them to the source rectangle of a `video_reframe` request. fal
expands all sides greater than zero by the largest of the values, because the Wan VACE
model uses a single expansion ratio.
At least one edge must be greater than zero. Non-finite values are rejected and
unsupported options are ignored.

Alibaba supports `prompt_extend`, `seed`, and `watermark`. Luma supports
`aspectRatio` and `resolution` (`360p`, `540p`, `720p`, or `1080p`); availability
of 1080p reframing depends on the Luma account.

**Supported options:**

* [Alibaba Wan video outpainting](https://www.alibabacloud.com/help/en/model-studio/legacy-wanx-vace-api-reference)
* [fal Wan VACE outpainting](https://fal.ai/models/fal-ai/wan-vace-14b/outpainting/api) (any fal endpoint via `model()`)
* [Luma Ray video reframing](https://docs.agents.lumalabs.ai/api/resources/generations/methods/create/)

### upscale

Scale up a video.

```php
public function upscale( Video $video, int $factor, array $options = [] ) : FileResponse
```

* @param **Video** `$video` Input video object
* @param **int** `$factor` Upscaling factor between 2 and the maximum value supported by the provider
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **FileResponse** Upscaled video response

```php
use Aimeos\Prisma\Files\Video;
use Aimeos\Prisma\Prisma;

$source = Video::fromUrl( 'https://example.com/video.mp4', 'video/mp4' );

$video = Prisma::video()
    ->using( 'runway', ['api_key' => 'xxx'] )
    ->ensure( 'upscale' )
    ->upscale( $source, 4, [
        'resolution' => '4k',
        'flavor' => 'natural',
    ] );

$url = $video->first()?->url();
```

Runway maps factors of four or more to `4k` and lower factors to `2k`. Set
`resolution` to `720p`, `1k`, `2k`, or `4k` to select the exact output tier.
Other supported options are `creativity`, `sharpen`, and `smartGrain` (integers
from 0 to 100), `flavor` (`natural` or `vivid`), and `fpsBoost` (boolean).
Unsupported values and options are ignored. fal uses SeedVR2 with factors up to
10 by default and passes all options to the endpoint unchanged. Upscaling is
asynchronous and uses the same lazy polling behavior as other video operations.

**Supported options:**

* [fal SeedVR2](https://fal.ai/models/fal-ai/seedvr/upscale/video/api) (any fal endpoint via `model()`)
* [Runway Magnific Video Upscaler](https://dev.runwayml.com/endpoints/video_upscale?modelId=magnific_video_upscaler_creative)

### Pixel Router

Use a live key for paid image or video jobs. Save the job ID before waiting.
Call `resume($jobId)` with the same configuration after an interruption.

```php
$provider = \Aimeos\Prisma\Prisma::image()->using('pixelrouter', [
    'api_key' => getenv('PIXELROUTER_API_KEY'), 'max_cost' => 0.10,
]);
$result = $provider->ensure('imagine')->imagine('An alpine lake', [], ['aspect_ratio' => '16:9']);
$jobId = $result->jobId();
$url = $result->first()?->url();
```

The default model is `auto`. Use `model()` for an explicit ID. Image references and
video `start` and `end` frames require HTTPS image URLs. For `Prisma::video()`,
pass `duration` in seconds. The default USD cap is 0.10 for images and 0.80
for videos. Save signed outputs promptly. Polling defaults to 1800 seconds for images and 5520 for videos, including time to retrieve the final receipt.

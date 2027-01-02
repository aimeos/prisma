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
    <li><a href="#provider-settings">Provider settings</a><span>: Azure, fal and Hydracept configuration</span></li>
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
    <li><a href="#errors">Errors</a><span>: Exceptions by HTTP status</span></li>
    <li><a href="#asynchronous-jobs">Asynchronous jobs</a><span>: Polling, queue jobs, canceling and errors</span></li>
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
    <li><a href="#erase-1">erase</a><span>: Erase parts of the video</span></li>
    <li><a href="#extend">extend</a><span>: Continue a video according to the prompt</span></li>
    <li><a href="#imagine-1">imagine</a><span>: Generate a video from text and optional media</span></li>
    <li><a href="#isolate-1">isolate</a><span>: Remove the video background</span></li>
    <li><a href="#relocate-1">relocate</a><span>: Place the foreground object on a new background</span></li>
    <li><a href="#repaint-1">repaint</a><span>: Repaint a video according to the prompt</span></li>
    <li><a href="#resume-2">resume</a><span>: Continue polling a video job in another process</span></li>
    <li><a href="#uncrop-1">uncrop</a><span>: Extend/outpaint the video frame</span></li>
    <li><a href="#upscale-1">upscale</a><span>: Scale up a video</span></li>
</ul>
<div class="method-header"><a href="CUSTOM-PROVIDERS">Custom providers</a></div>
</nav>

## Supported providers

- [Adobe Firefly](https://developer.adobe.com/firefly-services/docs/firefly-api/)
- [AI API (aiapi.network)](https://docs.aiapi.network)
- [Alibaba](https://www.alibabacloud.com/help/en/model-studio/model-api-reference/)
- [Anthropic](https://docs.anthropic.com/en/api)
- [API4AI](https://api4.ai/docs/bg-removal)
- [AudioPod AI](https://audiopod.ai/)
- [Azure](https://learn.microsoft.com/en-us/azure/ai-services/)
- [Bedrock (AWS)](https://docs.aws.amazon.com/bedrock/)
- [Black Forest Labs](https://docs.bfl.ai/quick_start/introduction)
- [Bria](https://docs.bria.ai/)
- [BytePlus ModelArk](https://docs.byteplus.com/en/docs/ModelArk)
- [Clipdrop](https://clipdrop.co/apis)
- [Cohere](https://docs.cohere.com/docs/the-cohere-platform)
- [DeepL](https://developers.deepl.com/docs)
- [Deepgram](https://deepgram.com/)
- [Deepseek](https://api-docs.deepseek.com/)
- [ElevenLabs](https://elevenlabs.io/docs/overview/intro)
- [fal](https://fal.ai/docs)
- [Google Gemini](https://ai.google.dev/gemini-api/docs)
- [Google Translate](https://cloud.google.com/translate/docs/reference/rest/v2/translate)
- [Google VertexAI](https://cloud.google.com/vertex-ai/generative-ai/docs)
- [Groq](https://groq.com/)
- [Hydracept](https://hydracept.com/)
- [Ideogram](https://ideogram.ai/api)
- [ImagineArt](https://platform.imagine.art/docs)
- [Kimi](https://platform.kimi.ai/docs/overview)
- [Kling](https://kling.ai/document-api/)
- [Luma](https://docs.agents.lumalabs.ai/)
- [MartLLM](https://martllm.com/docs/media)
- [Meta Model API](https://dev.meta.ai/docs/overview)
- [MiniMax](https://platform.minimax.io/docs/)
- [Mistral](https://docs.mistral.ai/api)
- [ModelsLab](https://docs.modelslab.com/)
- [Murf](https://murf.ai/api)
- [Ollama](https://ollama.com/)
- [OpenAI](https://openai.com/api/)
- [OpenRouter](https://openrouter.ai/docs/quickstart)
- [Perplexity](https://docs.perplexity.ai/)
- [Photoroom](https://docs.photoroom.com/)
- [PixelDojo](https://pixeldojo.ai/api)
- [Pixel Router](https://pixelrouter.ai/docs)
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
| **OpenRouter**        |        | -       | -     | -       | yes      |        | -       | yes   | -          | yes        |
| **Z.AI**              |        | -       | -     | -       | -        |        | -       | -     | -          | yes        |

### Image

|                       | background | cancel | describe | detext | erase | imagine | inpaint | isolate | recognize | relocate | repaint | resume | uncrop | upscale | vectorize |
| :---                  | :---:      | :---:  | :---:    | :---:  | :---: | :---:   | :---:   | :---:   | :---:     | :---:    | :---:   | :---:  | :---:  | :---:   | :---:     |
| **Adobe Firefly**     | beta       | beta   | -        | -      | -     | beta    | beta    | -       | -         | beta     | beta    | beta   | beta   | beta    | -         |
| **Alibaba**           | -          |        | -        | -      | -     | yes     | -       | -       | -         | -        | -       |        | -      | -       | yes       |
| **API4AI**            | -          |        | -        | -      | -     | -       | -       | beta    | -         | beta     | -       |        | -      | -       | -         |
| **Azure**             | -          |        | -        | -      | -     | beta    | -       | -       | beta      | -        | beta    |        | -      | -       | -         |
| **Bedrock**           | -          |        | -        | -      | -     | yes     | yes     | yes     | -         | -        | -       |        | -      | -       | yes       |
| **Black Forest Labs** | -          | -      | -        | -      | -     | beta    | beta    | -       | -         | -        | beta    | beta   | beta   | -       | -         |
| **Bria**              | beta       | -      | -        | -      | beta  | beta    | beta    | beta    | -         | beta     | beta    | beta   | beta   | beta    | -         |
| **Clipdrop**          | yes        |        | -        | yes    | yes   | yes     | -       | yes     | -         | -        | -       |        | yes    | yes     | -         |
| **Cohere**            | -          |        | -        | -      | -     | -       | -       | -       | -         | -        | -       |        | -      | -       | yes       |
| **fal**               | beta       | beta   | beta     | beta   | beta  | beta    | beta    | beta    | beta      | beta     | beta    | beta   | beta   | beta    | -         |
| **Google Gemini**     | -          |        | yes      | -      | -     | yes     | -       | -       | -         | -        | yes     |        | -      | -       | -         |
| **Groq**              | -          |        | yes      | -      | -     | -       | -       | -       | -         | -        | -       |        | -      | -       | -         |
| **Hydracept**         | -          | yes    | -        | -      | -     | yes     | -       | -       | -         | -        | -       | beta   | -      | -       | -         |
| **Ideogram**          | yes        | -      | yes      | yes    | yes   | yes     | yes     | yes     | -         | -        | yes     | yes    | -      | yes     | -         |
| **ImagineArt**        | -          |        | -        | -      | -     | beta    | -       | -       | -         | -        | -       | beta   | -      | -       | -         |
| **MartLLM**           | -          | -      | -        | -      | -     | beta    | -       | -       | -         | -        | -       | -      | -      | -       | -         |
| **Meta**              | -          |        | -        | -      | -     | beta    | -       | -       | -         | -        | beta    |        | -      | -       | -         |
| **Mistral**           | -          |        | -        | -      | -     | -       | -       | -       | yes       | -        | -       |        | -      | -       | -         |
| **ModelsLab**         | -          | -      | -        | -      | -     | beta    | -       | -       | -         | -        | -       | beta   | -      | -       | -         |
| **OpenAI**            | -          |        | yes      | -      | -     | yes     | yes     | -       | -         | -        | -       |        | -      | -       | -         |
| **OpenRouter**        | -          |        | yes      | -      | -     | yes     | -       | -       | yes       | -        | yes     |        | -      | -       | yes       |
| **Photoroom**         | yes        |        | -        | yes    | -     | yes     | -       | yes     | -         | yes      | yes     |        | -      | beta    | -         |
| **PixelDojo**         | -          | -      | -        | -      | -     | beta    | -       | -       | -         | -        | -       | beta   | -      | -       | -         |
| **Pixel Router**      | -          | -      | -        | -      | -     | beta    | -       | -       | -         | -        | -       | beta   | -      | -       | -         |
| **Recraft**           | yes        |        | -        | -      | yes   | yes     | yes     | yes     | -         | -        | yes     |        | yes    | yes     | -         |
| **Replicate**         | -          | beta   | -        | -      | -     | beta    | -       | -       | -         | -        | -       | beta   | -      | -       | -         |
| **VoyageAI**          | -          |        | -        | -      | -     | -       | -       | -       | -         | -        | -       |        | -      | -       | yes       |
| **xAI**               | -          |        | -        | -      | -     | beta    | -       | -       | -         | -        | beta    |        | -      | -       | -         |
| **Z.AI**              | -          |        | -        | -      | -     | yes     | -       | -       | -         | -        | -       |        | -      | -       | -         |

### Text

|                       | stream | decide | structure | translate | vectorize | write | citations | custom tools | provider tools | system prompt | thinking budget |
| :---                  | :---: | :---:  | :---:      | :---:     | :---:     | :---: | :---:     | :---:        | :---:          | :---:         | :---:           |
| **AI API**            | beta  |        | beta       |           | beta      | beta  | -         | beta         |                | beta          | beta            |
| **Alibaba**           | yes   |        | yes        |           | yes       | yes   | -         | yes          | yes            | yes           | yes             |
| **Anthropic**         | yes   |        | yes        |           | -         | yes   | yes       | yes          | yes            | yes           | yes             |
| **Azure**             | beta  |        | beta       | beta      | beta      | beta  | -         | beta         |                | beta          | beta            |
| **Bedrock**           | yes   |        | yes        |           | yes       | yes   | -         | yes          |                | yes           | yes             |
| **Cohere**            | yes   |        | yes        |           | yes       | yes   | -         | yes          |                | yes           | -               |
| **DeepL**             |       |        |            | yes       |           |       |           |              |                |               |                 |
| **Deepseek**          | yes   |        | yes        |           | -         | yes   | -         | yes          |                | yes           | yes             |
| **fal**               | beta  |        | beta       | beta      | beta      | beta  | -         | beta         |                | beta          | beta            |
| **Google Gemini**     | yes   |        | yes        |           | yes       | yes   | yes       | yes          | yes            | yes           | yes             |
| **Google Translate**  |       |        |            | yes       |           |       |           |              |                |               |                 |
| **Google VertexAI**   | beta  |        | beta       |           | beta      | beta  | beta      | beta         | beta           | beta          | beta            |
| **Groq**              | yes   |        | yes        |           | -         | yes   | -         | yes          |                | yes           | yes             |
| **Kimi**              | yes   |        | yes        |           | -         | yes   | -         | yes          |                | yes           | yes             |
| **Meta**              | beta  |        | beta       |           | -         | beta  | beta      | beta         | beta           | beta          | beta            |
| **Mistral**           | yes   |        | yes        |           | yes       | yes   | -         | yes          | yes            | yes           | yes             |
| **Ollama**            | beta  |        | beta       |           | beta      | beta  | -         | beta         |                | beta          | beta            |
| **OpenAI**            | yes   |        | yes        |           | yes       | yes   | yes       | yes          | yes            | yes           | yes             |
| **OpenRouter**        | yes   |        | yes        |           | -         | yes   | -         | yes          | yes            | yes           | yes             |
| **Perplexity**        | beta  |        | beta       |           | -         | beta  | beta      | beta         | beta           | beta          | beta            |
| **Requesty**          | yes   |        | yes        |           | yes       | yes   | -         | yes          |                | yes           | yes             |
| **TypeSafe**          |       | beta   |            |           |           |       |           |              |                |               |                 |
| **xAI**               | beta  |        | beta       |           | -         | beta  | beta      | beta         | beta           | beta          | beta            |
| **Z.AI**              | yes   |        | -          |           | -         | yes   | -         | yes          | yes            | yes           | yes             |

Thinking-budget entries indicate request mapping in Prisma. The selected model
must accept the mapped token budget or effort level; see [withThinkingBudget](#withthinkingbudget).

### Video

|                       | cancel | describe | erase | extend | imagine | isolate | relocate | repaint | resume | uncrop | upscale |
| :---                  | :---:  | :---:    | :---: | :---:  | :---:   | :---:   | :---:    | :---:   | :---:  | :---:  | :---:   |
| **Alibaba**           | beta   | yes      | -     | beta   | beta    | -       | -        | beta    | beta   | beta   | -       |
| **Bedrock**           | -      | beta     | -     | -      | beta    | -       | -        | -       | beta   | -      | -       |
| **Bria**              | -      | -        | beta  | -      | -       | beta    | beta     | -       | beta   | -      | beta    |
| **BytePlus**          | beta   | beta     | -     | beta   | beta    | -       | -        | beta    | beta   | -      | -       |
| **fal**               | beta   | beta     | -     | beta   | beta    | -       | -        | beta    | beta   | beta   | beta    |
| **Google Gemini**     |        | yes      | -     | -      | -       | -       | -        | -       |        | -      | -       |
| **Google Omni**       |        | -        | -     | -      | beta    | -       | -        | beta    |        | -      | -       |
| **Hydracept**         | yes    | -        | -     | -      | yes     | -       | -        | -       | yes    | -      | -       |
| **ImagineArt**        | -      | -        | -     | -      | beta    | -       | -        | -       | beta   | -      | -       |
| **Kling**             | -      | -        | -     | -      | beta    | -       | -        | beta    | beta   | -      | -       |
| **Luma**              | -      | -        | -     | -      | beta    | -       | -        | beta    | beta   | beta   | -       |
| **MartLLM**           | beta   | -        | -     | -      | beta    | -       | -        | -       | beta   | -      | -       |
| **Meta**              |        | beta     | -     | -      | -       | -       | -        | -       |        | -      | -       |
| **MiniMax**           | -      | -        | -     | -      | beta    | -       | -        | -       | beta   | -      | -       |
| **OpenRouter**        | -      | yes      | -     | -      | beta    | -       | -        | -       | beta   | -      | -       |
| **PixelDojo**         | -      | -        | -     | -      | beta    | -       | -        | -       | beta   | -      | -       |
| **Pixel Router**      | -      | -        | -     | -      | beta    | -       | -        | -       | beta   | -      | -       |
| **Runway**            | beta   | -        | -     | -      | beta    | -       | -        | beta    | beta   | -      | beta    |
| **xAI**               | -      | -        | -     | beta   | beta    | -       | -        | beta    | beta   | -      | -       |

## Installation

```
composer req aimeos/prisma
```

## API usage

Basic usage:

```php
use Aimeos\Prisma\Prisma;

$image = Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'] )
    ->model( '<modelname>' ) // if model can be selected
    ->ensure( 'imagine' ) // make sure interface is implemented
    ->imagine( 'a grumpy cat' )
    ->binary();

$texts = Prisma::text()
    ->using( 'deepl', ['api_key' => 'xxx'] )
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

### Provider settings

**AI API** and **Requesty** accept the address and name of your application as `site`, which are
sent as `HTTP-Referer` and `X-Title` headers:

```php
Prisma::text()->using( 'aiapinetwork', [
    'api_key' => 'xxx',
    'site' => ['http_referer' => 'https://app.example.com', 'x_title' => 'My app'],
] );
```

**Azure** uses the regional endpoint `https://{region}.api.cognitive.microsoft.com` of the
`region` in the configuration (default: `eastus`) for speech and vision. Pass the endpoint of
your resource as `url` instead if required (for `translate()`, see [translate](#translate)). The MAI
image models for `imagine()` and `repaint()` require the `https://<resource>.services.ai.azure.com`
endpoint of your Foundry resource as `url` and the deployment name by `model()`:

```php
Prisma::audio()->using( 'azure', [
    'api_key' => 'xxx',
    'url' => 'https://myres.cognitiveservices.azure.com',
] );

Prisma::image()->using( 'azure', [
    'api_key' => 'xxx',
    'url' => 'https://myres.services.ai.azure.com',
] )->model( 'my-mai-deployment' );
```

**fal** hosts hundreds of models, so each method uses a default endpoint and `model()` selects
another one. Prisma maps the prompt and media only and passes all options unchanged, so use the
input fields documented on the model page. Files without URL larger than 5 MiB are uploaded to
the fal storage once per file object. Behind a gateway, `url` replaces the queue host
(`https://queue.fal.run`), `rest_url` the storage host (`https://rest.fal.ai`) and `run_url` the
host of the text models (`https://fal.run`):

```php
Prisma::image()
    ->using( 'fal', ['api_key' => 'xxx'] )
    ->model( 'fal-ai/nano-banana-pro' )
    ->imagine( 'A watercolor lighthouse at dusk', [], ['aspect_ratio' => '16:9'] );
```

**Hydracept** jobs belong to the `project_id` in the configuration. The `billingMode`,
`credentialSource`, `executionPreference` and `maximumCharge` options control billing and
execution, so don't pass end-user input to them unfiltered:

```php
Prisma::image()->using( 'hydracept', [
    'api_key' => 'xxx',
    'project_id' => 'proj-1',
] );
```

### ensure

Ensures that the provider has implemented the method.

```php
public function ensure( string $method ) : self
```

* @param **string** `$method` Method name
* @return **self** Provider interface
* @throws \Aimeos\Prisma\Exceptions\NotImplementedException

**Example:**

```php
Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'] )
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
Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'] )
    ->has( 'imagine' );
```

### model

Select the model by name; ignored if the provider has only one model.

```php
public function model( ?string $model ) : self
```

* @param **string&#124;null** `$model` Model name
* @return **self** Provider interface

**Example:**

```php
Prisma::image()
    ->using( 'openai', ['api_key' => 'xxx'] )
    ->model( 'gpt-image-1' );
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
Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'] )
    ->withClientOptions( ['timeout' => 120] );
```

Redirects of API requests aren't followed, so API keys are never sent to other hosts. If your gateway
redirects requests, set its final URL as `url` or allow redirects with `['allow_redirects' => true]`.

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
Prisma::text()
    ->using( '<provider>', ['api_key' => 'xxx'] )
    ->withClientRetry( 3, 200 );

// Exponential backoff
Prisma::text()
    ->using( '<provider>', ['api_key' => 'xxx'] )
    ->withClientRetry( 3, fn( $attempt, $response ) => 100 * pow( 2, $attempt ) );

// Custom retry condition
Prisma::text()
    ->using( '<provider>', ['api_key' => 'xxx'] )
    ->withClientRetry( 3, 100, fn( $response, $attempt ) => $response->getStatusCode() === 429 );
```

### withInternalHosts

Allow requests to hosts resolving to internal IP addresses.

```php
public function withInternalHosts( bool $allow = true ) : self
```

* @param **bool** `$allow` TRUE to allow internal hosts and proxies, FALSE to allow public hosts only
* @return **self** Provider interface

By default, requests are only sent to public IP addresses, so users who can change the `url`
or other provider settings can't reach localhost, private networks or cloud metadata services.
Allow internal hosts for local endpoints like Ollama, LM Studio or vLLM, gateways in your own
network or requests through a proxy, but only if untrusted users can't change the provider settings.

* Every request, redirect and retry is pinned to the checked address, so DNS rebinding can't bypass the check
* Requests through a proxy are rejected otherwise, because the proxy resolves the host itself
* Handlers set by `withClientHandler()` must be Guzzle's `CurlHandler`, `CurlMultiHandler` or `StreamHandler`
* Returned files are downloaded with the same setting and handler, but without client options like the API key

**Example:**

```php
Prisma::text()
    ->using( 'ollama', ['url' => 'http://localhost:11434'] )
    ->withInternalHosts();
```

### withMaxResponseSize

Set the maximum number of bytes read for a single provider response.

Applies to JSON and SSE responses and to files returned directly, e.g. generated speech (default
64 MiB) per HTTP request, so each tool-loop turn has its own limit. Raise it for long audio or several
large images because rejected responses may be billed already. File downloads are limited by `$file->maxSize( $bytes )` instead (`-1` for no limit).

```php
public function withMaxResponseSize( int $bytes ) : self
```

* @param **int** `$bytes` Maximum bytes per response (minimum 1)
* @return **self** Provider interface

**Example:**

```php
Prisma::text()
    ->using( '<provider>', ['api_key' => 'xxx'] )
    ->withMaxResponseSize( 16 * 1024 * 1024 ); // cap responses at 16 MB
```

### withSystemPrompt

Add a system prompt for the LLM. Providers without system prompt support ignore it.

```php
public function withSystemPrompt( ?string $prompt ) : self
```

* @param **string&#124;null** `$prompt` System prompt
* @return **self** Provider interface

**Example:**

```php
Prisma::text()
    ->using( '<provider>', ['api_key' => 'xxx'] )
    ->withSystemPrompt( 'You are a friendly travel guide' );
```

### withMessages

Add prior conversation turns sent before the current prompt, so the model has
context from earlier exchanges in a multi-turn chat.

Each entry has a `role` (`user` or `assistant`) and a string `content`. User turns can add
`files` with `File` objects if the provider supports them: images for vision models, also PDFs
for Anthropic, audio and video for OpenRouter, and audio, video and PDFs for Google Gemini/VertexAI.
The prompt of `write()`, `stream()` or `structure()` is appended as the last user turn; use
[withSystemPrompt](#withsystemprompt) for system context.

```php
public function withMessages( array $messages ) : self
```

* @param **array** `$messages` Conversation turns (`['role' => 'user'|'assistant', 'content' => '…', 'files' => []]`)
* @return **self** Provider interface

**Example:**

```php
Prisma::text()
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
Prisma::text()
    ->using( '<provider>', ['api_key' => 'xxx'] )
    ->withMaxTokens( 4096 )
    ->write( 'Tell me a story' );
```

### withReasoning

Enable reasoning or pass `false` to minimize it: AI API, Google Gemini and Ollama disable thinking,
OpenRouter excludes reasoning, OpenAI, Meta and Perplexity use minimal effort and Mistral Small,
Medium and Magistral no reasoning. It wins over the thinking budget. Providers without a reasoning
control ignore it; options passed to `write()`, `stream()` or `structure()` take precedence.

```php
public function withReasoning( bool $enabled = true ) : self
```

**Example:**

```php
$response = Prisma::text()
    ->using( '<provider>', ['api_key' => 'xxx'] )
    ->withReasoning( false )
    ->write( 'Answer briefly' );
```

### withThinkingBudget

Set the thinking budget in tokens for models with extended thinking. Anthropic, OpenAI,
Google Gemini and Bedrock use the token count, other OpenAI-compatible providers an effort
level (&#8804; 1024 low, &#8804; 8192 medium, above high; Kimi and Mistral 5: low/high/max;
Mistral Small, Medium and Magistral: none/high/high). Mistral ignores it for models without
adjustable reasoning and when provider tools are used. Effort levels passed as option take precedence.

```php
public function withThinkingBudget( ?int $budget ) : self
```

* @param **int&#124;null** `$budget` Thinking budget in tokens
* @return **self** Provider interface

**Example:**

```php
$response = Prisma::text()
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
$mime = $response->mimeType(); // mime type of the first file, waits for async requests
$text = $response->description(); // file description if returned by provider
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
$source = $file->source(); // file URL or the content as base64 data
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

`meta()` also works like an array, so provider-specific keys remain available:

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

The accessors normalize the token keys of all providers (e.g. `input_tokens`, `prompt_tokens`
and `promptTokenCount` map to `promptTokens()`) and return NULL if a provider doesn't report
the value. Raw keys are available like for `meta()`:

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

### Errors

A failed request throws an exception typed by its HTTP status, e.g. `RateLimitException`
for 429 or `OverloadedException` for 502, 503, 504 and 529, and `getCode()` returns the
status itself, so a caller running its own retries can tell a 500 from other failures.

### Asynchronous jobs

Most video jobs and some audio and image jobs run asynchronously. Their responses wait lazily:

* `first()`, `files()`, `binary()`, `stream()` and iterating the response poll until the job is finished
* `ready()` sends a single status request and returns TRUE once the files are available
* `meta()` and `rateLimit()` never wait; while pending, `meta()` contains the latest status response, e.g. `progress` from 0.0 to 1.0 for Runway
* `retryAfter()` returns the polling interval in seconds, the `Retry-After` seconds after a rate limited poll, or zero if the job is finished

Rate limited polls don't abort waiting unless the `Retry-After` time exceeds the deadline.
Alibaba, fal, Google Gemini (file processing), Hydracept, Ideogram, ImagineArt and OpenRouter
stop waiting after 900 seconds by default; MartLLM after 3600 seconds for videos; PixelDojo and
Pixel Router after 1800 seconds for images and 5520 seconds for videos. Set `poll_timeout` in the
provider configuration to another number of seconds or `0` for no deadline:

```php
Prisma::video()->using( 'fal', ['api_key' => 'xxx', 'poll_timeout' => 300] );
```

**Queue jobs:**

Pending responses can't be serialized, so pass the short `jobId()` string to the queue job and
call `resume()` of the same provider with the same configuration there. Job IDs stay valid
across Prisma updates. Responses that are ready immediately return NULL for `jobId()`.

```php
$video = Prisma::video()
    ->using( 'runway', config( 'services.runway' ) )
    ->ensure( 'resume' )
    ->imagine( 'A paper boat crossing a rain-filled city street' );

PollVideo::dispatch( $video->jobId() )->delay( 10 );
```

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

* Released and failed attempts count as attempts in Laravel, so limit the polling time with `retryUntil()` instead of `$tries`; `poll_timeout` restarts with each `resume()` call
* Each submit starts a new job you pay for, so don't submit in code that is retried automatically and store the job ID right away; `withClientRetry()` also repeats submits that failed with server errors

**Security:**

Job IDs are trusted input: `resume()` and `cancel()` send requests with your API key for any job ID,
and Adobe, AudioPod, Black Forest Labs, fal, ModelsLab and Replicate use URLs or paths as job IDs.
Never accept job IDs from users. Store them together with the user who started the job and look
them up by your own record ID. `meta()` contains the raw status response, so don't return it or
`json_encode( $response )` to users unfiltered.

**Errors:**

* `FailedException`: The job failed, was canceled or finished without results; later calls throw it again without polling
* `NotFoundException`: The job or result file expired or was deleted (`ForbiddenException` for expired signed URLs)
* `BadRequestException`: Empty or malformed job ID or a job that can't be canceled, e.g. a running Alibaba task
* `RateLimitException`: Temporary; `retryAfter()` returns the `Retry-After` seconds or NULL

Other exceptions like network errors may be temporary too.

**Canceling:**

`cancel()` stops a pending job if the provider supports it. BytePlus and Runway delete tasks that
finished in the meantime together with their result. Canceling twice throws a `NotFoundException`
for Adobe and Runway, which is safe to ignore:

```php
use Aimeos\Prisma\Exceptions\NotFoundException;

try {
    Prisma::video()->using( 'runway', config( 'services.runway' ) )->cancel( $jobId );
} catch( NotFoundException $e ) {
    // already canceled or deleted
}
```

**Downloads:**

`stream()` downloads the file into a temporary stream on each call, while `binary()` and `base64()`
keep the whole file in memory, so prefer `stream()` for videos. Downloads are limited to 64 MiB
(change with `$response->first()?->maxSize( $bytes )`, `-1` for no limit) and 10 minutes.

MartLLM videos are downloaded into temporary streams as soon as the job is done. For them, `stream()`
returns the same stream on each call, so rewind it before reading it again. The `ready()` call which
finds the job done waits for the downloads, so give queue jobs enough time, e.g. 10 minutes per video.
Don't serialize the finished response because that loads the videos into memory. Store the videos or
the job ID instead.

To test queue jobs without provider requests, use the [Fake provider](CUSTOM-PROVIDERS.md#fake-provider).
For `fromAsync()` in custom providers, see the [migration note](CUSTOM-PROVIDERS.md#async-operations).

## Schemas

Schemas describe tool arguments and the result of `structure()`.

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

Each branch is adapted to the provider like any other schema. There's no `oneOf` type.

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

`Schema::ref( 'Address' )` resolves to `#/$defs/Address`; values starting with `#` are used
as-is. Definitions are adapted to the provider like inline schemas: objects are closed for
OpenAI, Anthropic and Cohere, and providers without native schema support (e.g. Bedrock)
get them in the prompt.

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
] ), fn( $args ) => file_get_contents( 'https://api.example.com/search?q=' . urlencode( $args['query'] ) ) );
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

*Note: Tool handlers can return any value. Strings are passed as-is, all other types are JSON-encoded.*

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
fal, Meta, OpenRouter, Requesty and Z.AI only send `AUTO`; Groq and xAI omit `NONE`. Cohere's
reasoning models (e.g. the default `command-a-plus-05-2026`) reject `REQUIRED` and `NONE`, so use
a non-reasoning model like `command-a-03-2025` for them. Newer Anthropic models (e.g. the default
`claude-opus-5-5`) reject `REQUIRED` too, so tell them to use the tool in the prompt instead. The
same applies to some models of AI API.

**Limiting tool calls:**

```php
$tool = Tools::make( ... )->max( 3 ); // This specific tool can only be called 3 times per request
$tool->limit(); // 3
```

The limit applies to each `write()`, `stream()` or `structure()` call. Every executed call counts,
including failed ones, and further calls return an error to the model.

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
| `web_search` | Alibaba, Anthropic, Google Gemini, Google VertexAI, Meta, Mistral, OpenAI, OpenRouter, Perplexity, xAI, Z.AI |
| `web_search_premium` | Mistral |
| `code_execution` | Anthropic, Google Gemini, Google VertexAI, Mistral, OpenAI, xAI |
| `web_fetch` | Anthropic, Google Gemini, Google VertexAI |
| `file_search` | OpenAI |
| `image_generation` | Mistral |
| `document_library` | Mistral |

Tools and options not supported by the chosen provider are silently ignored, e.g. Bedrock, Cohere and Deepseek ignore all provider tools.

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

**Normalized options** (translated automatically per provider):

| Option | Description | Supported by |
| :--- | :--- | :--- |
| `allowed_domains` | Only include results from these domains | Anthropic, OpenAI, OpenRouter |
| `blocked_domains` | Exclude results from these domains | Anthropic, OpenRouter, xAI |
| `search_context_size` | Search depth: `"low"`, `"medium"`, `"high"` | Meta, OpenAI, xAI |
| `user_location` | User location object for localized results | Anthropic, Meta, OpenAI |

**Provider-specific options:**

| Option | Provider | Tool | Description |
| :--- | :--- | :--- | :--- |
| `->max( N )` | Anthropic | web_search, web_fetch, code_execution | Maps the tool call limit to `max_uses`; `with()` does not pass this option through |
| `search_engine` | OpenRouter | web_search | `"auto"`, `"native"`, `"exa"` |
| `container` | OpenAI | code_execution | Container config (`['type' => 'auto']`) |
| `vector_store_ids` | OpenAI | file_search | Vector store IDs to search |
| `max_num_results` | OpenAI | file_search | Max results returned |
| `library_ids` | Mistral | document_library | Document library IDs |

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

Mark tools without side effects, e.g. read-only tools, as concurrent so they can run in parallel if the concurrency strategy supports it:

```php
$schema = Schema::for( 'tool' );

$search = Tools::make( 'search', 'Search the web', $schema, fn( $args ) => '...' )->concurrent();
$weather = Tools::make( 'weather', 'Get weather', $schema, fn( $args ) => '...' )->concurrent();
$save = Tools::make( 'save', 'Save to database', $schema, fn( $args ) => '...' ); // sequential (default)
// ->concurrent( false ) makes a tool sequential again
```

When the LLM calls multiple tools in a single step, all runnable calls are handed
to the configured concurrency strategy in the model's call order. A custom
strategy is responsible for checking `$step->tool()->isConcurrent()` and keeping
other tools sequential.

**Concurrency strategy:**

The default `Sequential` strategy runs all steps one after another. To run concurrent tools in parallel,
implement the `Concurrency` interface (e.g. using async I/O or thread pools) and pass it to `withConcurrency()`:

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

$response = Prisma::text()
    ->using( 'openai', ['api_key' => 'xxx'] )
    ->withConcurrency( new CustomConcurrency() )
    ->withTools( [$search, $weather] )
    ->write( 'Search and get weather for Berlin' );
```

This example executes sequentially. Each `$steps` entry is a `Step` object with
`tool()`, `arguments()`, `id()`, `name()`, and `result()`. Complete the supplied
objects with `$step->complete()`; the tool loop reads those same instances.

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

See [Asynchronous jobs](#asynchronous-jobs) for errors and ownership checks.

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
* OpenRouter

Google Gemini uploads audio files larger than 14 MiB to its Files API (deleted after 48 hours)
and waits until they are processed. Each file object is uploaded once per provider object, so
reuse the provider to describe the same audio several times.

### resume

Continue polling an asynchronous audio job, e.g. in a later queue job.

```php
public function resume( string $jobId ) : FileResponse|TextResponse
```

* @param **string** `$jobId` Job ID returned by `jobId()` of a previous response
* @return **FileResponse|TextResponse** Audio response, a text response for transcriptions

**Supported providers:**

* AudioPod: Only for `demix()`, `denoise()`, `revoice()`, `speak()` and `transcribe()`; the job ID is the status path
* Bria: The job ID is the Bria request ID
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

See [Asynchronous jobs](#asynchronous-jobs) for a complete queue job example.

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
* OpenRouter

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
* OpenRouter
* [Z.AI](https://docs.z.ai/api-reference/audio/audio-transcriptions)

**Provider notes:**

* AudioPod (also demix and denoise), Deepgram, ElevenLabs, Groq, Mistral: `fromUrl()` audio is fetched by the provider, so it sees the URL including signed tokens and can't reach internal hosts
* Deepgram: only HTTPS URLs are passed on, files using `withInternalHosts()` or `withClientHandler()` are uploaded
* Azure: see [Provider settings](#provider-settings) for endpoints
* Meta: mono 16-bit PCM WAV at 16 or 24 kHz, up to 10 minutes; `$lang` is mapped to the `languageBias` name
* OpenAI: `gpt-transcribe` returns no timestamped segments; use Groq or OpenRouter (segments), Deepgram (sentences) or ElevenLabs (words) for timestamps
* Z.AI: mono input files only

## Image API

Most methods require an image object as input which contains a reference to the image that
should be processed. This object can be created by:

```php
use Aimeos\Prisma\Files\Image;

$image = Image::fromUrl( 'https://example.com/image.png', 'image/png' );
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

Providers can't fetch files using `withInternalHosts()` or `withClientHandler()` themselves, so their
content is sent instead of the URL if the provider supports inline files. Result files keep their URL
even if these methods have been called on the provider. If a result file is on an internal host, call
`withInternalHosts()` on that file before passing it to another provider.

The optional third argument of `fromUrl()`, `bool $strict = true`, does the same if `false`.

*Note: Prefer `fromUrl()` if possible, because binary and base64 data can be derived from URLs but not the other way round.*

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
* [Bria](https://docs.bria.ai/image-editing/editing/background-replace)
* Clipdrop
* [fal](https://fal.ai/models/fal-ai/bria/background/replace/api) (any fal endpoint via `model()`)
* [Ideogram](https://developer.ideogram.ai/v2/api-reference/images/replace-background/ideogram-3)
* [Photoroom](https://docs.photoroom.com/image-editing-api-plus-plan/ai-backgrounds)
* [Recraft](https://www.recraft.ai/docs/api-reference/endpoints#replace-background) ([masked background](https://www.recraft.ai/docs/api-reference/endpoints#generate-background))

**Example:**

```php
use Aimeos\Prisma\Prisma;
use Aimeos\Prisma\Files\Image;

$image = Image::fromUrl( 'https://example.com/image.png' );

$fileResponse = Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'] )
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

See [Asynchronous jobs](#asynchronous-jobs) for errors and ownership checks.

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
* OpenRouter

**Example:**

```php
use Aimeos\Prisma\Prisma;
use Aimeos\Prisma\Files\Image;

$image = Image::fromUrl( 'https://example.com/image.png' );

$textResponse = Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'] )
    ->describe( $image, 'de' );

$text = $textResponse->text();
```

fal `describe()` and `recognize()` use its OpenRouter vision endpoint, so the `model` option selects the LLM (default: `google/gemini-3.8-flash`):

```php
Prisma::image()
    ->using( 'fal', ['api_key' => 'xxx'] )
    ->describe( Image::fromUrl( 'https://example.com/image.png' ), 'en', ['model' => 'anthropic/claude-sonnet-5'] );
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
use Aimeos\Prisma\Files\Image;

$image = Image::fromUrl( 'https://example.com/image.png' );

$fileResponse = Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'] )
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

* [Bria](https://docs.bria.ai/image-editing/editing/erase)
* [Clipdrop](https://clipdrop.co/apis/docs/cleanup)
* [fal](https://fal.ai/models/fal-ai/bria/eraser/api) (any fal endpoint via `model()`)
* [Ideogram](https://developer.ideogram.ai/v2/api-reference/remove-object/ideogram-1)
* [Recraft](https://www.recraft.ai/docs/api-reference/endpoints#erase-region)

**Example:**

```php
use Aimeos\Prisma\Prisma;
use Aimeos\Prisma\Files\Image;

$image = Image::fromUrl( 'https://example.com/image.png' );
$mask = Image::fromBinary( 'PNG...' );

$fileResponse = Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'] )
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

The `size` option works for all providers except fal and Clipdrop. Pass `"WIDTHxHEIGHT"`, an aspect
ratio like `"16:9"` (about one megapixel) or a list of them in the order of preference:

* Providers with fixed sizes get the closest aspect ratio of the same orientation, then the closest pixel count, e.g. `1536x1024` for `16:9` with OpenAI
* Providers accepting any size get the size if it's within their limits
* If no entry fits, the option is dropped and the provider uses its default size

Prisma converts the size to the provider format, e.g. `1664*928` for Alibaba or `aspect_ratio` for
Replicate. Native values like `"auto"` are passed unchanged:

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
* [Azure MAI Image](https://learn.microsoft.com/en-us/azure/foundry/foundry-models/how-to/use-foundry-models-mai-image#request-parameters)
* [Bedrock](https://docs.aws.amazon.com/bedrock/latest/userguide/model-parameters-diffusion-3-5-large.html)
* [Black Forest Labs](https://docs.bfl.ai/api-reference/utility/generate-an-image-with-flux-3-1)
* [Bria Fibo](https://docs.bria.ai/image-generation/generation/image-generate)
* Clipdrop
* [fal FLUX.2](https://fal.ai/models/fal-ai/flux-2/api) ([Editing](https://fal.ai/models/fal-ai/flux-2/edit/api), any fal endpoint via `model()`)
* [Google Gemini](https://ai.google.dev/gemini-api/docs/image-generation#optional_configurations)
* [Hydracept](https://docs.hydracept.com)
* [ImagineArt](https://platform.imagine.art/docs)
* [Ideogram 4.6](https://developer.ideogram.ai/v2/api-reference/images/generate/ideogram-4-6) ([V3 fallback for reference and style options](https://developer.ideogram.ai/v2/api-reference/images/generate/ideogram-3))
* [MartLLM](https://martllm.com/docs/media) (any MartLLM image model via `model()`)
* [Meta Muse Image](https://dev.meta.ai/docs/api-reference/images/create-image) ([Editing](https://dev.meta.ai/docs/api-reference/images/edit-image))
* [ModelsLab](https://docs.modelslab.com/image-generation/community-models/text2img)
* [OpenAI Dall-e-2](https://platform.openai.com/docs/guides/image-generation?image-generation-model=dall-e-2#customize-image-output)
* [OpenAI Dall-e-3](https://platform.openai.com/docs/guides/image-generation?image-generation-model=dall-e-3#customize-image-output)
* [OpenAI GPT image 1](https://platform.openai.com/docs/guides/image-generation?image-generation-model=gpt-image-1#customize-image-output)
* OpenAI GPT image 2.6 (default)
* OpenRouter
* [Photoroom](https://docs.photoroom.com/image-editing-api-plus-plan/create-any-image)
* [PixelDojo](https://pixeldojo.ai/api)
* [Pixel Router](https://pixelrouter.ai/docs)
* [Recraft](https://www.recraft.ai/docs/api-reference/endpoints#generate-image)
* [Replicate FLUX.2 klein](https://replicate.com/black-forest-labs/flux-2-klein-4b/api) (any Replicate model via `model()`)
* [xAI Grok Image](https://docs.x.ai/docs/guides/image-generations) ([Multi-image editing](https://docs.x.ai/developers/model-capabilities/images/multi-image-editing))
* [Z.AI](https://docs.z.ai/api-reference/image/generate-image)

*Note: Clipdrop, ModelsLab and Replicate only use the prompt and ignore reference images.*

*Note: For the Azure MAI endpoint and deployment, see [Provider settings](#provider-settings) (default model: `MAI-Image-2.7`). Prisma maps `size` to `width` and `height` of at least 768 pixels each and accepts up to five JPEG or PNG reference images.*

*Note: Bria only generates images with `resolution: '4MP'` asynchronously. Prisma maps `size` to the closest supported aspect ratio and accepts one reference image.*

*Note: Bedrock uses Stable Diffusion 3.5 Large in `us-west-2` by default, the only region offering Stability text to image models. A `url` in the configuration replaces it, also for the other Bedrock image methods, which use `us-east-1` otherwise.*

*Note: ImagineArt uses `imagineart-2.0` (`imagineart-2.0-edit` with reference images); other models can be set by `model()`, e.g. `imagineart-1.5-pro` for the `style` option. Prisma maps `size` to `1:1`, `16:9` or `9:16` and passes `aspect_ratio`, `style` and `resolution` unchanged. Reference images must be public HTTPS URLs.*

*Note: MartLLM uses Seedream 5.5 (`bytedance/seedream-v5-5`, `bytedance/seedream-v5-5-edit` with reference images) unless another model is set by `model()`; `https://api.martllm.com/v1/models?type=image` lists the others. Prisma maps `size` to the closest common aspect ratio and passes `aspect_ratio`, `resolution`, `n`, `seed`, `max_cost` (the most a request may cost in USD) and `metadata` unchanged. Reference images can be URLs or inline files; requests with inline files must stay under 10 MB. All images arrive in one response, so raise the limit by [withMaxResponseSize()](#withmaxresponsesize) for several 4K images.*

*Note: PixelDojo uses `p-image` (`p-image-edit` with reference images) unless another model is set by `model()`. Prisma maps `size` to the nearest supported aspect ratio and passes `aspect_ratio`, `seed`, `width` and `height` unchanged. Reference images must be public HTTPS URLs.*

*Note: Pixel Router uses the `auto` model unless another one is set by `model()` and caps each job by the `max_cost` option in USD (default: `0.10`). Prisma maps `size` to `1:1`, `16:9` or `9:16` and passes `aspect_ratio` and `resolution` unchanged. Reference images must be public HTTPS URLs.*

**Example:**

```php
use Aimeos\Prisma\Prisma;

$fileResponse = Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'] )
    ->imagine( 'Futuristic robot looking at a dashboard' );

$image = $fileResponse->binary();
```

Ideogram generates PNG images with transparent background for `imagine()` and `repaint()` using
[Ideogram 4.6](https://developer.ideogram.ai/v2/api-reference/images/generate/ideogram-4-6) and `transparent => true`:

```php
$fileResponse = Prisma::image()
    ->using( 'ideogram', ['api_key' => 'xxx'] )
    ->imagine( 'A watercolor sunflower', [], [
        'transparent' => true,
        'quality' => 'high',
        'size' => '1:1',
    ] );
```

Supported options are then `size` (`source` keeps the input size for `repaint()`), `quality` (`very_low`, `low`,
`medium` or `high`), `magic_prompt`, `seed` and `enable_copyright_detection`. Reference images and other options
throw a `BadRequestException`; generate normally and call `isolate()` on the result instead.

With `async => true`, Ideogram `imagine()` returns immediately and polls its
[generation](https://developer.ideogram.ai/v2/api-reference/generations/get-generation) when the file is accessed,
so several images can be generated at the same time. `background()` and `erase()` are always asynchronous,
other methods throw a `BadRequestException` for `async`:

```php
$provider = Prisma::image()->using( 'ideogram', ['api_key' => 'xxx'] );

$first = $provider->imagine( 'A watercolor landscape', [], ['async' => true] );
$second = $provider->imagine( 'A sunflower sticker', [], ['async' => true, 'transparent' => true] );

$generationId = $first->meta()['generation_id']; // available immediately
$landscape = $first->binary(); // waits for completion
$sticker = $second->binary();
```

See [Asynchronous jobs](#asynchronous-jobs) for polling, timeouts and errors.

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
* [Bria](https://docs.bria.ai/image-editing/editing/gen-fill)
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
use Aimeos\Prisma\Files\Image;

$image = Image::fromUrl( 'https://example.com/image.png' );
$mask = Image::fromBinary( 'PNG...' );

$fileResponse = Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'] )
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
* [Bria](https://docs.bria.ai/image-editing/editing/background-remove)
* [Clipdrop](https://clipdrop.co/apis/docs/remove-background)
* [fal](https://fal.ai/models/fal-ai/birefnet/v2/api) (any fal endpoint via `model()`)
* [Ideogram](https://developer.ideogram.ai/v2/api-reference/remove-background/ideogram-1)
* [Photoroom](https://docs.photoroom.com/image-editing-api-plus-plan/hd-background-removal)
* [Recraft](https://www.recraft.ai/docs/api-reference/endpoints#remove-background)

**Example:**

```php
use Aimeos\Prisma\Prisma;
use Aimeos\Prisma\Files\Image;

$image = Image::fromUrl( 'https://example.com/image.png' );

$fileResponse = Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'] )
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
* OpenRouter

**Example:**

```php
use Aimeos\Prisma\Prisma;
use Aimeos\Prisma\Files\Image;

$image = Image::fromUrl( 'https://example.com/image.png' );

$textResponse = Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'] )
    ->recognize( $image );

$text = $textResponse->text();
```

*Note: For Azure endpoints, see [Provider settings](#provider-settings).*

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
* [Bria](https://docs.bria.ai/image-editing/editing/background-replace) (background guided by the image, not composited)
* [fal](https://fal.ai/models/fal-ai/bria/background/replace/api) (any fal endpoint via `model()`)
* [Photoroom](https://docs.photoroom.com/image-editing-api-plus-plan/static-background)

**Example:**

```php
use Aimeos\Prisma\Prisma;
use Aimeos\Prisma\Files\Image;

$image = Image::fromUrl( 'https://example.com/image.png' );
$bgimage = Image::fromUrl( 'https://example.com/background.png' );

$fileResponse = Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'] )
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
* [Azure MAI Image](https://learn.microsoft.com/en-us/azure/foundry/foundry-models/how-to/use-foundry-models-mai-image#run-an-image-to-image-edit)
* [Black Forest Labs](https://docs.bfl.ai/api-reference/utility/generate-an-image-with-flux-3-1)
* [Bria Fibo](https://docs.bria.ai/image-editing/editing/edit-image)
* [fal](https://fal.ai/models/fal-ai/flux-pro/kontext/api) (any fal endpoint via `model()`)
* [Google Gemini](https://ai.google.dev/gemini-api/docs/image-generation#optional_configurations)
* [Ideogram 4.6](https://developer.ideogram.ai/v2/api-reference/images/remix/ideogram-4-6) ([V3 fallback for reference and style options](https://developer.ideogram.ai/v2/api-reference/images/remix/ideogram-3))
* [Meta Muse Image](https://dev.meta.ai/docs/api-reference/images/edit-image)
* OpenRouter
* [Photoroom](https://docs.photoroom.com/image-editing-api-plus-plan/edit-with-ai)
* [Recraft](https://www.recraft.ai/docs/api-reference/endpoints#image-to-image)
* [xAI](https://docs.x.ai/developers/model-capabilities/images/editing)

**Example:**

```php
use Aimeos\Prisma\Prisma;
use Aimeos\Prisma\Files\Image;

$image = Image::fromUrl( 'https://example.com/image.png' );

$fileResponse = Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'] )
    ->repaint( $image, 'Use a van Gogh style' );

$image = $fileResponse->binary();
```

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
* Ideogram: For `imagine()` with the `async` option, `background()` and `erase()`
* ImagineArt: The job ID is the ImagineArt generation ID
* ModelsLab: Only for queued generations; the job ID is the fetch URL of the `modelslab.com` HTTPS host or the configured API host
* PixelDojo: The job ID is the `jobId` returned by PixelDojo
* Pixel Router: The job ID is the Pixel Router generation ID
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

Bria, ModelsLab and Replicate return images directly if they finish fast enough; then `jobId()`
is NULL. See [Asynchronous jobs](#asynchronous-jobs) for a complete queue job example.

Bria waits for most images within one HTTP request, which fails after 60 seconds by default and
can't be resumed then. Raise the limit for slow requests using [withClientOptions()](#withclientoptions),
e.g. `withClientOptions( ['timeout' => 120] )`.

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
* [Bria](https://docs.bria.ai/image-editing/editing/image-expansion)
* Clipdrop
* [fal](https://fal.ai/models/fal-ai/bria/expand/api) (any fal endpoint via `model()`)
* [Recraft](https://www.recraft.ai/docs/api-reference/endpoints#image-outpainting)

**Example:**

```php
use Aimeos\Prisma\Prisma;
use Aimeos\Prisma\Files\Image;

$image = Image::fromUrl( 'https://example.com/image.png' );

$fileResponse = Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'] )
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
* [Bria](https://docs.bria.ai/image-editing/editing/upscale-exact) (factor up to 8, asynchronous)
* Clipdrop
* [fal](https://fal.ai/models/fal-ai/seedvr/upscale/image/api) (any fal endpoint via `model()`)
* [Ideogram](https://developer.ideogram.ai/v2/api-reference/upscale/auto) (factor 2, 4 or 8)
* [Photoroom](https://docs.photoroom.com/image-editing-api-plus-plan/preview-ai-upscale)
* [Recraft](https://www.recraft.ai/docs/api-reference/endpoints#crisp-upscale) ([creative upscale](https://www.recraft.ai/docs/api-reference/endpoints#creative-upscale))

**Example:**

```php
use Aimeos\Prisma\Prisma;
use Aimeos\Prisma\Files\Image;

$image = Image::fromUrl( 'https://example.com/image.png' );

$fileResponse = Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'] )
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
* OpenRouter
* [VoyageAI](https://docs.voyageai.com/reference/multimodal-embeddings-api)

**Example:**

```php
use Aimeos\Prisma\Prisma;
use Aimeos\Prisma\Files\Image;

$images = [
    Image::fromUrl( 'https://example.com/image.png' ),
    Image::fromUrl( 'https://example.com/image2.png' ),
];

$vectorResponse = Prisma::image()
    ->using( '<provider>', ['api_key' => 'xxx'] )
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

Generate text from the given prompt and stream it in chunks.

```php
public function stream( string $prompt, array $files = [], array $options = [] ) : TextResponse
```

* @param **string** `$prompt` Input prompt for text generation
* @param **array&#60;int, File&#62;** `$files` Files for multimodal input (images, audio, documents)
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **TextResponse** Streamed response text

It uses the same tools, system prompt, [messages](#withmessages) and options as [write()](#write).
Iterating `$response->stream()` yields:

* a **string** for every text delta
* a **Step** for every tool call, once before it runs (`done() === false`) and once after it completed (`done() === true`); tools rejected because of call limits, invalid arguments or denied approval are only reported once (completed)

The stream can be read only once and both notifications use the same `Step` instance, so read
`done()` and `result()` inside the loop. `text()`, `texts()`, `first()`, `output()` and iterating
the response read the stream themselves. `usage()`, `steps()`, `meta()`, `citations()`, `reason()`,
`rateLimit()` and `structured()` are only available after the stream has been read completely. The
request is sent when the stream is read first, so HTTP errors are thrown from then on. Mistral with
provider tools returns the answer of each message as one chunk.

**Supported providers:**

* [AI API](https://docs.aiapi.network/api-reference/chat-completions)
* [Alibaba](https://www.alibabacloud.com/help/en/model-studio/model-api-reference/)
* [Anthropic](https://docs.anthropic.com/en/api/messages-streaming)
* [Azure](https://learn.microsoft.com/en-us/azure/foundry/openai/how-to/responses)
* [Bedrock](https://docs.aws.amazon.com/bedrock/latest/APIReference/API_runtime_ConverseStream.html)
* [Cohere](https://docs.cohere.com/reference/chat-stream)
* [Deepseek](https://api-docs.deepseek.com/api/create-chat-completion)
* [fal](https://fal.ai/models/openrouter/router/openai/v1/chat/completions/api)
* [Google Gemini](https://ai.google.dev/gemini-api/docs/text-generation)
* Google VertexAI
* [Groq](https://console.groq.com/docs/text-chat)
* [Kimi](https://platform.kimi.ai/docs/guide/utilize-the-streaming-output-feature-of-kimi-api)
* [Meta](https://dev.meta.ai/docs/protocols/chat-completions)
* [Mistral](https://docs.mistral.ai/api/#tag/chat/operation/chat_completion_v1_chat_completions_post)
* [Ollama](https://github.com/ollama/ollama/blob/main/docs/openai.md)
* [OpenAI](https://platform.openai.com/docs/api-reference/responses-streaming)
* [OpenRouter](https://openrouter.ai/docs/api-reference/streaming)
* [Perplexity](https://docs.perplexity.ai/docs/agent-api/output-control)
* [Requesty](https://docs.requesty.ai/features/streaming)
* [xAI](https://docs.x.ai/api/endpoints#chat-completions)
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

* [AI API](https://docs.aiapi.network/api-reference/chat-completions)
* [Alibaba](https://www.alibabacloud.com/help/en/model-studio/developer-reference/api-details)
* [Anthropic](https://docs.anthropic.com/en/docs/build-with-claude/structured-output)
* [Azure](https://learn.microsoft.com/en-us/azure/foundry/openai/how-to/responses)
* [Bedrock](https://docs.aws.amazon.com/bedrock/latest/APIReference/API_runtime_Converse.html)
* [Cohere](https://docs.cohere.com/reference/chat)
* [Deepseek](https://api-docs.deepseek.com/api/create-chat-completion)
* [fal](https://fal.ai/models/openrouter/router/openai/v1/chat/completions/api)
* [Google Gemini](https://ai.google.dev/gemini-api/docs/structured-output)
* Google VertexAI
* [Groq](https://console.groq.com/docs/api-reference#chat-create)
* [Kimi](https://platform.kimi.ai/docs/guide/kimi-k3-quickstart#structured-output)
* [Meta](https://dev.meta.ai/docs/structured-output)
* [Mistral](https://docs.mistral.ai/api/#tag/chat/operation/chat_completion_v1_chat_completions_post)
* [Ollama](https://github.com/ollama/ollama/blob/main/docs/openai.md)
* [OpenAI](https://platform.openai.com/docs/api-reference/chat/create)
* [OpenRouter](https://openrouter.ai/docs/api-reference/chat-completions)
* [Perplexity](https://docs.perplexity.ai/docs/agent-api/building-agents/shape-output)
* [Requesty](https://docs.requesty.ai/features/structured-outputs)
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

> **Warning:** `structured()` is untrusted model output. JSON mode doesn't guarantee the schema, so check it with
> `$schema->validate( $data )`, which returns `[]` when valid. Even valid values are model-generated text: use bound
> parameters, escaping or allow-lists before using them in SQL, shell commands, file paths or markup.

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
* [Google Translate](https://docs.cloud.google.com/translate/docs/reference/rest/v2/translate#authorization)

**Example:**

```php
use Aimeos\Prisma\Prisma;

$textResponse = Prisma::text()
    ->using( 'deepl', ['api_key' => 'xxx'] )
    ->ensure( 'translate' )
    ->translate( ['Hello', 'World'], 'de', 'en' );

$texts = $textResponse->texts(); // ['Hallo', 'Welt']
```

Azure uses the global Translator endpoint `https://api.cognitive.microsofttranslator.com`
by default. Set the `region` of your resource if required or use the endpoint of your
resource as `translate_url` in the provider configuration instead:

```php
Prisma::text()
    ->using( 'azure', [
        'api_key' => 'xxx',
        'translate_url' => 'https://myres.cognitiveservices.azure.com/translator/text/v3.0',
    ] )
    ->translate( ['Hello'], 'de' );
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

* [AI API](https://docs.aiapi.network/api-reference/embeddings)
* [Alibaba](https://www.alibabacloud.com/help/en/model-studio/embedding-api-details)
* [Azure](https://learn.microsoft.com/en-us/azure/ai-foundry/openai/latest#create-embedding)
* [Bedrock](https://docs.aws.amazon.com/bedrock/latest/userguide/titan-embedding-models.html)
* [Cohere](https://docs.cohere.com/reference/embed)
* [fal](https://fal.ai/models/openrouter/router/openai/v1/embeddings/api)
* [Google Gemini](https://ai.google.dev/api/embeddings)
* Google VertexAI
* [Mistral](https://docs.mistral.ai/api/#tag/embeddings)
* [Ollama](https://github.com/ollama/ollama/blob/main/docs/openai.md)
* [OpenAI](https://platform.openai.com/docs/api-reference/embeddings/create)
* [Requesty](https://docs.requesty.ai/api-reference/endpoint/embeddings-create)

**Example:**

```php
use Aimeos\Prisma\Prisma;

$vectorResponse = Prisma::text()
    ->using( 'openai', ['api_key' => 'xxx'] )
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

* [AI API](https://docs.aiapi.network/api-reference/chat-completions)
* [Alibaba](https://www.alibabacloud.com/help/en/model-studio/model-api-reference/)
* [Anthropic](https://docs.anthropic.com/en/api/messages)
* Azure
* [Bedrock](https://docs.aws.amazon.com/bedrock/latest/userguide/conversation-inference-call.html)
* [Cohere](https://docs.cohere.com/reference/chat)
* [Deepseek](https://api-docs.deepseek.com/api/create-chat-completion)
* [fal](https://fal.ai/models/openrouter/router/openai/v1/chat/completions/api)
* [Google Gemini](https://ai.google.dev/gemini-api/docs/text-generation)
* Google VertexAI
* [Groq](https://console.groq.com/docs/text-chat)
* [Kimi](https://platform.kimi.ai/docs/api/chat)
* [Meta](https://dev.meta.ai/docs/api-reference/chat-completions/create-chat-completion)
* [Mistral](https://docs.mistral.ai/api/#tag/chat/operation/chat_completion_v1_chat_completions_post)
* [Ollama](https://github.com/ollama/ollama/blob/main/docs/openai.md)
* [OpenAI](https://platform.openai.com/docs/api-reference/chat/create)
* [OpenRouter](https://openrouter.ai/docs/api-reference/chat-completions)
* [Perplexity](https://docs.perplexity.ai/api-reference/agent-post)
* [Requesty](https://docs.requesty.ai/api-reference/endpoint/chat-completions-create)
* [xAI](https://docs.x.ai/api/endpoints#chat-completions)
* Z.AI

**Example:**

```php
use Aimeos\Prisma\Prisma;

$textResponse = Prisma::text()
    ->using( 'openai', ['api_key' => 'xxx'] )
    ->ensure( 'write' )
    ->write( 'Summarize the benefits of renewable energy' );

$texts = $textResponse->texts(); // ['Renewable energy offers...']
```

*Note: fal provides the models of OpenRouter by an OpenAI compatible API, so `model()` expects OpenRouter model IDs like `anthropic/claude-sonnet-5`. The default models are `openai/gpt-6-luna` and `openai/text-embedding-3-small` for `vectorize()`. Provider tools of OpenRouter like `web_search` aren't sent to fal.*

## Video API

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
* [MartLLM](https://martllm.com/docs/media): Best effort for queued and running jobs, a video already made ends as succeeded and is billed; the job ID is the MartLLM job ID
* [Runway](https://docs.dev.runwayml.com/api/): Pending and running tasks, finished tasks are deleted instead

**Example:**

```php
use Aimeos\Prisma\Prisma;

Prisma::video()
    ->using( 'runway', config( 'services.runway' ) )
    ->ensure( 'cancel' )
    ->cancel( $jobId );
```

See [Asynchronous jobs](#asynchronous-jobs) for errors and ownership checks.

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
* OpenRouter

Google Gemini uploads videos larger than 14 MiB to its Files API (deleted after 48 hours)
and waits until they are processed. Each file object is uploaded once per provider object, so
reuse the provider to describe the same video several times:

```php
$gemini = Prisma::video()->using( 'gemini', ['api_key' => 'xxx'] );

$english = $gemini->describe( $video, 'en' );
$german = $gemini->describe( $video, 'de' ); // reuses the uploaded video
```

OpenRouter sends videos without URL inline, so pass large videos by URL.

### erase

Erase parts of the video.

```php
public function erase( Video $video, Video $mask, array $options = [] ) : FileResponse
```

* @param **Video** `$video` Input video object
* @param **Video** `$mask` Mask video object
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **FileResponse** Response file

**Supported options:**

* [Bria](https://docs.bria.ai/video-editing/editing/erase-object) (public HTTPS URLs only, videos up to 5 seconds or `auto_trim`)

**Example:**

```php
use Aimeos\Prisma\Files\Video;
use Aimeos\Prisma\Prisma;

$video = Video::fromUrl( 'https://example.com/video.mp4' );
$mask = Video::fromUrl( 'https://example.com/mask.mp4' );

$fileResponse = Prisma::video()
    ->using( 'bria', ['api_key' => 'xxx'] )
    ->erase( $video, $mask );

$url = $fileResponse->first()?->url();
```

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

Providers ignore options they don't support:

* Alibaba: `duration`; the source video is passed as reference, so the prompt should describe the continuation
* BytePlus: `duration` and `direction` (`forward` by default, or `backward`)
* fal: Veo 3.1 by default, which extends videos of up to 8 seconds by 7 seconds; `duration` isn't mapped and all options are passed unchanged
* xAI: `duration` as the length of the continuation

**Supported options:**

* [Alibaba Wan 3.0](https://www.alibabacloud.com/help/en/model-studio/wan3-video-generation-api-reference)
* [BytePlus Seedance](https://docs.byteplus.com/en/docs/ModelArk/2291680)
* [fal Veo 3.1](https://fal.ai/models/fal-ai/veo3.1/extend-video/api) (any fal endpoint via `model()`)
* [xAI Grok Imagine](https://docs.x.ai/developers/model-capabilities/video/extension)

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
video reference. OpenRouter forwards end frames even without a start frame and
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
| MartLLM           | image | image | image    |
| MiniMax H3        | image | image | image, video, audio; frames take precedence |
| OpenRouter        | image | image | image, video, audio |
| PixelDojo         | image | image | audio, first one sets the length |
| Pixel Router      | image | image | -        |
| Runway            | image | image | -        |
| xAI Grok Imagine  | image | -     | image    |

Common options are `duration` (seconds), `aspectRatio`, `resolution`, `audio`,
`count`, `seed`, and `loop`. A provider maps the options it supports and ignores
the rest. Provider-native options can be supplied in the same array. OpenRouter
uses `generate_audio` for audio generation; the common `audio` option is ignored.

Most video jobs are asynchronous and wait when the files are accessed, see
[Asynchronous jobs](#asynchronous-jobs).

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
* [MartLLM](https://martllm.com/docs/media) (any MartLLM video model via `model()`)
* [MiniMax H3](https://platform.minimax.io/docs/api-reference/video-generation-v2-create)
* OpenRouter
* [PixelDojo](https://pixeldojo.ai/api)
* [Pixel Router](https://pixelrouter.ai/docs)
* [Runway](https://docs.dev.runwayml.com/api/)
* [xAI Grok Imagine](https://docs.x.ai/developers/model-capabilities/video/generation)

**Provider notes:**

* Bedrock: requires an S3 destination, e.g. `['api_key' => 'xxx', 's3_uri' => 's3://bucket/prefix']`; the response contains the `s3://` URL, see [resume()](#resume-2) for copying it. Uses `us-west-2` by default, the only Luma Ray region; a `url` in the configuration replaces it for all Bedrock video methods
* fal: uses the Kling O3 text, image or reference to video endpoint depending on the media and `model()` replaces all three. Prisma maps `duration` (as string), `aspectRatio` and `audio` and passes all other options unchanged; use the native format of other models, e.g. `['duration' => '8s']` for `fal-ai/veo3.1`
* Hydracept: videos are limited to 8 seconds; reference images are only used if the selected execution target supports them
* ImagineArt: uses `seedance-2.5` (`seedance-2.5-frames` with a start frame, `seedance-2.5-references` with references); other models set by `model()`, e.g. `kling-4.5`, must support the media passed. Prisma maps `aspectRatio` and `audio` and passes all other options unchanged, e.g. the duration as string (`'5'`) for `kling-4.0`. Input media must be public HTTPS URLs
* Kling: uses `kling-4.0` or the model set by `model()`, e.g. `kling-4.0-flash`. It always generates audio and supports `dynamic_range` (`sdr` or `hdr`) for 1080p and 4k. References get the IDs `image_1`, ... and `video_1`, ... in the order passed, e.g. for `@image_1` in the prompt. Use an API key from the Kling console; legacy access/secret key pairs aren't supported
* MartLLM: uses HappyWan (`alibaba/happy-wan/text-to-video`, from text or a start and end frame) unless another model is set by `model()`, e.g. a `…-reference-to-video` model for references; `https://api.martllm.com/v1/models?type=video` lists them. Prisma maps `duration`, `aspectRatio` and `audio` and passes `resolution`, `seed`, `negative_prompt`, `max_cost` (USD), `metadata`, `callback_url` and `output_upload_url` unchanged. Input images can be URLs or inline files. Finished videos are downloaded with the API key when the job is done and limited to 10 minutes and 512 MiB each, use [withMaxResponseSize()](#withmaxresponsesize) for a higher size limit. `usage()->used()` is the estimated cost in USD while `cost_pending` is set in the usage because MartLLM reports the exact cost up to 30 minutes later
* PixelDojo: uses `p-video` unless another model is set by `model()`. Prisma maps `aspectRatio` and passes `aspect_ratio`, `duration`, `resolution`, `fps`, `draft`, `seed`, `prompt_upsampling` and `save_audio` unchanged. Input media must be public HTTPS URLs
* Pixel Router: uses the `auto` model unless another one is set by `model()` and caps each job by the `max_cost` option in USD (default: `0.80`). Prisma maps `duration` and `aspectRatio` and passes `aspect_ratio` and `resolution` unchanged. Frames must be public HTTPS URLs

### isolate

Remove the video background.

```php
public function isolate( Video $video, array $options = [] ) : FileResponse
```

* @param **Video** `$video` Input video object
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **FileResponse** Response file

**Supported options:**

* [Bria](https://docs.bria.ai/video-editing/editing/remove-background) (public HTTPS URLs only, `background_color: 'Green'` creates a green screen video)

**Example:**

```php
use Aimeos\Prisma\Files\Video;
use Aimeos\Prisma\Prisma;

$video = Video::fromUrl( 'https://example.com/video.mp4' );

$fileResponse = Prisma::video()
    ->using( 'bria', ['api_key' => 'xxx'] )
    ->isolate( $video, ['background_color' => 'Transparent', 'output_container_and_codec' => 'webm_vp9'] );

$url = $fileResponse->first()?->url();
```

### relocate

Place the foreground object on a new background.

```php
public function relocate( Video $video, Image|Video $bgfile, array $options = [] ) : FileResponse
```

* @param **Video** `$video` Input video with foreground object
* @param **Image&#124;Video** `$bgfile` Background image or video
* @param **array&#60;string, mixed&#62;** `$options` Provider specific options
* @return **FileResponse** Response file

**Supported options:**

* [Bria](https://docs.bria.ai/video-editing/editing/replace-background) (public HTTPS URLs only)

**Example:**

```php
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Files\Video;
use Aimeos\Prisma\Prisma;

$video = Video::fromUrl( 'https://example.com/video.mp4' );
$bgfile = Image::fromUrl( 'https://example.com/background.jpg' );

$fileResponse = Prisma::video()
    ->using( 'bria', ['api_key' => 'xxx'] )
    ->relocate( $video, $bgfile );

$url = $fileResponse->first()?->url();
```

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

Unsupported reference types and references beyond provider limits are
omitted silently. Options passed as third argument (old signature) still work.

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

* fal: maps `audio` to `keep_audio` of Kling O3, which keeps the original sound by default
* Kling: keeps the original sound if `audio` is `true` and generates new audio otherwise
* Luma: uses the first reference at frame `0`; multiple references require `keyframeIndexes`, e.g. `[0, 48]`
* Runway: distributes references across the video; set positions with `referencePositions`, e.g. `[0.0, 1.0]`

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

**Supported providers:**

Alibaba, Bedrock, Bria, BytePlus, fal, Hydracept, ImagineArt, Kling, Luma, MartLLM, MiniMax, OpenRouter, PixelDojo, Pixel Router, Runway and xAI

**Example:**

```php
use Aimeos\Prisma\Prisma;

$video = Prisma::video()
    ->using( 'runway', config( 'services.runway' ) )
    ->ensure( 'resume' )
    ->imagine( 'A paper boat crossing a rain-filled city street' );

$jobId = $video->jobId(); // store it or pass it to a queue job

// later, e.g. in the queue job
$video = Prisma::video()
    ->using( 'runway', config( 'services.runway' ) )
    ->resume( $jobId );
```

See [Asynchronous jobs](#asynchronous-jobs) for a complete queue job example.

Amazon Bedrock stores the video in the configured `s3_uri` and returns its `s3://`
URL, which Prisma can't download, so `stream()` and `binary()` throw an exception.
Copy the file within S3 instead, e.g. using a Laravel S3 disk for that bucket:

```php
$url = $video->first()?->url(); // s3://bucket/prefix/abc123/output.mp4
Storage::disk( 's3' )->copy( ltrim( (string) parse_url( $url, PHP_URL_PATH ), '/' ), 'videos/boat.mp4' );
```

Bedrock job IDs contain the region, so resume them with the same regional `url` configuration.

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

Each edge value is a fraction of the source dimension from `0` to `1`, and at least one
must be greater than zero. Non-finite values are rejected and unsupported options ignored.

* Alibaba maps the values to its outpainting scales and supports `prompt_extend`, `seed` and `watermark`
* fal expands all sides greater than zero by the largest value, because Wan VACE uses a single ratio
* Luma maps the values to the source rectangle of a `video_reframe` request and supports `aspectRatio`
  and `resolution` (`360p`, `540p`, `720p` or `1080p`, depending on the account)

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
10 by default and passes all options to the endpoint unchanged. Bria only
supports the factors 2 and 4.

**Supported options:**

* [Bria](https://docs.bria.ai/video-editing/editing/increase-resolution) (public HTTPS URLs only)
* [fal SeedVR2](https://fal.ai/models/fal-ai/seedvr/upscale/video/api) (any fal endpoint via `model()`)
* [Runway Magnific Video Upscaler](https://dev.runwayml.com/endpoints/video_upscale?modelId=magnific_video_upscaler_creative)

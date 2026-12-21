## Custom providers

<nav>
<div class="method-header"><a href="#provider-discovery">Provider discovery</a></div>
<div class="method-header"><a href="#available-contracts">Available contracts</a></div>
<ul class="method-list">
    <li><a href="#audio">Audio</a></li>
    <li><a href="#image">Image</a></li>
    <li><a href="#text">Text</a></li>
    <li><a href="#video">Video</a></li>
</ul>
<div class="method-header"><a href="#new-provider-types">New provider types</a></div>
<div class="method-header"><a href="#base-skeleton">Base skeleton</a></div>
<div class="method-header"><a href="#configuration">Configuration</a></div>
<div class="method-header"><a href="#system-prompt">System prompt</a></div>
<div class="method-header"><a href="#token-limits">Token limits</a></div>
<div class="method-header"><a href="#file-types">File types</a></div>
<ul class="method-list">
    <li><a href="#factory-methods">Factory methods</a></li>
    <li><a href="#accessors">Accessors</a></li>
</ul>
<div class="method-header"><a href="#requests">Requests</a></div>
<div class="method-header"><a href="#error-handling">Error handling</a></div>
<ul class="method-list">
    <li><a href="#custom-error-handling">Custom error handling</a></li>
</ul>
<div class="method-header"><a href="#responses">Responses</a></div>
<ul class="method-list">
    <li><a href="#file-response">File response</a></li>
    <li><a href="#text-response">Text response</a></li>
    <li><a href="#streaming-text-response">Streaming text response</a></li>
    <li><a href="#vector-response">Vector response</a></li>
    <li><a href="#meta-data">Meta data</a></li>
    <li><a href="#finish-reason">Finish reason</a></li>
    <li><a href="#citations">Citations</a></li>
    <li><a href="#tool-steps">Tool steps</a></li>
</ul>
<div class="method-header"><a href="#rate-limits">Rate limits</a></div>
<div class="method-header"><a href="#structured-output">Structured output</a></div>
<ul class="method-list">
    <li><a href="#schema">Schema</a></li>
    <li><a href="#implementing-structure">Implementing structure()</a></li>
</ul>
<div class="method-header"><a href="#tool-support">Tool support</a></div>
<ul class="method-list">
    <li><a href="#available-methods">Available methods</a></li>
    <li><a href="#methods-to-implement">Methods to implement</a></li>
    <li><a href="#tool-loop-pattern">Tool loop pattern</a></li>
    <li><a href="#provider-tools">Provider tools</a></li>
</ul>
<div class="method-header"><a href="#async-operations">Async operations</a></div>
<div class="method-header"><a href="#openai-compatible-apis">OpenAI-compatible APIs</a></div>
<div class="method-header"><a href="#two-level-provider-pattern">Two-level provider pattern</a></div>
<div class="method-header"><a href="#examples">Examples</a></div>
<ul class="method-list">
    <li><a href="#audio--image--video-provider">Audio / Image / Video provider</a></li>
    <li><a href="#text-provider">Text provider</a></li>
</ul>
<div class="method-header"><a href="#testing">Testing</a></div>
<ul class="method-list">
    <li><a href="#interactswithprisma-trait">InteractsWithPrisma trait</a></li>
    <li><a href="#fake-provider">Fake provider</a></li>
</ul>
</nav>

### Provider discovery

Prisma resolves providers by convention: the class name must live in the
`Aimeos\Prisma\Providers\{Type}` namespace (e.g. `Text`, `Image`, `Audio`, `Video`).
The class name determines the provider name passed to `using()`:

```php
// Resolves to \Aimeos\Prisma\Providers\Text\Myprovider
$provider = Prisma::text()->using( 'myprovider', ['api_key' => '...'] );

// Resolves to \Aimeos\Prisma\Providers\Image\Myprovider
$provider = Prisma::image()->using( 'myprovider', ['api_key' => '...'] );
```

Check if a provider supports a specific method before calling it:

```php
if( Prisma::supports( 'text', 'myprovider', 'write', $config ) ) {
    // provider has a write() method
}
```

For testing, `Prisma::fake()` replaces all providers with a fake that returns
pre-built responses (see [Testing](#testing)):

```php
Prisma::fake( [TextResponse::fromText( 'Hello' )] );
```

### Available contracts

Each provider type has a set of contracts (interfaces) you can implement. A provider
only needs to implement the ones it supports. `Cancel` and `Resume` are shared by all
provider types and live in `Aimeos\Prisma\Contracts` instead of the type namespace.

#### Shared

| Contract | Method | Returns |
|----------|--------|---------|
| Cancel | `cancel( string $jobId )` | void |
| Resume | `resume( string $jobId )` | FileResponse\|TextResponse |

#### Audio

| Contract | Method | Returns |
|----------|--------|---------|
| Compose | `compose( string $prompt, array $options = [] )` | FileResponse |
| Demix | `demix( Audio $audio, int $stems, array $options = [] )` | FileResponse |
| Denoise | `denoise( Audio $audio, array $options = [] )` | FileResponse |
| Describe | `describe( Audio $audio, ?string $lang = null, array $options = [] )` | TextResponse |
| Revoice | `revoice( Audio $audio, string $voice, array $options = [] )` | FileResponse |
| Speak | `speak( string $text, ?string $voice = null, array $options = [] )` | FileResponse |
| Synthesize | `synthesize( string $prompt, array $options = [] )` | FileResponse |
| Transcribe | `transcribe( Audio $audio, ?string $lang = null, array $options = [] )` | TextResponse |
| Vectorize | `vectorize( array $audio, ?int $size = null, array $options = [] )` | VectorResponse |

#### Image

| Contract | Method | Returns |
|----------|--------|---------|
| Background | `background( Image $image, string $prompt, array $options = [] )` | FileResponse |
| Describe | `describe( Image $image, ?string $lang = null, array $options = [] )` | TextResponse |
| Detext | `detext( Image $image, array $options = [] )` | FileResponse |
| Erase | `erase( Image $image, Image $mask, array $options = [] )` | FileResponse |
| Imagine | `imagine( string $prompt, array $images = [], array $options = [] )` | FileResponse |
| Inpaint | `inpaint( Image $image, Image $mask, string $prompt, array $options = [] )` | FileResponse |
| Isolate | `isolate( Image $image, array $options = [] )` | FileResponse |
| Recognize | `recognize( Image $image, array $options = [] )` | TextResponse |
| Relocate | `relocate( Image $image, Image $bgimage, array $options = [] )` | FileResponse |
| Repaint | `repaint( Image $image, string $prompt, array $options = [] )` | FileResponse |
| Uncrop | `uncrop( Image $image, int $top, int $right, int $bottom, int $left, array $options = [] )` | FileResponse |
| Upscale | `upscale( Image $image, int $factor, array $options = [] )` | FileResponse |
| Vectorize | `vectorize( array $images, ?int $size = null, array $options = [] )` | VectorResponse |

#### Text

| Contract | Method | Returns |
|----------|--------|---------|
| Stream | `stream( string $prompt, array $files = [], array $options = [] )` | TextResponse |
| Structure | `structure( string $prompt, Schema $schema, array $files = [], array $options = [] )` | TextResponse |
| Translate | `translate( array $texts, string $to, ?string $from = null, ?string $context = null, array $options = [] )` | TextResponse |
| Vectorize | `vectorize( array $texts, ?int $size = null, array $options = [] )` | VectorResponse |
| Write | `write( string $prompt, array $files = [], array $options = [] )` | TextResponse |

#### Video

| Contract | Method | Returns |
|----------|--------|---------|
| Describe | `describe( Video $video, ?string $lang = null, array $options = [] )` | TextResponse |
| Extend | `extend( Video $video, string $prompt, array $options = [] )` | FileResponse |
| Imagine | `imagine( string $prompt, array $media = [], array $options = [] )` | FileResponse |
| Repaint | `repaint( Video $video, string $prompt, array $media = [], array $options = [] )` | FileResponse |
| Uncrop | `uncrop( Video $video, string $prompt, float $top, float $right, float $bottom, float $left, array $options = [] )` | FileResponse |
| Upscale | `upscale( Video $video, int $factor, array $options = [] )` | FileResponse |

### New provider types

Prisma resolves provider types by namespace convention — no registration or
configuration is needed. `Prisma::type('embedding')->using('openai', $config)`
works as long as the class `Aimeos\Prisma\Providers\Embedding\Openai` exists and
is autoloaded via PSR-4.

To add a new provider type, follow these steps:

**1. Define capability contracts**

Create one interface per capability in `src/Contracts/{Type}/`:

```php
namespace Aimeos\Prisma\Contracts\Embedding;

use Aimeos\Prisma\Responses\VectorResponse;

interface Embed
{
    public function embed( array $texts, ?int $size = null, array $options = [] ) : VectorResponse;
}
```

`has()` and `ensure()` look up `Contracts\{Type}\{Method}` first and fall back to
`Contracts\{Method}`, so type-independent capabilities like `Cancel` and `Resume`
work for the new type without adding an interface.

**2. Choose a response class**

Use an existing response class if it fits (`TextResponse`, `FileResponse`,
`VectorResponse`). Only create a new one if the return data shape is genuinely
different from all existing responses.

**3. Create the provider**

```php
namespace Aimeos\Prisma\Providers\Embedding;

use Aimeos\Prisma\Contracts\Embedding\Embed;
use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Providers\Base;
use Aimeos\Prisma\Responses\VectorResponse;

class Openai extends Base implements Embed
{
    public function __construct( array $config )
    {
        if( !isset( $config['api_key'] ) ) {
            throw new PrismaException( 'No API key' );
        }

        $this->header( 'Authorization', 'Bearer ' . $config['api_key'] );
        $this->baseUrl( 'https://api.openai.com' );
    }

    public function embed( array $texts, ?int $size = null, array $options = [] ) : VectorResponse
    {
        $options = $this->allowed( $options, ['model'] );

        $response = $this->client()->post( 'v1/embeddings', ['json' => [
            'model' => $options['model'] ?? 'text-embedding-3-small',
            'input' => $texts,
            'dimensions' => $size,
        ]] );

        $this->validate( $response );
        $data = $this->fromJson( $response );

        $vectors = array_map( fn( $item ) => $item['embedding'], $data['data'] ?? [] );

        return VectorResponse::fromVectors( $vectors )
            ->withUsage( $data['usage']['total_tokens'] ?? null, $data['usage'] ?? [] );
    }
}
```

If the API is OpenAI-compatible, the provider can extend a shared base class
(e.g. `Providers\Openai`) instead of `Base` directly — see [Two-level provider
pattern](#two-level-provider-pattern).

**4. Use the new type**

```php
use Aimeos\Prisma\Prisma;

$provider = Prisma::type( 'embedding' )->using( 'openai', ['api_key' => '...'] );
$response = $provider->embed( ['Hello world', 'Another text'], 256 );
```

Capability checks, `Prisma::supports()`, `Fake`, and `InteractsWithPrisma` all
work automatically for new types — no extra wiring is needed.

### Base skeleton

```php
<?php

// for Audio providers
namespace Aimeos\Prisma\Providers\Audio;
// for Image providers
namespace Aimeos\Prisma\Providers\Image;
// for Text providers
namespace Aimeos\Prisma\Providers\Text;
// for Video providers
namespace Aimeos\Prisma\Providers\Video;

use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Providers\Base;


class Myprovider extends Base implements ...
{
    public function __construct( array $config )
    {
        if( !isset( $config['api_key'] ) ) {
            throw new PrismaException( sprintf( 'No API key' ) );
        }

        // if authentication is done via headers
        $this->header( '<api key name>', $config['api_key'] );
        // base url for all requests (no paths)
        $this->baseUrl( '<provider URL>' );
    }
```

Implement one or more contracts for the chosen provider type:

```php
namespace Aimeos\Prisma\Providers\Image;

use Aimeos\Prisma\Contracts\Image\Describe;
use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Providers\Base;
use Aimeos\Prisma\Responses\TextResponse;


class Myprovider extends Base implements Describe
{
    public function describe( Image $image, ?string $lang = null, array $options = [] ) : TextResponse
    {
        // ...
    }
}
```

### Configuration

The *config()* method safely extracts string values from the config array. It returns
the default value if the key is missing or not a string:

```php
protected function config( array $config, string $key, string $default = '' ) : string
```

Use it in constructors to support custom API URLs (for self-hosted or proxy setups):

```php
public function __construct( array $config )
{
    if( !isset( $config['api_key'] ) ) {
        throw new PrismaException( 'No API key' );
    }

    $this->header( 'Authorization', 'Bearer ' . $this->config( $config, 'api_key' ) );
    $this->baseUrl( $this->config( $config, 'url', 'https://api.default.com' ) );
}
```

### System prompt

The *systemPrompt()* method returns the system prompt set by the user via
`withSystemPrompt()`. Use it when building request payloads for text providers:

```php
$payload = [
    'model' => $this->modelName( 'default-model' ),
    'messages' => [['role' => 'user', 'content' => $prompt]],
];

if( $system = $this->systemPrompt() ) {
    $payload['system'] = $system;
}
```

### Token limits

The *maxTokens()* and *thinkingBudget()* methods return the values set by the
user via `withMaxTokens()` and `withThinkingBudget()`. Use them to configure
output length and extended thinking:

```php
$payload['max_tokens'] = $this->maxTokens() ?? 4096;

if( $budget = $this->thinkingBudget() ) {
    $payload['thinking'] = ['type' => 'enabled', 'budget_tokens' => $budget];
}
```

### File types

The `Aimeos\Prisma\Files` namespace provides typed file classes. `File` is the
base class, while `Audio`, `Image` and `Video` validate the `audio/`, `image/` and
`video/` mime prefixes respectively. `Audio` also accepts `video/mp4`, `video/ogg`
and `video/webm` for audio recordings labeled with a container's video mime type.

#### Factory methods

All file classes support these static factory methods:

```php
use Aimeos\Prisma\Files\Image;

$file = Image::fromBinary( $binaryData, 'image/png' );
$file = Image::fromBase64( $base64Data, 'image/png' );
$file = Image::fromUrl( 'https://example.com/photo.jpg', 'image/jpeg' );
$file = Image::fromLocalPath( '/path/to/photo.jpg' );
$file = Image::fromStoragePath( 'photos/image.jpg', 'public', 'image/jpeg' );
$file = Image::fromStream( $stream, 'image/png' );
```

The mime type parameter is optional but recommended. If omitted, it will be
guessed from the content when accessed. URL-backed files fetch the first 64 KiB by a range request.
`fromStoragePath()` requires Laravel's storage facade. `fromUrl()` also accepts
`bool $strict = true` as its third argument.

For URLs of results returned by the API, add them to the response with `addUrl()`
instead, so they are downloaded with the handler and `withInternalHosts()` setting of
the provider (see [File response](#file-response)). Neither client options like the
API key nor middleware of the handler stack are used for downloads.

`fromStream()` retains the supplied resource without reading it. Keep the
resource open while the file object uses it. Conversion is deferred until another
representation or automatic mime detection is requested. Streams are treated as
forward-only: `stream()` returns the retained resource at its current position,
and conversion consumes and caches its remaining bytes. When no retained input
stream remains, every `stream()` call returns a fresh resource that the caller is
responsible for closing. URL files not fetched yet are downloaded into a temporary
stream on each `stream()` call instead of being kept in memory.

#### Accessors

```php
$file->binary();    // raw binary content (fetches from URL if needed)
$file->base64();    // base64-encoded content
$file->stream();    // retained input stream, or a fresh readable stream
$file->url();       // original URL (if created from URL)
$file->mimeType();  // mime type string
$file->filename();  // filename (if available)
$file->as( 'name.png' );  // set the filename
```

### Requests

The *allowed()* and *sanitize()* methods filter options to only those the API
supports. This lets callers pass parameters for multiple providers at once:

```php
// filter key/value pairs in $options and use the ones allowed by the API
$allowed = $this->allowed( $options, ['<key1>', '<key2>', /* ... */] );

// filter values to pass only allowed option values (optional)
$allowed = $this->sanitize( $allowed, ['<key1>' => ['<val1>', '<val2>', '<val3>']] );
```

The *modelName()* method returns the user's model choice or the given default:

```php
$model = $this->modelName( 'gemini-2.5-flash' );
```

The *payload()* method returns multipart parts. Its second argument accepts
`File` objects or arrays of `File` objects, keyed by form field name. It extracts
the bytes, filename and mime type itself. Build form and JSON payloads directly:

```php
// Form data request
$data = ['form_params' => $params];
// Multipart request
$data = ['multipart' => $this->payload( $params, ['image_key' => $image] )];
// JSON request
$data = ['json' => ['image_key' => array_map( fn( $image ) => $image->base64(), $images )] + $params];
```

Send the request via the Guzzle client, validate, and extract content:

```php
$response = $this->client()->post( 'relative/api/path', $data );
$this->validate( $response );
$content = $response->getBody()->getContents();
```

Full example:

```php
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Responses\TextResponse;

public function describe( Image $image, ?string $lang = null, array $options = [] ) : TextResponse
{
    $model = $this->modelName( 'flash' );
    $allowed = $this->allowed( $options, ['version'] );

    $params = ['language' => $lang, 'model' => $model] + $allowed;
    $data = ['multipart' => $this->payload( $params, ['file' => $image] )];
    $response = $this->client()->post( 'relative/api/path', $data );

    $this->validate( $response );

    $content = $this->fromJson( $response );
    return TextResponse::fromText( $content['text'] ?? '' );
}
```

### Error handling

The *validate()* method accepts all 2xx status codes, extracts the error message of
other responses from the JSON body (`error`, `error.message`, `message` or the FastAPI
`detail`), and calls *throw()* which maps status codes to typed exceptions:

| HTTP Status | Exception |
|-------------|-----------|
| 400, 409, 422 | BadRequestException |
| 401 | UnauthorizedException |
| 402 | PaymentRequiredException |
| 403 | ForbiddenException |
| 404, 410 | NotFoundException |
| 413 | SizeException |
| 429 | RateLimitException |
| 502, 503, 504 | OverloadedException |
| other | PrismaException |

All exceptions extend `PrismaException` (`Aimeos\Prisma\Exceptions` namespace).
Pass the response as third argument of *throw()* in your own *validate()* method, so
`RateLimitException::retryAfter()` contains the seconds from the `Retry-After` header.
The *retryHeader()* method reads that header.
`$this->errorMessage( $this->errorData( $response ) )` returns the error message like
*validate()* reads it, or NULL if the body contains none.
Video providers use *validate()* as well; the *validateVideoResponse()* method of the
`GeneratesVideo` trait was removed after 0.7.
Throw `FailedException` if the provider reports a failed or canceled job or if a
finished job has no results, so callers know that retrying won't succeed.

The *fromJson()* method decodes a JSON response body into an array, throwing
`PrismaException` on invalid JSON.

```php
$data = $this->fromJson( $response );
```

#### Custom error handling

Override *validate()* when the API uses a different error format or status code
mapping:

```php
use Psr\Http\Message\ResponseInterface;

protected function validate( ResponseInterface $response ) : void
{
    if( ( $status = $response->getStatusCode() ) >= 200 && $status < 300 ) {
        return;
    }

    // errorData() doesn't throw for bodies that aren't JSON, so the status decides the exception
    $data = $this->errorData( $response );
    $error = $data['errors'][0]['description'] ?? null;

    // remap status codes if needed (e.g. an API reporting rate limits as 403)
    $this->throw( $status === 403 ? 429 : $status, is_string( $error ) ? $error : $response->getReasonPhrase(), $response );
}
```

### Responses

Three response types are available: `FileResponse`, `TextResponse` and
`VectorResponse`.

#### File response

A FileResponse contains one or more file objects. The mime type is optional but
prevents guessing later:

```php
use Aimeos\Prisma\Responses\FileResponse;

$response = FileResponse::fromBinary( '...', 'image/png' );
$response = FileResponse::fromBase64( '...', 'image/png' );
$response = FileResponse::fromStream( $stream, 'image/png' );
$response = FileResponse::fromUrl( '...', 'image/png' );

// URLs returned by the API, downloaded like requests of the provider
$response = $this->fileResponse()->addUrl( '...', Image::class, 'image/png' );

$stream = $response->stream(); // close the returned resource after use
```

Add multiple files with *add()*:

```php
use Aimeos\Prisma\Files\File;

$response->add( File::fromBinary( '...', 'image/png' ) );
```

`fileResponse()` returns an empty FileResponse with the network of the provider and
`asyncResponse()` an asynchronous one (see [Async operations](#async-operations)). *addUrl()*
throws an exception for responses without a network, e.g. those created by
*FileResponse::fromAsync()* directly. *withMaxSize()* limits the downloads of the added URLs:

```php
return $this->async( $this->poll( $jobId ), 5, jobId: $jobId )->withMaxSize( 64 * 1024 * 1024 );
```

Pass the mime type to *addUrl()* if it's known, otherwise the beginning of the file is
downloaded to detect it. *formatMime()* returns the mime type of the output format sent
in the request, e.g. "png" or "mp3", or NULL for unknown formats:

```php
$response->addUrl( $url, Image::class, $this->formatMime( $request['output_format'] ) );
```

For asynchronous APIs, see the [Async operations](#async-operations) section.

#### Text response

```php
use Aimeos\Prisma\Responses\TextResponse;

$response = TextResponse::fromText( '...' );
$response->add( '...' ); // add more texts
```

Also supports *fromAsync()* — see [Async operations](#async-operations).

#### Streaming text response

Text providers implementing `Text\Stream` return a `TextResponse` backed by
`TextResponse::fromStream()`. The generator should yield live text deltas (and
tool `Step` objects when applicable), then populate the response before it
finishes:

```php
use Aimeos\Prisma\Responses\TextResponse;

return TextResponse::fromStream( function( TextResponse $response ) use ( $body ) {
    $chunks = [];
    $usage = [];
    $meta = [];

    foreach( $this->streamData( $body ) as $event ) {
        $delta = $event['delta'] ?? '';

        if( is_string( $delta ) && $delta !== '' ) {
            $chunks[] = $delta;
            yield $delta;
        }
    }

    $response->add( implode( '', $chunks ) )
        ->withUsage( $usage['total_tokens'] ?? null, $usage )
        ->withMeta( $meta );
} );
```

The inherited `streamData()` helper parses Server-Sent Events. If your provider
does not use SSE, read from the PSR-7 stream directly and keep the same
`fromStream()` response shape.

#### Vector response

A VectorResponse contains float vectors representing the input:

```php
use Aimeos\Prisma\Responses\VectorResponse;

$response = VectorResponse::fromVectors( [
    [0.27629, 0.89271, 0.98265, /* ... */],
    /* ... */
] );
```

#### Meta data

All responses support *withUsage()* and *withMeta()* for usage and meta data:

```php
$response->withUsage( // optional
    100, // used tokens, credits, etc. if available or NULL
    [] // arbitrary key/value pairs for the rest of the usage information
);
$response->withMeta( // optional
    [] // arbitrary meta data as key/value pairs, can be nested
);
```

TextResponse stores structured data from `structure()` or transcriptions:

```php
$response->withStructured( [
    // for transcriptions
    ['start' => 0.0, 'end' => 1.0, 'text' => 'This is a test.'],
    // ...
] );
```

Transcription entries must contain *start* (seconds), *end* (seconds) and *text*.
Additional key/value pairs are allowed.

FileResponse also supports *withDescription()*:

```php
$response->withDescription( '...' );
```

#### Finish reason

TextResponse supports *withReason()* to indicate why the model stopped
generating. The constants from `HasReason` are available on `TextResponse`:

| Constant | Meaning |
|----------|---------|
| `STOP` | Model finished normally |
| `LENGTH` | Hit max token limit |
| `TOOL` | Stopped for tool calls (maxSteps exhausted) |
| `CONTENT` | Blocked by safety/content filter |
| `ERROR` | Provider returned an error |
| `UNKNOWN` | Unrecognized finish reason |

```php
return TextResponse::fromText( $data['text'] ?? '' )
    ->withReason( match( $data['finish_reason'] ?? '' ) {
        'stop' => TextResponse::STOP,
        'length' => TextResponse::LENGTH,
        'tool_calls' => TextResponse::TOOL,
        'content_filter' => TextResponse::CONTENT,
        default => TextResponse::UNKNOWN,
    } );
```

#### Citations

TextResponse supports *withCitations()* for source references. Each `Citation`
has optional `title`, `url`, `text` (cited output) and `source` (verbatim quote):

```php
use Aimeos\Prisma\Values\Citation;

$citations = [];

foreach( $data['citations'] ?? [] as $cit ) {
    $citations[] = new Citation(
        title: $cit['title'] ?? null,
        url: $cit['url'] ?? null,
        text: $cit['cited_text'] ?? null,
        source: $cit['source_text'] ?? null,
    );
}

return TextResponse::fromText( $data['text'] ?? '' )
    ->withCitations( $citations );
```

#### Tool steps

TextResponse supports *withSteps()* to record tool call history. Each `Step`
contains the tool call ID, name, arguments and result:

```php
use Aimeos\Prisma\Tools\Step;

// after executing tools in toolLoop()
return TextResponse::fromText( $data['text'] ?? '' )
    ->withSteps( $allSteps );
```

Callers can inspect tool steps via `$response->steps()`, where each `Step`
provides `id()`, `name()`, `arguments()` and `result()`.

### Rate limits

The *getRateLimit()* method extracts rate limit info from standard HTTP headers
(`x-ratelimit-limit`, `x-ratelimit-remaining`, `x-ratelimit-reset`, `retry-after`).
Attach it to any response with *withRateLimit()*:

```php
$response = $this->client()->post( 'v1/chat', $data );
$this->validate( $response );
$data = $this->fromJson( $response );

return TextResponse::fromText( $data['text'] ?? '' )
    ->withRateLimit( $this->getRateLimit( $response ) );
```

The `RateLimit` value object provides these accessors:

```php
$rateLimit = $response->rateLimit();
$rateLimit?->limit();       // request limit (int or null)
$rateLimit?->remaining();   // remaining requests (int or null)
$rateLimit?->reset();       // reset timestamp (string or null)
$rateLimit?->retryAfter();  // retry after seconds (int or null)
```

### Structured output

Text providers can implement the `Structure` contract to return data matching
a defined schema.

#### Schema

The `Schema` class defines the expected JSON output structure using a fluent API:

```php
use Aimeos\Prisma\Schema\Schema;

$schema = Schema::for( 'person', [
    'name' => Schema::string()->description( 'Full name' )->required(),
    'age' => Schema::integer()->description( 'Age in years' ),
    'tags' => Schema::array()->items( Schema::string() ),
    'address' => Schema::object( [
        'city' => Schema::string()->required(),
        'zip' => Schema::string(),
    ] ),
] );
```

You can also create a schema from an existing JSON Schema array:

```php
$schema = Schema::fromArray( 'person', $jsonSchemaArray );
```

Available type builders:

| Type | Builder | Type-specific methods |
|------|---------|---------------------|
| string | `Schema::string()` | `min()`, `max()`, `pattern()`, `format()`, `default()` |
| integer | `Schema::integer()` | `min()`, `max()`, `default()` |
| number | `Schema::number()` | `min()`, `max()`, `default()` |
| boolean | `Schema::boolean()` | `default()` |
| array | `Schema::array()` | `items()`, `min()`, `max()`, `unique()`, `default()` |
| object | `Schema::object()` | `withoutAdditionalProperties()`, `default()` |

All types share these methods: `description()`, `title()`, `required()`, `nullable()`, `enum()`.

The `enum()` method accepts either an array of values or a `BackedEnum` class name:

```php
Schema::string()->enum( ['draft', 'published', 'archived'] );
Schema::string()->enum( StatusEnum::class );
```

Schema instance methods:

```php
$schema->toArray();    // full JSON Schema array
$schema->toString();   // JSON string
$schema->filter( ['type', 'description', 'properties', 'required', 'items'] );  // filtered schema
$schema->name();       // schema name
$schema->strict();     // enable strict mode
$schema->isStrict();   // check strict mode
```

The *filter()* method keeps only specified keys (recursively). This is useful for
APIs that reject unknown JSON Schema fields.

#### Implementing structure()

For APIs with native structured output support:

```php
use Aimeos\Prisma\Schema\Schema;
use Aimeos\Prisma\Responses\TextResponse;

public function structure( string $prompt, Schema $schema, array $files = [], array $options = [] ) : TextResponse
{
    $allowed = $this->allowed( $options, ['temperature'] );
    $model = $this->modelName( 'default-model' );

    $payload = [
        'model' => $model,
        'messages' => [['role' => 'user', 'content' => $prompt]],
        'response_format' => [
            'type' => 'json_schema',
            'json_schema' => [
                'name' => $schema->name(),
                'schema' => $schema->toArray(),
                'strict' => $schema->isStrict(),
            ],
        ],
    ] + $allowed;

    $response = $this->client()->post( 'v1/chat/completions', ['json' => $payload] );
    $this->validate( $response );
    $data = $this->fromJson( $response );

    $text = $data['choices'][0]['message']['content'] ?? '';
    $structured = $this->parseJson( $text );

    return TextResponse::fromText( $text )->withStructured( $structured );
}
```

For APIs without native support, use prompt engineering as a fallback:

```php
$schemaPrompt = $prompt
    . "\n\nRespond with ONLY valid JSON matching this schema:\n"
    . $schema->toString();

// ... send $schemaPrompt to the API ...

$text = $data['text'] ?? '';
$structured = $this->parseJson( $text );

return TextResponse::fromText( $text )->withStructured( $structured );
```

### Tool support

Text providers that support tool calling need the `CallsTools` trait in their
mid-level base class.

#### Available methods

| Method | Purpose |
|--------|---------|
| `toolLoop( TextResponse $res, array $messages, Closure $turn, Closure $parse, Closure $append )` | Run the tool loop until no more tool calls or `maxSteps()`; yields text deltas and `Step` objects, adds texts, steps and rate limit to `$res` and returns the last result |
| `execStream( array $toolCalls, array &$calls )` | Execute tool calls with a per-request call budget, yielding `Step` objects before and after execution; returns completed steps |
| `tools()` | Returns user-provided tool adapters |
| `providerTools()` | Returns built-in provider tool adapters |
| `toolChoice()` | Returns tool choice setting (`self::AUTO`, `self::REQUIRED`, `self::NONE`) |
| `maxSteps()` | Returns max tool loop iterations |
| `concurrency()` | Returns concurrency strategy for parallel tool execution |

#### Methods to implement

Each provider must implement these three methods to match its API format:

```php
// Format tools array for the API
protected function toolsParam() : array
{
    $tools = [];

    foreach( $this->tools() as $tool ) {
        $tools[] = [
            'type' => 'function',
            'function' => [
                'name' => $tool->name(),
                'description' => $tool->description(),
                'parameters' => $tool->schema()->toArray(),
            ],
        ];
    }

    return $tools;
}


// Extract tool calls from API response
protected function toolCalls( array $result ) : array
{
    $toolCalls = [];

    foreach( $result['choices'][0]['message']['tool_calls'] ?? [] as $call ) {
        $toolCalls[] = [
            'id' => $call['id'] ?? null,
            'name' => $call['function']['name'] ?? '',
            'arguments' => $this->jsonArgs( $call['function']['arguments'] ?? null ),
        ];
    }

    return $toolCalls;
}


// Format tool results as messages for the next API call
protected function toolResults( array $results ) : array
{
    $messages = [];

    foreach( $results as $step ) {
        $messages[] = [
            'role' => 'tool',
            'tool_call_id' => $step->id(),
            'content' => $step->result(),
        ];
    }

    return $messages;
}
```

#### Tool loop pattern

The shared *toolLoop()* sends the request, checks for tool calls, executes them,
appends the results, and repeats until no more tool calls or `maxSteps()` is
reached. You only supply three closures: one sending a turn, one parsing the
texts and tool calls from its result, and one appending the result and tool
steps to the messages:

```php
public function write( string $prompt, array $files = [], array $options = [] ) : TextResponse
{
    $messages = [['role' => 'user', 'content' => $prompt]];

    return TextResponse::fromStream( fn( TextResponse $res ) => $this->run( $res, $messages, $options ) )->resolve();
}


private function run( TextResponse $res, array $messages, array $options ) : \Generator
{
    $turn = function( int $step, array $messages, ?RateLimit &$rateLimit ) use ( $options ) {
        $params = ['model' => $this->modelName( 'default-model' ), 'messages' => $messages] + $options;

        if( $tools = $this->toolsParam() ) {
            $params['tools'] = $tools;
            $params['tool_choice'] = $step === 1 ? $this->toolChoice() : self::AUTO;
        }

        return $this->turn( 'v1/chat/completions', $params, null, $rateLimit );
    };

    $result = yield from $this->toolLoop( $res, $messages, $turn,
        // return no empty texts, so a tool-only turn keeps the partial answer of the previous one
        fn( array $result ) => [array_filter( [(string) ( $result['choices'][0]['message']['content'] ?? '' )], 'strlen' ), $this->toolCalls( $result )],
        fn( array $messages, array $result, array $steps ) => array_merge(
            $messages, [$result['choices'][0]['message'] ?? []], $this->toolResults( $steps )
        )
    );

    $res->withReason( $this->toolCalls( $result ) ? TextResponse::TOOL : TextResponse::STOP );
}
```

*resolve()* drains the generator, so `write()` returns the final response.
To support `stream()` as well, return the same response without *resolve()* and
pass a reader instead of `null` to *turn()*. It gets the open response body,
yields the text deltas and returns the reassembled result, so the same loop
backs both methods (see the built-in providers).

#### Provider tools

Map built-in provider tools (web search, code execution) using
`mapProviderTools()` with a static map:

```php
private static array $providerToolMap = [
    'web_search' => [
        'type' => 'web_search',
        'options' => ['allowed_domains', 'search_context_size'],
    ],
    'code_execution' => [
        'type' => 'code_interpreter',
    ],
];


protected function toolsParam() : array
{
    $tools = [];

    foreach( $this->tools() as $tool ) {
        $tools[] = [
            'type' => 'function',
            'function' => [
                'name' => $tool->name(),
                'description' => $tool->description(),
                'parameters' => $tool->schema()->toArray(),
            ],
        ];
    }

    return array_merge( $tools, $this->mapProviderTools( self::$providerToolMap ) );
}
```

### Async operations

For APIs that require polling, both FileResponse and TextResponse support
*fromAsync()* with this shared signature:

```php
public static function fromAsync( \Closure $closure, int $retry = 5, int $timeout = 0, ?string $jobId = null ) : static
```

The closure receives the response object and returns `true` when ready or
`false` to keep polling. `$retry` is the sleep interval in seconds, which queue
jobs get from the response's `retryAfter()` method to delay the next poll. `$timeout`
limits the complete polling lifecycle; zero disables the deadline. `$jobId` is the
provider job ID returned by the response's `jobId()` method. Providers create async
file responses with `$this->asyncResponse()`, which takes the same arguments and sets the network
of the provider, so the closure can add the result URLs with *addUrl()*.

If the API estimates how long the job takes, pass that estimate to
`$response->withRetry( $seconds )` in the polling closure, so waiting queue jobs and
polling loops use the interval of the provider instead of the initial one. A polling
closure that throws a `FailedException` isn't called again because a failed job doesn't
change any more; `ready()` and the response accessors throw the same exception instead.
Other exceptions aren't kept, so the next `ready()` call polls again, e.g. after a network
error. Unknown or expired jobs throw a `NotFoundException` instead of a `FailedException`
because they may have succeeded before, and callers stop polling them. Blocking accessors
only keep polling after a `RateLimitException` and the response's `retryAfter()` returns
the seconds from the `Retry-After` header then; all other exceptions are thrown to the caller.

The third argument changed from an optional sleep closure in 0.5/0.6 to an
integer timeout. Replace `fromAsync( $poll, 5, $sleep )` with
`fromAsync( $poll, 5, 900 )` for a 900-second deadline, or omit the third argument
for no deadline. Tests can override protected `sleepAsync( int $seconds ) : void`
in a response subclass.

Typical pattern — a separate method returning the polling closure:

```php
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Responses\FileResponse;

public function imagine( string $prompt, array $images = [], array $options = [] ) : FileResponse
{
    $response = $this->client()->post( 'v1/generate', ['json' => ['prompt' => $prompt]] );
    $this->validate( $response );
    $data = $this->fromJson( $response );

    return $this->async( $this->download( $data['polling_url'] ?? '' ), 2 );
}


protected function download( string $url ) : \Closure
{
    $client = $this->client();

    return function( FileResponse $fr ) use ( $client, $url ) : bool {
        $response = $client->get( $url );
        $data = json_decode( $response->getBody()->getContents(), true ) ?: [];

        if( ( $data['status'] ?? '' ) !== 'Ready' ) {
            return false;
        }

        $fr->addUrl( $data['url'] ?? '', Image::class );
        return true;
    };
}
```

The same pattern works for TextResponse:

```php
use Aimeos\Prisma\Responses\TextResponse;

return TextResponse::fromAsync( function( TextResponse $tr ) use ( $client, $id ) : bool {
    $response = $client->get( "v1/jobs/{$id}" );
    $data = json_decode( $response->getBody()->getContents(), true ) ?: [];

    if( ( $data['status'] ?? '' ) !== 'COMPLETED' ) {
        return false;
    }

    $tr->add( $data['text'] ?? '' );
    return true;
}, 3 );
```

Use `$response->ready()` for a single status check without a polling loop or
sleep; the polling closure's HTTP request still blocks. Accessing content
(`files()`, `text()`) blocks until the operation completes. `ready()` only tracks
async polling: streamed text responses are ready immediately and must be consumed
via `stream()` or a text accessor to assemble their content.

#### Resuming jobs

Pending responses can't be serialized because they contain the polling closure, so
they can only be continued in another process, e.g. a queue job, if the provider can
resume them by their job ID. Pass the job ID to `fromAsync()` and implement the
`Resume` contract. Let the submitting method end with
`resume()`, so both use the same polling code. Throw a `BadRequestException` in
`resume()` if the job ID is empty or doesn't match the format of the provider's job
IDs, so submit responses without a job ID fail and IDs passed by callers aren't
polled:

```php
use Aimeos\Prisma\Contracts\Resume;
use Aimeos\Prisma\Exceptions\BadRequestException;
use Aimeos\Prisma\Responses\FileResponse;

public function imagine( string $prompt, array $media = [], array $options = [] ) : FileResponse
{
    $response = $this->client()->post( 'v1/videos', ['json' => ['prompt' => $prompt]] );
    $this->validate( $response );
    $data = $this->fromJson( $response );

    return $this->resume( $data['id'] ?? '' );
}


public function resume( string $jobId ) : FileResponse
{
    // IDs only, no empty ones, dot segments or queries to reach other endpoints
    if( !preg_match( '#^\w[\w.-]*$#D', $jobId ) ) {
        throw new BadRequestException( 'Invalid job ID' );
    }

    return $this->async( $this->poll( $jobId ), 5, jobId: $jobId );
}
```

The job ID is passed back by callers and sent with your API credentials, so match
the whole job ID with an anchored pattern (`^...$` with the `D` modifier) before using
it in a request URL. The pattern above accepts IDs like `task-1` or `job.1`, but no
slashes, queries or `.` and `..` segments, which would reach other endpoints of the
API. If the job ID is a status path, match the complete path instead, e.g.
`'#^operations/\w[\w.-]*$#D'`. For opaque IDs without a known format, use
`$jobId = $this->jobId( $jobId );` of the base class, which rejects empty IDs and the
relative segments that escape the endpoint when the request URL is resolved.

`Resume::resume()` returns a `FileResponse` or a `TextResponse`, so declare the
response type your provider returns, e.g. `: FileResponse` for generated files or
`: TextResponse` for transcriptions. Implement `Resume` only if the job ID alone is
enough to poll the job: either an ID
the status URL is built from, or the full status URL if `resume()` only accepts URLs
the API credentials can be sent to. *jobUrl()* checks if a URL uses the scheme, host
and port of the configured base URL, or an HTTPS host matching the passed regular
expression, e.g. for regional hosts, and if the end of its path matches the endpoint
pattern. List the API hosts only, not the whole domain, because other subdomains like
documentation or status pages are often run by third parties:

```php
$uri = $this->jobUrl( $jobId, '#/v\d+/get_result$#D', '#^api(\.[a-z0-9-]+)?\.bfl\.ai$#D', 'Invalid polling URL' );
```

It returns the validated URL or throws a `BadRequestException`. The endpoint pattern
only matches the end of the path, so API gateways that add a path prefix still work.

Disable redirects when requesting such URLs, e.g. with `['allow_redirects' => false]`.

Update the response meta data with each status response, e.g. with
`$response->withMeta( $data )`, so callers can show the progress of pending jobs.

If the API can cancel jobs, implement the `Cancel` contract using the same job ID
as `resume()`. Validate the response, so jobs that can't be
canceled anymore throw an exception, and let the polling closure throw a
`FailedException` for canceled jobs.

### OpenAI-compatible APIs

The `OpenaiApi` trait provides ready-made methods for OpenAI-compatible APIs,
handling the full request/response cycle including tool loops:

| Method | Purpose |
|--------|---------|
| `completions()` | Chat completions with tool loop |
| `streamCompletions()` | Streaming chat completions with tool loop |
| `responses()` | OpenAI Responses API with tool loop |
| `streamResponses()` | Streaming Responses API with tool loop |
| `structuredCompletions()` | Completions with JSON schema response format |
| `structuredResponses()` | Responses API with JSON schema format |
| `content()` | Build content blocks from prompt and files |
| `messages()` | Build messages array with optional system prompt |
| `toolsParam()` | Format tools in OpenAI function calling format |
| `toolCalls()` | Extract tool calls from completions response |

Use both `CallsTools` and `OpenaiApi` traits in the mid-level base:

```php
<?php

namespace Aimeos\Prisma\Providers;

use Aimeos\Prisma\Concerns\CallsTools;
use Aimeos\Prisma\Concerns\OpenaiApi;
use Aimeos\Prisma\Exceptions\PrismaException;


class Myprovider extends Base
{
    use CallsTools;
    use OpenaiApi;

    public function __construct( array $config )
    {
        if( !isset( $config['api_key'] ) ) {
            throw new PrismaException( 'No API key' );
        }

        $this->header( 'Authorization', 'Bearer ' . $this->config( $config, 'api_key' ) );
        $this->baseUrl( $this->config( $config, 'url', 'https://api.myprovider.com' ) );
    }
}
```

The text provider becomes minimal:

```php
<?php

namespace Aimeos\Prisma\Providers\Text;

use Aimeos\Prisma\Contracts\Text\Stream;
use Aimeos\Prisma\Contracts\Text\Structure;
use Aimeos\Prisma\Contracts\Text\Write;
use Aimeos\Prisma\Providers\Myprovider as Base;
use Aimeos\Prisma\Responses\TextResponse;
use Aimeos\Prisma\Schema\Schema;


class Myprovider extends Base implements Stream, Structure, Write
{
    public function stream( string $prompt, array $files = [], array $options = [] ) : TextResponse
    {
        $options = $this->allowed( $options, ['temperature', 'top_p'] );
        $messages = $this->messages( $this->content( $prompt, $files ) );

        return $this->streamCompletions( 'v1/chat/completions', 'default-model', $messages, $options );
    }


    public function structure( string $prompt, Schema $schema, array $files = [], array $options = [] ) : TextResponse
    {
        $mode = $options['mode'] ?? null;
        $options = $this->allowed( $options, ['temperature', 'top_p'] );

        return $this->structuredCompletions(
            'v1/chat/completions', 'default-model',
            $prompt, $files, $schema, $options, $mode
        );
    }


    public function write( string $prompt, array $files = [], array $options = [] ) : TextResponse
    {
        $options = $this->allowed( $options, ['temperature', 'top_p'] );

        return $this->completions(
            'v1/chat/completions', 'default-model',
            $this->messages( $this->content( $prompt, $files ) ),
            $options
        );
    }
}
```

### Two-level provider pattern

When a provider serves multiple types and needs shared helpers, use a
two-level pattern instead of extending `Base` directly:

```
Providers/Base.php              (framework base, all providers)
    Providers/Myprovider.php        (shared: auth, helpers)
        Providers/Text/Myprovider.php   (implements Write, Structure)
        Providers/Audio/Myprovider.php  (implements Speak, Transcribe)
```

Mid-level base with shared authentication and helpers:

```php
<?php

namespace Aimeos\Prisma\Providers;

use Aimeos\Prisma\Exceptions\PrismaException;


class Myprovider extends Base
{
    public function __construct( array $config )
    {
        if( !isset( $config['api_key'] ) ) {
            throw new PrismaException( 'No API key' );
        }

        $this->header( 'Authorization', 'Bearer ' . $this->config( $config, 'api_key' ) );
        $this->baseUrl( $this->config( $config, 'url', 'https://api.myprovider.com' ) );
    }


    protected function content( string $prompt, array $files ) : array
    {
        // shared logic for building content blocks from prompt and files
        $parts = [['type' => 'text', 'text' => $prompt]];

        foreach( $files as $file ) {
            $parts[] = ['type' => 'image', 'data' => $file->base64()];
        }

        return $parts;
    }
}
```

Type-specific subclass:

```php
<?php

namespace Aimeos\Prisma\Providers\Text;

use Aimeos\Prisma\Contracts\Text\Write;
use Aimeos\Prisma\Providers\Myprovider as Base;
use Aimeos\Prisma\Responses\TextResponse;


class Myprovider extends Base implements Write
{
    public function write( string $prompt, array $files = [], array $options = [] ) : TextResponse
    {
        $allowed = $this->allowed( $options, ['temperature', 'top_p'] );

        $payload = [
            'model' => $this->modelName( 'default-model' ),
            'messages' => [['role' => 'user', 'content' => $this->content( $prompt, $files )]],
        ] + $allowed;

        if( $system = $this->systemPrompt() ) {
            $payload['system'] = $system;
        }

        $response = $this->client()->post( 'v1/chat', ['json' => $payload] );
        $this->validate( $response );
        $data = $this->fromJson( $response );

        return TextResponse::fromText( $data['choices'][0]['message']['content'] ?? '' )
            ->withUsage( $data['usage']['total_tokens'] ?? null, $data['usage'] ?? [] )
            ->withRateLimit( $this->getRateLimit( $response ) );
    }
}
```

### Examples

#### Audio / Image / Video provider

Audio, Image and Video providers follow the same pattern — only the namespace,
contract, file class and method signature differ:

```php
<?php

namespace Aimeos\Prisma\Providers\Image; // or Audio, Video

use Aimeos\Prisma\Contracts\Image\Describe; // or Audio\Describe, Video\Describe
use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\Image; // or Audio, Video
use Aimeos\Prisma\Providers\Base;
use Aimeos\Prisma\Responses\TextResponse;


class Myprovider extends Base implements Describe
{
    public function __construct( array $config )
    {
        if( !isset( $config['api_key'] ) ) {
            throw new PrismaException( 'No API key' );
        }

        $this->header( 'x-api-key', $config['api_key'] );
        $this->baseUrl( 'https://ai.com' );
    }


    public function describe( Image $image, ?string $lang = null, array $options = [] ) : TextResponse
    {
        $allowed = $this->allowed( $options, ['version'] );
        $model = $this->modelName( 'flash' );

        $params = ['language' => $lang, 'model' => $model] + $allowed;
        $data = ['multipart' => $this->payload( $params, ['file' => $image] )];
        $response = $this->client()->post( 'relative/api/path', $data );

        $this->validate( $response );

        $data = $this->fromJson( $response );

        return TextResponse::fromText( $data['text'] ?? '' )
            ->withStructured( $data['segments'] ?? [] )
            ->withUsage( $data['usage']['total'] ?? null, $data['usage'] ?? [] )
            ->withMeta( $data['meta'] ?? [] );
    }
}
```

#### Text provider

```php
<?php

namespace Aimeos\Prisma\Providers\Text;

use Aimeos\Prisma\Contracts\Text\Translate;
use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Providers\Base;
use Aimeos\Prisma\Responses\TextResponse;


class Myprovider extends Base implements Translate
{
    public function __construct( array $config )
    {
        if( !isset( $config['api_key'] ) ) {
            throw new PrismaException( 'No API key' );
        }

        $this->header( 'Authorization', 'Bearer ' . $config['api_key'] );
        $this->baseUrl( 'https://ai.com' );
    }


    public function translate( array $texts, string $to, ?string $from = null, ?string $context = null, array $options = [] ) : TextResponse
    {
        $payload = [
            'texts' => $texts,
            'target_lang' => $to,
            'source_lang' => $from,
        ] + $this->allowed( $options, ['formality'] );

        $response = $this->client()->post( '/v1/translate', ['json' => $payload] );
        $this->validate( $response );

        $data = $this->fromJson( $response );
        $translated = array_map( fn( $item ) => $item['text'] ?? '', $data ?? [] );

        return TextResponse::fromTexts( $translated )
            ->withUsage( $data['usage']['total'] ?? 0, $data['usage'] ?? [] )
            ->withMeta( $data['meta'] ?? [] );
    }
}
```

### Testing

#### InteractsWithPrisma trait

The shipped `Aimeos\Prisma\Testing\InteractsWithPrisma` trait provides a mocked
HTTP layer that works with any test framework. Inside the Prisma repository,
`Tests\MakesPrismaRequests` wraps it with PHPUnit's `assertPrismaRequest()` helper;
the `Tests` namespace is not autoloaded for Composer consumers.

| Method | Purpose |
|--------|---------|
| `prisma( string $type, string $name, array $config )` | Set up a provider with mocked HTTP |
| `response( string\|array $body, array $headers, int $status, string $reason )` | Queue a fake HTTP response, returns Provider |
| `requests()` | Get all recorded HTTP requests |
| `provider()` | Access the underlying provider instance |
| `requested( callable $matcher )` | Return the first matching request/options entry, or null |
| `streamResponse( array $events, array $headers = [] )` | Queue an SSE response, returns Provider |

```php
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Testing\InteractsWithPrisma;
use PHPUnit\Framework\TestCase;

class MyproviderTest extends TestCase
{
    use InteractsWithPrisma;

    public function testDescribe() : void
    {
        $this->prisma( 'image', 'myprovider', ['api_key' => 'test'] );

        $result = $this->response( ['text' => 'A photo of a cat'] )
            ->describe( Image::fromBinary( 'image bytes', 'image/png' ) );

        $this->assertEquals( 'A photo of a cat', $result->text() );

        $this->assertNotNull( $this->requested( function( $request, $options ) {
            return str_contains( $request->getUri()->getPath(), 'relative/api/path' );
        } ) );
    }
}
```

Queue multiple responses for tool loops or async polling:

```php
$this->prisma( 'text', 'myprovider', ['api_key' => 'test'] );

$this->response( ['status' => 'pending'] );
$result = $this->response( ['text' => 'Done'] )
    ->write( 'Hello' );
```

#### Fake provider

The `Fake` provider returns pre-built responses without HTTP, validating
method names against a real provider:

```php
use Aimeos\Prisma\Providers\Fake;
use Aimeos\Prisma\Responses\TextResponse;

$fake = new Fake( [
    TextResponse::fromText( 'Hello' ),
    TextResponse::fromText( 'World' ),
] );

$fake->use( new \Aimeos\Prisma\Providers\Text\Myprovider( ['api_key' => 'test'] ) );

$result = $fake->write( 'prompt' );  // TextResponse containing "Hello"
$result = $fake->write( 'prompt' );  // TextResponse containing "World"
```

A queued exception is thrown by the call itself. To test code polling asynchronous
jobs, e.g. queue jobs using `resume()`, fake pending jobs with *fromAsync()*: its
closure returns `false` while the job is pending or throws the exception `ready()`
should throw. Methods without a return value like `cancel()` still consume a queued
response, so queue `null` for them:

```php
use Aimeos\Prisma\Exceptions\FailedException;
use Aimeos\Prisma\Prisma;
use Aimeos\Prisma\Responses\FileResponse;

$fake = Prisma::fake( [
    FileResponse::fromAsync( fn() => false, 10, jobId: 'job-1' ), // pending, retryAfter() is 10
    FileResponse::fromAsync( fn() => throw new FailedException( 'Failed' ), jobId: 'job-1' ),
    FileResponse::fromBinary( 'video bytes', 'video/mp4' ),        // ready
    null,                                                          // cancel()
] );

// run the code under test, then check the calls
$fake->assertCalled( 'resume', fn( array $args ) => $args[0] === 'job-1' );
```

When using `Prisma::fake()` instead of constructing `Fake` directly, call
`Prisma::reset()` in test teardown to clear its process-global state. Provider
construction still runs, so supply the configuration required by the real provider.

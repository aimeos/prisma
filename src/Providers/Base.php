<?php

namespace Aimeos\Prisma\Providers;

use Aimeos\Prisma\Concerns\HasHttpClient;
use Aimeos\Prisma\Concerns\HasHttpResponse;
use Aimeos\Prisma\Concerns\HasHttpStream;
use Aimeos\Prisma\Concerns\HasMessages;
use Aimeos\Prisma\Concerns\HasModel;
use Aimeos\Prisma\Concerns\HasSystemPrompt;
use Aimeos\Prisma\Concerns\HasTokens;
use Aimeos\Prisma\Concerns\HasTools;
use Aimeos\Prisma\Contracts\Provider;
use Aimeos\Prisma\Exceptions\BadRequestException;
use Aimeos\Prisma\Exceptions\FailedException;
use Aimeos\Prisma\Exceptions\NotFoundException;
use Aimeos\Prisma\Exceptions\NotImplementedException;
use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\Audio;
use Aimeos\Prisma\Files\File;
use Aimeos\Prisma\Http\Network;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Psr7\FnStream;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriComparator;
use GuzzleHttp\Psr7\UriResolver;
use GuzzleHttp\Psr7\Utils;
use Psr\Http\Message\ResponseInterface;


/**
 * Abstract base class for all AI providers.
 *
 * Provides common functionality for HTTP communication, model selection,
 * system prompts, tool handling, and request/response processing.
 * Concrete providers extend this class and implement capability-specific
 * contracts (e.g. Text\Write, Image\Generate, Audio\Speech).
 */
abstract class Base implements Provider
{
    use HasHttpClient;
    use HasHttpResponse;
    use HasHttpStream;
    use HasMessages;
    use HasModel;
    use HasSystemPrompt;
    use HasTokens;
    use HasTools;


    protected const GEN = 'generation';

    /** Maximum time for downloading a result file in seconds unless the client timeout is longer */
    private const FILE_TIMEOUT = 600;
    protected const STRUCT = 'structured';


    /** @var array<string, array<string, mixed>> */
    protected const PROVIDER_TOOL_MAP = [];

    /** @var array<int, string> Tool choices supported by the provider, all are sent if empty */
    protected const TOOL_CHOICES = [];

    /** Mime types of the output formats requested from providers */
    private const FORMATS = [
        'flac' => 'audio/flac', 'jpeg' => 'image/jpeg', 'jpg' => 'image/jpeg', 'mp3' => 'audio/mpeg',
        'ogg' => 'audio/ogg', 'png' => 'image/png', 'wav' => 'audio/wav', 'webp' => 'image/webp',
    ];

    /** Maximum polling time of asynchronous jobs in seconds, 0 for no limit */
    protected int $pollTimeout = 900;


    /**
     * Create a new provider instance with the given configuration.
     *
     * @param array<string, mixed> $config Provider configuration
     */
    abstract public function __construct( array $config );


    /**
     * Handles calls to undefined methods.
     *
     * @param array<int, mixed> $arguments Method arguments
     */
    public function __call( string $method, array $arguments ) : mixed
    {
        throw new NotImplementedException( sprintf( '"%1$s" does not implement "%2$s"', get_class( $this), $method ) );
    }


    /**
     * Ensures that the provider implements the given method.
     *
     * @param string $method Method name to check (e.g. 'stream', 'generate')
     * @return static Same provider instance for fluent calls
     * @throws \Aimeos\Prisma\Exceptions\NotImplementedException If the method is not implemented
     */
    public function ensure( string $method ) : static
    {
        if( !$this->has( $method ) ) {
            throw new NotImplementedException( sprintf( '"%1$s" does not implement "%2$s"', get_class( $this ), $method ) );
        }

        return $this;
    }


    /**
     * Tests if the provider implements the given method.
     *
     * @param string $method Method name to check (e.g. 'stream', 'generate')
     * @return bool TRUE if the capability is implemented, FALSE otherwise
     */
    public function has( string $method ) : bool
    {
        // method names only, namespaced names would resolve to contracts of other types
        if( !ctype_alpha( $method ) ) {
            return false;
        }

        $type = current( array_slice( explode( '\\', get_class( $this ) ), -2, 1 ) );
        $name = '\\Aimeos\\Prisma\\Contracts\\' . $type . '\\' . ucfirst( $method );
        $shared = 'Aimeos\\Prisma\\Contracts\\' . ucfirst( $method );

        // Contracts\Provider is implemented by all providers and isn't a capability
        if( !interface_exists( $name ) && strcasecmp( $shared, Provider::class ) !== 0 ) {
            $name = $shared;
        }

        return interface_exists( $name ) && $this instanceof $name;
    }


    /**
     * Filters options to only include allowed keys.
     *
     * @param array<string, mixed> $options All options
     * @param array<int, string> $allowed Allowed option keys
     * @return array<string, mixed> Filtered options
     */
    protected function allowed( array $options, array $allowed ) : array
    {
        return array_intersect_key( $options, array_flip( $allowed ) );
    }


    /**
     * Returns the API key from the provider configuration.
     *
     * @param array<string, mixed> $config Provider configuration
     * @return string API key
     * @throws PrismaException If no API key is configured
     */
    protected function apiKey( array $config ) : string
    {
        if( !isset( $config['api_key'] ) ) {
            throw new PrismaException( 'No API key' );
        }

        return $this->config( $config, 'api_key' );
    }


    /**
     * Sets the API key as bearer token and the base URL from the configuration.
     *
     * @param array<string, mixed> $config Provider configuration with "api_key" and optional "url"
     * @param string $url Default base URL
     * @throws PrismaException If the API key is missing
     */
    protected function bearer( array $config, string $url ) : void
    {
        $this->header( 'Authorization', 'Bearer ' . $this->apiKey( $config ) );
        $base = $this->config( $config, 'url', $url );

        // paths are relative to default URLs ending with a slash, so custom URLs need one too
        $this->baseUrl( str_ends_with( $url, '/' ) ? rtrim( $base, '/' ) . '/' : $base );
    }


    /**
     * Extracts a string value from a config array.
     *
     * @param array<string, mixed> $config Configuration array
     * @param string $key Configuration key
     * @param string $default Default value
     * @return string Configuration value as string
     */
    protected function config( array $config, string $key, string $default = '' ) : string
    {
        return isset( $config[$key] ) && is_string( $config[$key] ) ? $config[$key] : $default;
    }


    /**
     * Downloads the result file of a job from the API into a temporary stream.
     *
     * Large files are kept on disk instead of in memory. Missing and oversized files won't change,
     * so the job fails instead of being polled again. Other errors, e.g. rate limits or incomplete
     * and overlong transfers, are temporary and throw other exceptions.
     *
     * @param string $path Path of the file relative to the base URL
     * @param int $limit Maximum file size in bytes
     * @return array{resource, string} Temporary stream at the beginning of the file and its content type
     * @throws FailedException If the file doesn't exist or exceeds the maximum size
     * @throws PrismaException If the download failed for another reason
     */
    protected function fetchFile( string $path, int $limit ) : array
    {
        // request options replace the client options instead of being merged
        ['curl' => $curl, 'timeout' => $timeout] = $this->clientOptions + ['curl' => [], 'timeout' => 0];

        $size = 0;
        $failed = fn() => new FailedException( 'File exceeds the maximum allowed size of ' . $limit . ' bytes' );
        $body = Utils::streamFor( $file = Utils::tryFopen( 'php://temp', 'w+b' ) );

        // curl aborts the transfer if not all data is written
        $sink = FnStream::decorate( $body, ['write' => function( string $data ) use ( $file, $limit, &$size ) : int {
            return ( $size += strlen( $data ) ) > $limit ? 0 : (int) fwrite( $file, $data );
        }] );

        try
        {
            $response = $this->follow( $path, [
                'timeout' => $timeout ? max( $timeout, self::FILE_TIMEOUT ) : 0,
                // curl has no read timeout, so abort transfers slower than 1 KiB/s instead, including the wait for the first byte
                'curl' => $curl + [CURLOPT_LOW_SPEED_LIMIT => 1024, CURLOPT_LOW_SPEED_TIME => (int) max( $timeout, 60 )],
                // retried requests write into the same file
                'on_headers' => function() use ( $file, &$size ) : void {
                    $size = 0;
                    ftruncate( $file, 0 );
                    rewind( $file );
                },
                'sink' => $sink,
            ] );

            // handlers of the application may return another response than the one written to the sink, e.g. from a cache
            if( ( $content = $response->getBody() ) !== $sink )
            {
                $copy = Utils::streamFor( $file = Utils::tryFopen( 'php://temp', 'w+b' ) );
                $content->isSeekable() && $content->rewind();
                Utils::copyToStream( $content, $copy, min( $limit, PHP_INT_MAX - 1 ) + 1 );

                $size = $copy->tell();
                $body = $copy;
            }
        }
        catch( GuzzleException | \InvalidArgumentException | \RuntimeException $e )
        {
            // without previous exception because it contains the URL, which can be a signed one after redirects
            throw $size > $limit ? $failed() : new PrismaException( 'File download failed: ' . Network::redact( $e->getMessage() ) );
        }

        if( $size > $limit ) {
            throw $failed();
        }

        $body->rewind();

        try {
            $this->validate( $response->withBody( $body ) );
        } catch( NotFoundException $e ) {
            throw new FailedException( $e->getMessage() );
        }

        // not all handlers report dropped connections
        if( !$size || $size < (int) $response->getHeaderLine( 'Content-Length' ) ) {
            throw new PrismaException( 'File download is incomplete' );
        }

        $body->detach(); // the stream object would close the file
        return [$file, $response->getHeaderLine( 'Content-Type' )];
    }


    /**
     * Sends a GET request and follows up to three redirects without sending credentials to other hosts.
     *
     * Guzzle removes the "Authorization" and "Cookie" headers only, but credentials can be part of other
     * headers, client options and the middleware of the handler stack too.
     *
     * @param string $path Path relative to the base URL
     * @param array<string, mixed>&array{curl: array<int, mixed>} $options Request options
     * @return ResponseInterface HTTP response
     * @throws PrismaException If a redirect is insecure or there are too many
     */
    private function follow( string $path, array $options ) : ResponseInterface
    {
        $url = new Uri( $this->apiUrl( $path ) );
        $schemes = ['https', $url->getScheme()];
        $options['allow_redirects'] = false;
        $client = $this->client();

        for( $i = 0; $i <= 3; $i++ )
        {
            $response = $client->get( $url, $options );
            $location = $response->getHeaderLine( 'Location' );

            if( !in_array( $response->getStatusCode(), [301, 302, 303, 307, 308], true ) || $location === '' ) {
                return $response;
            }

            $target = UriResolver::resolve( $url, new Uri( $location ) );

            if( !in_array( $target->getScheme(), $schemes, true ) ) {
                throw new PrismaException( 'Insecure redirect to ' . $target->getScheme() . '://' . $target->getHost() );
            }

            if( UriComparator::isCrossOrigin( $url, $target ) )
            {
                $client = $this->foreignClient();
                $options['curl'] = array_intersect_key( $options['curl'], [CURLOPT_LOW_SPEED_LIMIT => 0, CURLOPT_LOW_SPEED_TIME => 0] );
            }

            $options['query'] = null; // default parameters would replace those of the redirect
            $url = $target;
        }

        throw new PrismaException( 'Too many redirects' );
    }


    /**
     * Returns the mime type of an output format requested from the provider.
     *
     * Passed to addUrl() for result files, so their mime type doesn't need an extra request.
     *
     * @param mixed $format Output format from the request, e.g. "png" or "MP3"
     * @return string|null Mime type or NULL if the format is unknown
     */
    protected function formatMime( mixed $format ) : ?string
    {
        return is_string( $format ) ? self::FORMATS[strtolower( $format )] ?? null : null;
    }


    /**
     * Returns the public HTTPS URL of an input file for APIs that fetch the files themselves.
     *
     * @param File $file Input file
     * @return string Public HTTPS URL of the file
     * @throws BadRequestException If the file has no public HTTPS URL
     */
    protected function httpsUrl( File $file ) : string
    {
        $url = $file->url();

        if( !is_string( $url ) || !str_starts_with( $url, 'https://' ) ) {
            throw new BadRequestException( 'Input files must be public HTTPS URLs' );
        }

        return $url;
    }


    /**
     * Validates an opaque job ID passed to resume() or cancel() by the application.
     *
     * Job IDs are sent as a single path segment of the status URL and must be URL encoded by the
     * caller, which is what keeps them inside that segment. Encoding leaves dots untouched though,
     * so an ID of "." or ".." would still escape the endpoint when the URL is resolved and is
     * rejected here along with an empty one. Providers whose job ID is a whole path or URL
     * validate it against their allowed endpoints instead, see jobUrl().
     *
     * @param string $jobId Job ID returned by jobId() of a previous response
     * @return string Validated job ID to be URL encoded by the caller
     * @throws BadRequestException If the job ID is empty or consists of dots only
     */
    protected function jobId( string $jobId ) : string
    {
        if( $jobId === '' || trim( $jobId, '.' ) === '' ) {
            throw new BadRequestException( 'Invalid job ID' );
        }

        return $jobId;
    }


    /**
     * Decodes a tool-call arguments JSON string into an array.
     *
     * Strips raw control characters that some models emit (which would otherwise make
     * json_decode() fail) and coerces any non-array result (e.g. a literal "null") to an
     * empty array so callers always receive a usable arguments map.
     *
     * @param string|null $json Tool-call arguments as a JSON string
     * @return array<string, mixed> Decoded arguments
     */
    protected function jsonArgs( ?string $json ) : array
    {
        $clean = preg_replace( '/[\x00-\x1F\x7F]/', '', (string) $json );
        $decoded = json_decode( (string) $clean, true );

        return is_array( $decoded ) ? $decoded : [];
    }


    /**
     * Adapts the JSON Schema array to the provider's structured output requirements.
     *
     * Providers override this method to adapt the schema to their own structured
     * output requirements (e.g. closing objects or dropping unsupported keys).
     *
     * @param array<string, mixed> $schema JSON Schema definition
     * @return array<string, mixed> Adapted JSON Schema definition
     */
    protected function jsonSchema( array $schema ) : array
    {
        return $schema;
    }


    /**
     * Returns the file with known size if possible.
     *
     * URLs are downloaded to a temporary stream once, so their size is known without keeping them in memory.
     *
     * @param File $file Input file
     * @return File Input file or file using the downloaded stream
     */
    protected function local( File $file ) : File
    {
        if( $file->bytes() !== null || !$file->url() ) {
            return $file;
        }

        $media = $file::fromStream( $file->stream(), $file->mimeType() );
        return ( $name = $file->filename() ) !== null ? $media->as( $name ) : $media;
    }


    /**
     * Returns the ID of a job the provider accepted.
     *
     * @param mixed $id Job ID from the response
     * @param array<string, mixed> $data Decoded response data for the error message
     * @param string $name Provider name for the error message
     * @return string Job ID
     * @throws FailedException If the response contains no job ID
     */
    protected function newJobId( mixed $id, array $data, string $name ) : string
    {
        if( !is_string( $id ) || $id === '' ) {
            throw new FailedException( $this->errorMessage( $data ) ?: sprintf( 'No %s job ID in response', $name ) );
        }

        return $id;
    }


    /**
     * Decodes the JSON object from a model response, ignoring surrounding code fences.
     *
     * @param string|null $text Model response text
     * @return array<string, mixed> Decoded JSON, or an empty array if invalid
     */
    protected function parseJson( ?string $text ) : array
    {
        $text = trim( (string) $text );
        $text = preg_replace( '/^```(?:json)?\s*|\s*```$/s', '', $text ) ?? $text;
        $data = json_decode( $text, true );

        return is_array( $data ) ? $data : [];
    }


    /**
     * Builds multipart form data for file upload requests.
     *
     * Lists of options or files are sent as repeated fields of the same name. NULL options and files
     * are skipped, booleans are sent as "true"/"false" and other arrays as JSON.
     *
     * @param array<string, mixed> $options Request options
     * @param array<string, mixed> $files Files to upload
     * @return array<int, array<string, mixed>> Multipart form data
     */
    protected function payload( array $options, array $files = [] ) : array
    {
        $data = [];

        foreach( $options as $name => $value )
        {
            foreach( is_array( $value ) && array_is_list( $value ) ? $value : [$value] as $entry )
            {
                if( $entry !== null ) {
                    $data[] = ['name' => $name, 'contents' => $this->payloadValue( $name, $entry )];
                }
            }
        }

        foreach( $files as $name => $entry )
        {
            foreach( is_array( $entry ) ? $entry : [$entry] as $file )
            {
                if( $file === null ) {
                    continue;
                }

                if( !( $file instanceof File ) ) {
                    throw new BadRequestException( sprintf( 'Invalid file object for "%s"', $name ) );
                }

                $data[] = [
                    'name' => $name,
                    // content first, so the mime type of URL files is detected from it without another request,
                    // URL files not loaded yet are streamed instead of kept in memory
                    'contents' => $file->urlOnly() ? $file->stream() : $file->binary(),
                    'filename' => $this->payloadFilename( $file, 'file' ),
                    'headers' => ['Content-Type' => $file->mimeType()],
                ];
            }
        }

        return $data;
    }


    /**
     * Returns a provider-friendly upload filename when none was supplied.
     *
     * Control characters, quotes and backslashes are replaced because Guzzle doesn't escape them
     * in the part headers, so a caller supplied name can't inject headers or form fields.
     */
    private function payloadFilename( File $file, string $default ) : string
    {
        if( $name = $file->filename() ) {
            return (string) preg_replace( '/[\x00-\x1f\x7f"\\\\]/', '_', $name );
        }

        if( !( $file instanceof Audio ) ) {
            return $default;
        }

        $extension = match( $file->mimeType() ) {
            'audio/flac' => 'flac',
            'audio/mpeg', 'audio/mp3' => 'mp3',
            'audio/mp4', 'video/mp4' => 'mp4',
            'audio/mpga' => 'mpga',
            'audio/m4a', 'audio/x-m4a' => 'm4a',
            'audio/ogg', 'video/ogg' => 'ogg',
            'audio/opus' => 'opus',
            'audio/wav', 'audio/wave' => 'wav',
            'audio/webm', 'video/webm' => 'webm',
            default => 'mp3',
        };

        return 'audio.' . $extension;
    }


    /**
     * Encodes a multipart form value.
     *
     * @param string $name Option name
     * @param mixed $value Option value
     * @return string Encoded value
     * @throws BadRequestException If the value can't be encoded as JSON
     */
    private function payloadValue( string $name, mixed $value ) : string
    {
        try
        {
            return match( true ) {
                is_bool( $value ) => $value ? 'true' : 'false',
                is_scalar( $value ) => (string) $value,
                default => json_encode( $value, JSON_THROW_ON_ERROR ),
            };
        }
        catch( \JsonException $e )
        {
            throw new BadRequestException( sprintf( 'Invalid value for "%s"', $name ), 0, $e );
        }
    }


    /**
     * Sets the polling timeout from the "poll_timeout" configuration in seconds.
     *
     * @param array<string, mixed> $config Provider configuration
     */
    protected function pollTimeout( array $config ) : void
    {
        $value = $config['poll_timeout'] ?? null;

        if( is_int( $value ) && $value >= 0 ) {
            $this->pollTimeout = $value;
        } elseif( is_string( $value ) && preg_match( '/^\d+$/D', $value ) ) {
            $this->pollTimeout = (int) $value;
        }
    }


    /**
     * Returns the reference files of the input media.
     *
     * @template T of File
     * @param array<string, mixed> $media Input media by semantic role
     * @param class-string<T> $class File class to return, others are skipped
     * @return array<int, T> Reference files in the order passed
     */
    protected function refs( array $media, string $class = File::class ) : array
    {
        $refs = is_array( $media['references'] ?? null ) ? $media['references'] : [];

        return array_values( array_filter( $refs, fn( mixed $file ) : bool => $file instanceof $class ) );
    }


    /**
     * Removes options with invalid values.
     *
     * @param array<string, mixed> $options Options to sanitize
     * @param array<string, array<int, mixed>|null> $allowed Map of option names to valid values
     * @return array<string, mixed> Sanitized options
     */
    protected function sanitize( array $options, array $allowed ) : array
    {
        foreach( $allowed as $name => $values )
        {
            if( !is_null( $values ) && isset( $options[$name] ) && !in_array( $options[$name], $values ) ) {
                unset( $options[$name] );
            }
        }

        return $options;
    }


    /**
     * Returns the non-empty texts of content blocks.
     *
     * @param mixed $blocks Content blocks with an optional "text" entry
     * @return array<int, string> Texts in block order
     */
    protected function texts( mixed $blocks ) : array
    {
        $texts = array_column( is_array( $blocks ) ? array_filter( $blocks, 'is_array' ) : [], 'text' );

        return array_values( array_filter( $texts, fn( $text ) => is_string( $text ) && $text !== '' ) );
    }


    /**
     * Returns the sum of the numeric token counts in a usage block.
     *
     * @param array<string, mixed> $usage Usage block
     * @param array<int, string> $keys Keys of the token counts to add up
     * @return float|null Tokens used or null if none of the counts is available
     */
    protected function tokens( array $usage, array $keys ) : ?float
    {
        $counts = array_filter( array_intersect_key( $usage, array_flip( $keys ) ), 'is_numeric' );

        return $counts ? (float) array_sum( $counts ) : null;
    }


    /**
     * Returns the URLs of input files or their content as data URIs.
     *
     * @param array<mixed, File> $files Input files
     * @return array<int, string> URLs or data URIs
     */
    protected function uris( array $files ) : array
    {
        return array_values( array_map( fn( File $file ) : string => $file->uri(), $files ) );
    }


    /**
     * Returns the public HTTPS URLs of input files for APIs that fetch the files themselves.
     *
     * @param array<mixed, File> $files Input files
     * @return array<int, string> Public HTTPS URLs of the files
     * @throws BadRequestException If a file has no public HTTPS URL
     */
    protected function urls( array $files ) : array
    {
        return array_values( array_map( $this->httpsUrl(...), $files ) );
    }


    /**
     * Returns the prompt for extracting the text of an image.
     *
     * @return string Prompt for the LLM
     */
    protected function extraction() : string
    {
        return 'Extract all visible text from the image. Return only the text in reading order.';
    }


    /**
     * Returns the prompt for summarizing the content of a file.
     *
     * @param string|null $lang ISO language code the summary should be generated in
     * @return string Prompt for the LLM
     */
    protected function summary( ?string $lang ) : string
    {
        return 'Summarize the content of the file in a few words in plain text format in the language of ISO code "'
            . ( $lang ?? 'en' ) . '".';
    }
}

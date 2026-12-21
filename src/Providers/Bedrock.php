<?php

namespace Aimeos\Prisma\Providers;

use Aimeos\Prisma\Concerns\CallsTools;
use Aimeos\Prisma\Exceptions\PrismaException;


class Bedrock extends Base
{
    use CallsTools;


    protected string $baseUrl;


    public function __construct( array $config )
    {
        if( !isset( $config['api_key'] ) ) {
            throw new PrismaException( 'No API key' );
        }

        $this->baseUrl = $this->config( $config, 'url', 'https://bedrock-runtime.us-east-1.amazonaws.com' );

        $this->header( 'Content-Type', 'application/json' );
        $this->header( 'Authorization', 'Bearer ' . $this->config( $config, 'api_key' ) );
        $this->baseUrl( $this->baseUrl );
    }


    /**
     * Decodes an open AWS event stream body and yields each event payload keyed by its event type.
     *
     * Each message is a binary frame of a prelude (total and header length plus CRC), the headers,
     * the JSON payload and the message CRC. The body is always closed, even if the consumer aborts.
     *
     * @param \Psr\Http\Message\StreamInterface $body Open response body, e.g. from openStream()
     * @return \Generator<string, array<string, mixed>> Event payloads keyed by event type
     * @throws PrismaException On a corrupt or truncated message or a streamed exception
     */
    protected function streamEvents( \Psr\Http\Message\StreamInterface $body ) : \Generator
    {
        try
        {
            $buffer = '';

            foreach( $this->readChunks( $body ) as $chunk )
            {
                $buffer .= $chunk;

                while( strlen( $buffer ) >= 12 )
                {
                    /** @var array{1: int, 2: int, 3: int} $prelude */
                    $prelude = unpack( 'N3', $buffer );
                    [1 => $length, 2 => $headerLength, 3 => $crc] = $prelude;

                    if( $length < 16 || $headerLength > $length - 16 || crc32( substr( $buffer, 0, 8 ) ) !== $crc ) {
                        throw new PrismaException( 'Invalid event stream message' );
                    }

                    if( strlen( $buffer ) < $length ) {
                        break; // wait for the rest of the message
                    }

                    $message = substr( $buffer, 0, $length );
                    $buffer = substr( $buffer, $length );

                    [$type, $payload] = $this->streamMessage( $message, $headerLength );
                    yield $type => $payload;
                }
            }

            if( $buffer !== '' ) {
                throw new PrismaException( 'Incomplete event stream message' );
            }
        }
        finally
        {
            $body->close();
        }
    }


    /**
     * Returns the string headers of an event stream message.
     *
     * @param string $data Encoded headers
     * @return array<string, string> Header names and string values, other value types are skipped
     */
    private function streamHeaders( string $data ) : array
    {
        $headers = [];
        $pos = 0;

        while( $pos < strlen( $data ) )
        {
            $len = ord( substr( $data, $pos, 1 ) );
            $name = substr( $data, $pos + 1, $len );
            $pos += 1 + $len;
            $type = ord( substr( $data, $pos, 1 ) );
            $size = ( $unpacked = unpack( 'n', substr( $data, $pos + 1, 2 ) . "\0\0" ) ) ? (int) $unpacked[1] : 0;

            if( $type === 7 ) {
                $headers[$name] = substr( $data, $pos + 3, $size );
            }

            // value sizes by type: bool true/false, byte, short, int, long, bytes, string, timestamp, uuid
            $pos += 1 + match( $type ) { 0, 1 => 0, 2 => 1, 3 => 2, 4 => 4, 5, 8 => 8, 6, 7 => 2 + $size, 9 => 16, default => strlen( $data ) };
        }

        return $headers;
    }


    /**
     * Decodes a complete event stream message and returns its event type and payload.
     *
     * @param string $message Complete message including prelude and message CRC
     * @param int $headerLength Length of the encoded headers
     * @return array{string, array<string, mixed>} Event type and payload
     * @throws PrismaException On a corrupt message or a streamed exception
     */
    private function streamMessage( string $message, int $headerLength ) : array
    {
        /** @var array{1: int} $crc */
        $crc = unpack( 'N', substr( $message, -4 ) );

        if( crc32( substr( $message, 0, -4 ) ) !== $crc[1] ) {
            throw new PrismaException( 'Invalid event stream message' );
        }

        $headers = $this->streamHeaders( substr( $message, 12, $headerLength ) );
        $payload = json_decode( substr( $message, 12 + $headerLength, -4 ), true );
        $payload = is_array( $payload ) ? $payload : [];

        // exceptions (e.g. throttling or validation errors) are sent as messages of their own type
        if( ( $headers[':message-type'] ?? '' ) !== 'event' )
        {
            $msg = $payload['message'] ?? $payload['Message'] ?? $headers[':error-message'] ?? null;

            // raise the same exceptions as for the HTTP status of a non-streamed request
            $this->throw( match( $headers[':exception-type'] ?? '' ) {
                'throttlingException' => 429,
                'validationException' => 400,
                'serviceUnavailableException' => 503,
                default => 500,
            }, is_string( $msg ) ? $msg : 'Streaming error' );
        }

        /** @var array<string, mixed> $payload */
        return [$headers[':event-type'] ?? '', $payload];
    }
}

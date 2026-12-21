<?php

namespace Aimeos\Prisma\Concerns;


/**
 * Server-Sent Events (SSE) streaming for providers.
 *
 * Requires the using class to also use HasHttpClient and HasHttpResponse.
 */
trait HasHttpStream
{
    /** Maximum seconds a stream is read, so a slowly trickling response can't block the process indefinitely */
    private int $streamMaxDuration = 600;

    /** Maximum seconds without data from a stream, so a stalled stream fails fast */
    private int $streamReadTimeout = 120;


    /**
     * Opens a streaming POST request and returns its already-validated body.
     *
     * Validates the response and captures the rate limit before the body is read, so HTTP, auth
     * and rate-limit errors are thrown when the stream is opened, not while its body is consumed.
     *
     * @param string $endpoint API endpoint path
     * @param array<string, mixed> $params Request payload
     * @param \Aimeos\Prisma\Values\RateLimit|null $rateLimit Updated with this response's rate limit, left unchanged when the response carries none
     * @return \Psr\Http\Message\StreamInterface Validated, unread response body
     */
    protected function openStream( string $endpoint, array $params, ?\Aimeos\Prisma\Values\RateLimit &$rateLimit = null ) : \Psr\Http\Message\StreamInterface
    {
        $response = $this->client()->post( $endpoint, [
            'json' => $params,
            'stream' => true,
            'timeout' => $this->streamMaxDuration, // connecting and waiting for the headers, readChunks() bounds the whole stream
            'read_timeout' => $this->streamReadTimeout,
        ] );

        $this->validate( $response );

        // keep the previous turn's rate limit if this response omits the headers
        $rateLimit = $this->getRateLimit( $response ) ?? $rateLimit;

        return $response->getBody();
    }


    /**
     * Sends a non-streaming POST request and returns its decoded, validated body.
     *
     * @param string $endpoint API endpoint path
     * @param array<string, mixed> $params Request payload
     * @param \Aimeos\Prisma\Values\RateLimit|null $rateLimit Updated with this response's rate limit, left unchanged when the response carries none
     * @return array<string, mixed> Decoded response body
     */
    protected function post( string $endpoint, array $params, ?\Aimeos\Prisma\Values\RateLimit &$rateLimit = null ) : array
    {
        return $this->received( $this->client()->post( $endpoint, ['json' => $params] ), $rateLimit );
    }


    /**
     * Reads the stream and yields each received chunk.
     *
     * Bounds the whole stream by its duration and size, because the read timeout only bounds
     * each single read.
     *
     * @param \Psr\Http\Message\StreamInterface $body Response body stream
     * @return \Generator<int, string> Received chunks
     * @throws \Aimeos\Prisma\Exceptions\PrismaException When the stream stalls before end of data, takes too long or is too large
     */
    protected function readChunks( \Psr\Http\Message\StreamInterface $body ) : \Generator
    {
        $deadline = microtime( true ) + $this->streamMaxDuration;
        $total = 0; // bytes read so far for this stream

        while( !$body->eof() )
        {
            $chunk = $body->read( 8192 );

            if( $chunk === '' ) {
                break; // end of stream or a stalled read - distinguished after the loop
            }

            if( microtime( true ) > $deadline ) {
                throw new \Aimeos\Prisma\Exceptions\PrismaException( 'Stream exceeds the maximum duration of ' . $this->streamMaxDuration . ' seconds' );
            }

            // bound the whole stream so a runaway or hostile response cannot grow unboundedly
            if( ( $total += strlen( $chunk ) ) > $this->maxResponseSize() ) {
                throw new \Aimeos\Prisma\Exceptions\PrismaException( 'Stream exceeds the maximum allowed size of ' . $this->maxResponseSize() . ' bytes' );
            }

            yield $chunk;
        }

        // An empty read before EOF is only a stall when the per-read inactivity timeout
        // actually elapsed; any other empty read is treated as a clean end.
        if( !$body->eof() && ( $body->getMetadata( 'timed_out' ) ?? false ) ) {
            throw new \Aimeos\Prisma\Exceptions\PrismaException( 'Stream stalled: no data received within the read timeout' );
        }
    }


    /**
     * Validates a non-streamed response and returns its decoded body.
     *
     * @param \Psr\Http\Message\ResponseInterface $response Received response
     * @param \Aimeos\Prisma\Values\RateLimit|null $rateLimit Updated with this response's rate limit, left unchanged when the response carries none
     * @return array<string, mixed> Decoded response body
     */
    protected function received( \Psr\Http\Message\ResponseInterface $response, ?\Aimeos\Prisma\Values\RateLimit &$rateLimit = null ) : array
    {
        $this->validate( $response );

        $rateLimit = $this->getRateLimit( $response ) ?? $rateLimit;

        return $this->fromJson( $response );
    }


    /**
     * Decodes an open SSE body stream and yields each decoded event.
     *
     * Joins consecutive "data:" lines of one event and JSON decodes them on the blank-line
     * boundary. The body is always closed, even if the consumer aborts.
     *
     * @param \Psr\Http\Message\StreamInterface $body Open response body, e.g. from openStream()
     * @return \Generator<int, array<string, mixed>> Decoded SSE events
     */
    protected function streamData( \Psr\Http\Message\StreamInterface $body ) : \Generator
    {
        try
        {
            $lines = [];

            foreach( $this->readLines( $body ) as $line )
            {
                if( $line !== '' )
                {
                    if( str_starts_with( $line, 'data:' ) )
                    {
                        $value = substr( $line, 5 );
                        $lines[] = str_starts_with( $value, ' ' ) ? substr( $value, 1 ) : $value;
                    }

                    continue;
                }

                // a blank line terminates the event
                if( ( $event = $this->streamEvent( $lines ) ) !== null ) {
                    yield $event;
                }

                $lines = [];
            }

            if( ( $event = $this->streamEvent( $lines ) ) !== null ) {
                yield $event;
            }
        }
        finally
        {
            $body->close();
        }
    }


    /**
     * Validates a server-supplied slot index used as a streaming accumulator key.
     *
     * Anything outside 0..$count (an existing slot or the next new one) falls back to $default,
     * so a malformed or hostile index cannot inflate the accumulator with a huge or sparse key.
     *
     * @param mixed $index Raw index from the event
     * @param int $count Number of slots allocated so far
     * @param int $default Slot to use when the index is invalid
     * @return int Validated slot index
     */
    protected function streamSlot( mixed $index, int $count, int $default ) : int
    {
        return ( is_int( $index ) && $index >= 0 && $index <= $count ) ? $index : $default;
    }


    /**
     * Runs one request turn, streamed if a reader is passed.
     *
     * Streamed turns yield the text deltas of the reader.
     *
     * @param string $endpoint API endpoint path
     * @param array<string, mixed> $params Request payload
     * @param \Closure|null $read Reads an open stream as fn( StreamInterface $body ) : \Generator yielding text deltas and returning the result
     * @param \Aimeos\Prisma\Values\RateLimit|null $rateLimit Updated with the rate limit of this turn
     * @return \Generator<int, string, mixed, array<string, mixed>> Text deltas, returning the result
     */
    protected function turn( string $endpoint, array $params, ?\Closure $read, ?\Aimeos\Prisma\Values\RateLimit &$rateLimit ) : \Generator
    {
        if( !$read ) {
            return $this->post( $endpoint, $params, $rateLimit );
        }

        return yield from $read( $this->openStream( $endpoint, $params, $rateLimit ) );
    }


    /**
     * Reads the stream in chunks and yields each complete line without its newline.
     *
     * Buffers reads (a chunk can end mid-line), carries the trailing partial line into the
     * next read, drops the flushed prefix so a long line is scanned once overall, and strips
     * a trailing "\r" from CRLF endings.
     *
     * @param \Psr\Http\Message\StreamInterface $body Response body stream
     * @return \Generator<int, string> Complete lines
     */
    private function readLines( \Psr\Http\Message\StreamInterface $body ) : \Generator
    {
        $buffer = '';
        $start = 0; // first byte not yet flushed as a line
        $scan = 0;  // next byte to search for a newline

        foreach( $this->readChunks( $body ) as $chunk )
        {
            $buffer .= $chunk;

            while( ( $pos = strpos( $buffer, "\n", $scan ) ) !== false )
            {
                yield rtrim( substr( $buffer, $start, $pos - $start ), "\r" );
                $start = $scan = $pos + 1;
            }

            $scan = strlen( $buffer );

            if( $start > 0 ) // drop the flushed prefix so the buffer stays bounded to the current line
            {
                $buffer = substr( $buffer, $start );
                $scan -= $start;
                $start = 0;
            }
        }

        if( $buffer !== '' ) {
            yield rtrim( $buffer, "\r" );
        }
    }


    /**
     * Decodes the accumulated "data:" lines of one SSE event.
     *
     * @param array<int, string> $lines Raw data lines of a single event
     * @return array<string, mixed>|null Decoded event, or null when there is nothing to emit
     * @throws \Aimeos\Prisma\Exceptions\PrismaException On a streamed error event
     */
    private function streamEvent( array $lines ) : ?array
    {
        if( !$lines ) {
            return null;
        }

        $data = implode( "\n", $lines );

        if( $data === '' || $data === '[DONE]' ) {
            return null;
        }

        $decoded = json_decode( $data, true );

        if( !is_array( $decoded ) ) {
            return null;
        }

        /** @var array<string, mixed> $decoded */
        if( isset( $decoded['error'] ) && is_array( $decoded['error'] ) )
        {
            /** @var array{message?: mixed} $error */
            $error = $decoded['error'];
            $message = $error['message'] ?? null;

            throw new \Aimeos\Prisma\Exceptions\PrismaException( is_string( $message ) ? $message : 'Streaming error' );
        }

        return $decoded;
    }
}

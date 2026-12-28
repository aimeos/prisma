<?php

namespace Aimeos\Prisma\Concerns;


/**
 * Usage information.
 */
trait HasUsage
{
    /** @var array<string, mixed> */
    private array $usage = [];


    /**
     * Returns the usage information.
     *
     * @return \Aimeos\Prisma\Values\Usage Usage information with typed token accessors and array access
     */
    public function usage() : \Aimeos\Prisma\Values\Usage
    {
        return new \Aimeos\Prisma\Values\Usage( $this->usage );
    }


    /**
     * Sets the usage information.
     *
     * @param mixed $used Used units, NULL is stored for non-numeric values
     * @param array<string, mixed> $more Additional usage information
     * @return static Same instance for fluent chaining
     */
    public function withUsage( mixed $used, array $more = [] ) : static
    {
        $this->usage = ['used' => is_numeric( $used ) ? (float) $used : null] + $more;
        return $this;
    }
}

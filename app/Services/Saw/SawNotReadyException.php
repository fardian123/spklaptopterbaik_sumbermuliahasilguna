<?php

namespace App\Services\Saw;

use DomainException;

class SawNotReadyException extends DomainException
{
    /** @param list<string> $problems */
    public function __construct(private readonly array $problems)
    {
        parent::__construct(implode(' ', $problems));
    }

    /** @return list<string> */
    public function problems(): array
    {
        return $this->problems;
    }
}
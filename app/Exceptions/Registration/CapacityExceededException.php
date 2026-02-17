<?php

namespace App\Exceptions\Registration;

use Exception;

class CapacityExceededException extends Exception
{
    protected int $capacity;
    protected int $currentEnrollment;

    public function __construct(int $capacity = 0, int $currentEnrollment = 0, string $message = '')
    {
        $this->capacity = $capacity;
        $this->currentEnrollment = $currentEnrollment;

        $defaultMessage = 'This section is full.';
        if ($capacity > 0) {
            $defaultMessage .= " Capacity: $capacity, Currently enrolled: $currentEnrollment.";
        }

        parent::__construct($message ?: $defaultMessage);
    }

    public function getCapacity(): int
    {
        return $this->capacity;
    }

    public function getCurrentEnrollment(): int
    {
        return $this->currentEnrollment;
    }
}

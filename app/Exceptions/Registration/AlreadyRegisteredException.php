<?php

namespace App\Exceptions\Registration;

use Exception;

class AlreadyRegisteredException extends Exception
{
    protected string $currentStatus;

    public function __construct(string $currentStatus = '', string $message = '')
    {
        $this->currentStatus = $currentStatus;

        $defaultMessage = 'Student is already registered for this course.';
        if ($currentStatus) {
            $defaultMessage .= " Current status: $currentStatus.";
        }

        parent::__construct($message ?: $defaultMessage);
    }

    public function getCurrentStatus(): string
    {
        return $this->currentStatus;
    }
}

<?php

namespace App\Exceptions\Registration;

use Exception;

class RegistrationPeriodClosedException extends Exception
{
    protected ?string $registrationStart;
    protected ?string $registrationEnd;

    public function __construct(?string $registrationStart = null, ?string $registrationEnd = null, string $message = '')
    {
        $this->registrationStart = $registrationStart;
        $this->registrationEnd = $registrationEnd;

        $defaultMessage = 'Registration period is closed.';
        if ($registrationStart && $registrationEnd) {
            $defaultMessage .= " Registration is open from $registrationStart to $registrationEnd.";
        }

        parent::__construct($message ?: $defaultMessage);
    }

    public function getRegistrationStart(): ?string
    {
        return $this->registrationStart;
    }

    public function getRegistrationEnd(): ?string
    {
        return $this->registrationEnd;
    }
}

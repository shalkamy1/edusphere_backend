<?php

namespace App\Exceptions\Registration;

use Exception;

class CreditLimitExceededException extends Exception
{
    protected int $maxCredits;
    protected int $attemptedCredits;

    public function __construct(int $maxCredits, int $attemptedCredits, string $message = '')
    {
        $this->maxCredits = $maxCredits;
        $this->attemptedCredits = $attemptedCredits;

        $defaultMessage = "Credit limit exceeded. You can register for up to {$maxCredits} credit hours, but you are attempting to register for {$attemptedCredits} credit hours.";
        
        parent::__construct($message ?: $defaultMessage);
    }

    public function getMaxCredits(): int
    {
        return $this->maxCredits;
    }

    public function getAttemptedCredits(): int
    {
        return $this->attemptedCredits;
    }
}

<?php

namespace App\Exceptions\Registration;

use Exception;

class PrerequisiteNotSatisfiedException extends Exception
{
    protected array $missingPrerequisites;

    public function __construct(array $missingPrerequisites = [], string $message = '')
    {
        $this->missingPrerequisites = $missingPrerequisites;
        
        $defaultMessage = 'Prerequisites not satisfied.';
        if (!empty($missingPrerequisites)) {
            $defaultMessage .= ' Missing: ' . implode(', ', $missingPrerequisites);
        }

        parent::__construct($message ?: $defaultMessage);
    }

    public function getMissingPrerequisites(): array
    {
        return $this->missingPrerequisites;
    }
}

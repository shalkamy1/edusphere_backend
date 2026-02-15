<?php

namespace App\Exceptions\Registration;

use Exception;

class ScheduleConflictException extends Exception
{
    protected string $conflictingSchedule;
    protected int $conflictingCourseId;

    public function __construct(string $schedule = '', int $conflictingCourseId = 0, string $message = '')
    {
        $this->conflictingSchedule = $schedule;
        $this->conflictingCourseId = $conflictingCourseId;

        $defaultMessage = 'Schedule conflict detected.';
        if ($schedule) {
            $defaultMessage .= " Time slot '$schedule' is already occupied.";
        }

        parent::__construct($message ?: $defaultMessage);
    }

    public function getConflictingSchedule(): string
    {
        return $this->conflictingSchedule;
    }

    public function getConflictingCourseId(): int
    {
        return $this->conflictingCourseId;
    }
}

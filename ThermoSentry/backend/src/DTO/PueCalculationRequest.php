<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

class PueCalculationRequest
{
    #[Assert\NotBlank(message: 'Zone ID is required.')]
    #[Assert\Positive(message: 'Zone ID must be a positive integer.')]
    private int $zoneId = 0;

    #[Assert\NotBlank(message: 'Start date is required.')]
    #[Assert\DateTime(message: 'Start date must be a valid date/time.')]
    private string $startDate = '';

    #[Assert\NotBlank(message: 'End date is required.')]
    #[Assert\DateTime(message: 'End date must be a valid date/time.')]
    private string $endDate = '';

    public function getZoneId(): int
    {
        return $this->zoneId;
    }

    public function setZoneId(int $zoneId): static
    {
        $this->zoneId = $zoneId;
        return $this;
    }

    public function getStartDate(): string
    {
        return $this->startDate;
    }

    public function setStartDate(string $startDate): static
    {
        $this->startDate = $startDate;
        return $this;
    }

    public function getEndDate(): string
    {
        return $this->endDate;
    }

    public function setEndDate(string $endDate): static
    {
        $this->endDate = $endDate;
        return $this;
    }
}

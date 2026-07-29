<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

class ReportRequest
{
    #[Assert\NotBlank(message: 'Report type is required.')]
    #[Assert\Choice(
        choices: ['temperature_summary', 'pue_analysis', 'alert_history', 'rack_utilization', 'zone_comparison'],
        message: 'Invalid report type.'
    )]
    private string $type = '';

    #[Assert\NotBlank(message: 'Start date is required.')]
    #[Assert\DateTime(message: 'Start date must be a valid date/time.')]
    private string $startDate = '';

    #[Assert\NotBlank(message: 'End date is required.')]
    #[Assert\DateTime(message: 'End date must be a valid date/time.')]
    private string $endDate = '';

    #[Assert\Positive(message: 'Zone ID must be a positive integer.')]
    private ?int $zoneId = null;

    #[Assert\Positive(message: 'Rack ID must be a positive integer.')]
    private ?int $rackId = null;

    #[Assert\Choice(
        choices: ['pdf', 'csv', 'json'],
        message: 'Invalid export format.'
    )]
    private string $format = 'json';

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        $this->type = $type;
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

    public function getZoneId(): ?int
    {
        return $this->zoneId;
    }

    public function setZoneId(?int $zoneId): static
    {
        $this->zoneId = $zoneId;
        return $this;
    }

    public function getRackId(): ?int
    {
        return $this->rackId;
    }

    public function setRackId(?int $rackId): static
    {
        $this->rackId = $rackId;
        return $this;
    }

    public function getFormat(): string
    {
        return $this->format;
    }

    public function setFormat(string $format): static
    {
        $this->format = $format;
        return $this;
    }
}

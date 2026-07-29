<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

class ReadingImportRow
{
    #[Assert\NotBlank(message: 'Sensor ID is required.')]
    #[Assert\Positive(message: 'Sensor ID must be a positive integer.')]
    private int $sensorId = 0;

    #[Assert\NotBlank(message: 'Temperature is required.')]
    #[Assert\Range(min: -40, max: 85, notInRangeMessage: 'Temperature must be between {{ min }} and {{ max }}.')]
    private float $temperature = 0.0;

    #[Assert\Range(min: 0, max: 100, notInRangeMessage: 'Humidity must be between {{ min }} and {{ max }}.')]
    private ?float $humidity = null;

    #[Assert\Range(min: 0, max: 50, notInRangeMessage: 'Airflow velocity must be between {{ min }} and {{ max }}.')]
    private ?float $airflowVelocity = null;

    #[Assert\NotBlank(message: 'Recorded at timestamp is required.')]
    #[Assert\DateTime(message: 'Recorded at must be a valid date/time.')]
    private string $recordedAt = '';

    public function getSensorId(): int
    {
        return $this->sensorId;
    }

    public function setSensorId(int $sensorId): static
    {
        $this->sensorId = $sensorId;
        return $this;
    }

    public function getTemperature(): float
    {
        return $this->temperature;
    }

    public function setTemperature(float $temperature): static
    {
        $this->temperature = $temperature;
        return $this;
    }

    public function getHumidity(): ?float
    {
        return $this->humidity;
    }

    public function setHumidity(?float $humidity): static
    {
        $this->humidity = $humidity;
        return $this;
    }

    public function getAirflowVelocity(): ?float
    {
        return $this->airflowVelocity;
    }

    public function setAirflowVelocity(?float $airflowVelocity): static
    {
        $this->airflowVelocity = $airflowVelocity;
        return $this;
    }

    public function getRecordedAt(): string
    {
        return $this->recordedAt;
    }

    public function setRecordedAt(string $recordedAt): static
    {
        $this->recordedAt = $recordedAt;
        return $this;
    }
}

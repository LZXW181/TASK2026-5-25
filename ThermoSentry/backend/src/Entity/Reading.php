<?php

namespace App\Entity;

use App\Repository\ReadingRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ReadingRepository::class)]
#[ORM\Table(name: 'readings')]
class Reading
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Sensor::class, inversedBy: 'readings')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Sensor $sensor = null;

    #[ORM\Column(type: 'decimal', precision: 5, scale: 2)]
    private ?string $temperature = null;

    #[ORM\Column(type: 'decimal', precision: 5, scale: 2, nullable: true)]
    private ?string $humidity = null;

    #[ORM\Column(type: 'decimal', precision: 7, scale: 2, nullable: true)]
    private ?string $airflowVelocity = null;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $recordedAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSensor(): ?Sensor
    {
        return $this->sensor;
    }

    public function setSensor(?Sensor $sensor): static
    {
        $this->sensor = $sensor;
        return $this;
    }

    public function getTemperature(): ?string
    {
        return $this->temperature;
    }

    public function setTemperature(string $temperature): static
    {
        $this->temperature = $temperature;
        return $this;
    }

    public function getHumidity(): ?string
    {
        return $this->humidity;
    }

    public function setHumidity(?string $humidity): static
    {
        $this->humidity = $humidity;
        return $this;
    }

    public function getAirflowVelocity(): ?string
    {
        return $this->airflowVelocity;
    }

    public function setAirflowVelocity(?string $airflowVelocity): static
    {
        $this->airflowVelocity = $airflowVelocity;
        return $this;
    }

    public function getRecordedAt(): ?\DateTimeInterface
    {
        return $this->recordedAt;
    }

    public function setRecordedAt(\DateTimeInterface $recordedAt): static
    {
        $this->recordedAt = $recordedAt;
        return $this;
    }
}

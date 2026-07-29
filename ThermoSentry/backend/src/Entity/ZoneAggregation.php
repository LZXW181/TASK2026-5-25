<?php

namespace App\Entity;

use App\Repository\ZoneAggregationRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ZoneAggregationRepository::class)]
#[ORM\Table(name: 'zone_aggregations')]
class ZoneAggregation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Zone::class, inversedBy: 'zoneAggregations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Zone $zone = null;

    #[ORM\Column(type: 'decimal', precision: 5, scale: 2, nullable: true)]
    private ?string $avgTemp = null;

    #[ORM\Column(type: 'decimal', precision: 5, scale: 2, nullable: true)]
    private ?string $coldAisleAvg = null;

    #[ORM\Column(type: 'decimal', precision: 5, scale: 2, nullable: true)]
    private ?string $hotAisleAvg = null;

    #[ORM\Column(type: 'decimal', precision: 5, scale: 2, nullable: true)]
    private ?string $coolingEfficiencyIndex = null;

    #[ORM\Column(type: 'integer')]
    private int $version = 0;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $updatedAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getZone(): ?Zone
    {
        return $this->zone;
    }

    public function setZone(?Zone $zone): static
    {
        $this->zone = $zone;
        return $this;
    }

    public function getAvgTemp(): ?string
    {
        return $this->avgTemp;
    }

    public function setAvgTemp(?string $avgTemp): static
    {
        $this->avgTemp = $avgTemp;
        return $this;
    }

    public function getColdAisleAvg(): ?string
    {
        return $this->coldAisleAvg;
    }

    public function setColdAisleAvg(?string $coldAisleAvg): static
    {
        $this->coldAisleAvg = $coldAisleAvg;
        return $this;
    }

    public function getHotAisleAvg(): ?string
    {
        return $this->hotAisleAvg;
    }

    public function setHotAisleAvg(?string $hotAisleAvg): static
    {
        $this->hotAisleAvg = $hotAisleAvg;
        return $this;
    }

    public function getCoolingEfficiencyIndex(): ?string
    {
        return $this->coolingEfficiencyIndex;
    }

    public function setCoolingEfficiencyIndex(?string $coolingEfficiencyIndex): static
    {
        $this->coolingEfficiencyIndex = $coolingEfficiencyIndex;
        return $this;
    }

    public function getVersion(): int
    {
        return $this->version;
    }

    public function setVersion(int $version): static
    {
        $this->version = $version;
        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeInterface $updatedAt): static
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }
}

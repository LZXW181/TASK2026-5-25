<?php

namespace App\Entity;

use App\Repository\SensorRepository;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

#[ORM\Entity(repositoryClass: SensorRepository::class)]
#[ORM\Table(name: 'sensors')]
class Sensor
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Rack::class, inversedBy: 'sensors')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Rack $rack = null;

    #[ORM\Column(type: 'string', length: 20)]
    private ?string $position = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $calibrationSecretEncrypted = null;

    #[ORM\OneToMany(targetEntity: Reading::class, mappedBy: 'sensor')]
    private Collection $readings;

    public function __construct()
    {
        $this->readings = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRack(): ?Rack
    {
        return $this->rack;
    }

    public function setRack(?Rack $rack): static
    {
        $this->rack = $rack;
        return $this;
    }

    public function getPosition(): ?string
    {
        return $this->position;
    }

    public function setPosition(string $position): static
    {
        $this->position = $position;
        return $this;
    }

    public function getCalibrationSecretEncrypted(): ?string
    {
        return $this->calibrationSecretEncrypted;
    }

    public function setCalibrationSecretEncrypted(?string $calibrationSecretEncrypted): static
    {
        $this->calibrationSecretEncrypted = $calibrationSecretEncrypted;
        return $this;
    }

    /**
     * @return Collection<int, Reading>
     */
    public function getReadings(): Collection
    {
        return $this->readings;
    }

    public function addReading(Reading $reading): static
    {
        if (!$this->readings->contains($reading)) {
            $this->readings->add($reading);
            $reading->setSensor($this);
        }
        return $this;
    }

    public function removeReading(Reading $reading): static
    {
        if ($this->readings->removeElement($reading)) {
            if ($reading->getSensor() === $this) {
                $reading->setSensor(null);
            }
        }
        return $this;
    }
}

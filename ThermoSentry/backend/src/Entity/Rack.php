<?php

namespace App\Entity;

use App\Repository\RackRepository;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

#[ORM\Entity(repositoryClass: RackRepository::class)]
#[ORM\Table(name: 'racks')]
class Rack
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Zone::class, inversedBy: 'racks')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Zone $zone = null;

    #[ORM\Column(type: 'string', length: 100)]
    private ?string $name = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $positionInZone = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $row = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $col = null;

    #[ORM\OneToMany(targetEntity: Sensor::class, mappedBy: 'rack')]
    private Collection $sensors;

    #[ORM\OneToMany(targetEntity: Alert::class, mappedBy: 'rack')]
    private Collection $alerts;

    public function __construct()
    {
        $this->sensors = new ArrayCollection();
        $this->alerts = new ArrayCollection();
    }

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

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;
        return $this;
    }

    public function getPositionInZone(): ?int
    {
        return $this->positionInZone;
    }

    public function setPositionInZone(?int $positionInZone): static
    {
        $this->positionInZone = $positionInZone;
        return $this;
    }

    public function getRow(): ?int
    {
        return $this->row;
    }

    public function setRow(?int $row): static
    {
        $this->row = $row;
        return $this;
    }

    public function getCol(): ?int
    {
        return $this->col;
    }

    public function setCol(?int $col): static
    {
        $this->col = $col;
        return $this;
    }

    /**
     * @return Collection<int, Sensor>
     */
    public function getSensors(): Collection
    {
        return $this->sensors;
    }

    public function addSensor(Sensor $sensor): static
    {
        if (!$this->sensors->contains($sensor)) {
            $this->sensors->add($sensor);
            $sensor->setRack($this);
        }
        return $this;
    }

    public function removeSensor(Sensor $sensor): static
    {
        if ($this->sensors->removeElement($sensor)) {
            if ($sensor->getRack() === $this) {
                $sensor->setRack(null);
            }
        }
        return $this;
    }

    /**
     * @return Collection<int, Alert>
     */
    public function getAlerts(): Collection
    {
        return $this->alerts;
    }

    public function addAlert(Alert $alert): static
    {
        if (!$this->alerts->contains($alert)) {
            $this->alerts->add($alert);
            $alert->setRack($this);
        }
        return $this;
    }

    public function removeAlert(Alert $alert): static
    {
        if ($this->alerts->removeElement($alert)) {
            if ($alert->getRack() === $this) {
                $alert->setRack(null);
            }
        }
        return $this;
    }
}

<?php

namespace App\Entity;

use App\Repository\ZoneRepository;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

#[ORM\Entity(repositoryClass: ZoneRepository::class)]
#[ORM\Table(name: 'zones')]
class Zone
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 100)]
    private ?string $name = null;

    #[ORM\Column(type: 'string', length: 50)]
    private ?string $facilityId = null;

    #[ORM\Column(type: 'float')]
    private ?float $positionX = null;

    #[ORM\Column(type: 'float')]
    private ?float $positionY = null;

    #[ORM\Column(type: 'float')]
    private ?float $width = null;

    #[ORM\Column(type: 'float')]
    private ?float $height = null;

    #[ORM\OneToMany(targetEntity: ZoneAggregation::class, mappedBy: 'zone')]
    private Collection $zoneAggregations;

    #[ORM\OneToMany(targetEntity: Rack::class, mappedBy: 'zone')]
    private Collection $racks;

    #[ORM\OneToMany(targetEntity: Alert::class, mappedBy: 'zone')]
    private Collection $alerts;

    public function __construct()
    {
        $this->zoneAggregations = new ArrayCollection();
        $this->racks = new ArrayCollection();
        $this->alerts = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getFacilityId(): ?string
    {
        return $this->facilityId;
    }

    public function setFacilityId(string $facilityId): static
    {
        $this->facilityId = $facilityId;
        return $this;
    }

    public function getPositionX(): ?float
    {
        return $this->positionX;
    }

    public function setPositionX(float $positionX): static
    {
        $this->positionX = $positionX;
        return $this;
    }

    public function getPositionY(): ?float
    {
        return $this->positionY;
    }

    public function setPositionY(float $positionY): static
    {
        $this->positionY = $positionY;
        return $this;
    }

    public function getWidth(): ?float
    {
        return $this->width;
    }

    public function setWidth(float $width): static
    {
        $this->width = $width;
        return $this;
    }

    public function getHeight(): ?float
    {
        return $this->height;
    }

    public function setHeight(float $height): static
    {
        $this->height = $height;
        return $this;
    }

    /**
     * @return Collection<int, ZoneAggregation>
     */
    public function getZoneAggregations(): Collection
    {
        return $this->zoneAggregations;
    }

    public function addZoneAggregation(ZoneAggregation $zoneAggregation): static
    {
        if (!$this->zoneAggregations->contains($zoneAggregation)) {
            $this->zoneAggregations->add($zoneAggregation);
            $zoneAggregation->setZone($this);
        }
        return $this;
    }

    public function removeZoneAggregation(ZoneAggregation $zoneAggregation): static
    {
        if ($this->zoneAggregations->removeElement($zoneAggregation)) {
            if ($zoneAggregation->getZone() === $this) {
                $zoneAggregation->setZone(null);
            }
        }
        return $this;
    }

    /**
     * @return Collection<int, Rack>
     */
    public function getRacks(): Collection
    {
        return $this->racks;
    }

    public function addRack(Rack $rack): static
    {
        if (!$this->racks->contains($rack)) {
            $this->racks->add($rack);
            $rack->setZone($this);
        }
        return $this;
    }

    public function removeRack(Rack $rack): static
    {
        if ($this->racks->removeElement($rack)) {
            if ($rack->getZone() === $this) {
                $rack->setZone(null);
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
            $alert->setZone($this);
        }
        return $this;
    }

    public function removeAlert(Alert $alert): static
    {
        if ($this->alerts->removeElement($alert)) {
            if ($alert->getZone() === $this) {
                $alert->setZone(null);
            }
        }
        return $this;
    }
}

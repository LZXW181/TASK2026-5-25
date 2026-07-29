<?php

namespace App\Entity;

use App\Repository\ImportBatchRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ImportBatchRepository::class)]
#[ORM\Table(name: 'import_batches')]
class ImportBatch
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 64)]
    private ?string $fileHash = null;

    #[ORM\Column(type: 'integer')]
    private ?int $recordCount = null;

    #[ORM\Column(type: 'string', length: 50)]
    private ?string $importedBy = null;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $importedAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFileHash(): ?string
    {
        return $this->fileHash;
    }

    public function setFileHash(string $fileHash): static
    {
        $this->fileHash = $fileHash;
        return $this;
    }

    public function getRecordCount(): ?int
    {
        return $this->recordCount;
    }

    public function setRecordCount(int $recordCount): static
    {
        $this->recordCount = $recordCount;
        return $this;
    }

    public function getImportedBy(): ?string
    {
        return $this->importedBy;
    }

    public function setImportedBy(string $importedBy): static
    {
        $this->importedBy = $importedBy;
        return $this;
    }

    public function getImportedAt(): ?\DateTimeInterface
    {
        return $this->importedAt;
    }

    public function setImportedAt(\DateTimeInterface $importedAt): static
    {
        $this->importedAt = $importedAt;
        return $this;
    }
}

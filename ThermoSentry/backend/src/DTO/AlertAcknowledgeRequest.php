<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

class AlertAcknowledgeRequest
{
    #[Assert\NotBlank(message: 'Acknowledged by username is required.')]
    #[Assert\Length(min: 2, max: 50, minMessage: 'Acknowledged by must be at least {{ limit }} characters.')]
    private string $acknowledgedBy = '';

    #[Assert\Length(max: 500, maxMessage: 'Note cannot exceed {{ limit }} characters.')]
    private ?string $note = null;

    public function getAcknowledgedBy(): string
    {
        return $this->acknowledgedBy;
    }

    public function setAcknowledgedBy(string $acknowledgedBy): static
    {
        $this->acknowledgedBy = $acknowledgedBy;
        return $this;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function setNote(?string $note): static
    {
        $this->note = $note;
        return $this;
    }
}

<?php

namespace App\Tests\Fixtures\Entity;

use ApiPlatform\Metadata\ApiResource;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity]
#[ORM\Table(name: 'api_test_item')]
#[ApiResource(
    normalizationContext: ['groups' => ['apiTest:read']],
    denormalizationContext: ['groups' => ['apiTest:write']],
)]
class ApiTestItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['apiTest:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['apiTest:read', 'apiTest:write'])]
    private ?string $name = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $secret = null;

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

    public function getSecret(): ?string
    {
        return $this->secret;
    }

    public function setSecret(?string $secret): static
    {
        $this->secret = $secret;

        return $this;
    }
}

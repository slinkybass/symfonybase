<?php

namespace App\Tests\Fixtures\Entity;

use ApiPlatform\Metadata\ApiResource;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

/** API resource with no matching CRUD: operations must default-deny. */
#[ORM\Entity]
#[ORM\Table(name: 'api_orphan_item')]
#[ApiResource(
    normalizationContext: ['groups' => ['apiOrphan:read']],
    denormalizationContext: ['groups' => ['apiOrphan:write']],
)]
class ApiOrphanItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['apiOrphan:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['apiOrphan:read', 'apiOrphan:write'])]
    private ?string $name = null;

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
}

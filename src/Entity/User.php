<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use App\Entity\Enum\UserGender;
use App\Repository\UserRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'user')]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
#[UniqueEntity(fields: ['email'], message: 'userEmailAlreadyExists')]
#[ORM\HasLifecycleCallbacks]
#[ApiResource(
    shortName: 'User',
    operations: [
        new GetCollection(),
        new Get(),
    ],
    normalizationContext: ['groups' => ['user:read']],
)]
#[ApiResource(
    shortName: 'Admin',
    operations: [
        new GetCollection(uriTemplate: '/admins'),
        new Get(uriTemplate: '/admins/{id}'),
    ],
    normalizationContext: ['groups' => ['admin:read']],
)]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['user:read', 'admin:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    #[Groups(['user:read', 'admin:read'])]
    private ?string $email = null;

    #[ORM\Column]
    #[Assert\DisableAutoMapping]
    private ?string $password = null;

    private ?string $plainPassword = null;

    private bool $sendWelcomeEmail = true;

    #[ORM\ManyToOne(inversedBy: 'users')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\DisableAutoMapping]
    #[Groups(['user:read', 'admin:read'])]
    private ?Role $role = null;

    #[ORM\Column(length: 255)]
    #[Groups(['user:read', 'admin:read'])]
    private ?string $name = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['user:read', 'admin:read'])]
    private ?string $lastname = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    #[Groups(['user:read', 'admin:read'])]
    private ?\DateTime $birthdate = null;

    #[ORM\Column(enumType: UserGender::class, nullable: true)]
    #[Groups(['user:read', 'admin:read'])]
    private ?UserGender $gender = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['user:read', 'admin:read'])]
    private ?string $phone = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['user:read', 'admin:read'])]
    private ?string $avatar = null;

    #[ORM\Column]
    #[Groups(['user:read', 'admin:read'])]
    private ?bool $active = true;

    #[ORM\Column]
    #[Groups(['user:read', 'admin:read'])]
    private ?bool $verified = true;

    #[ORM\Column]
    #[Assert\DisableAutoMapping]
    #[Groups(['user:read', 'admin:read'])]
    private ?\DateTime $createdAt = null;

    public function __toString(): string
    {
        return $this->getFullName();
    }

    /**
     * Session payload: CRC32C of the password hash (not the hash itself) and no plaintext password.
     * Symfony 8 dropped UserInterface::eraseCredentials(); sensitive fields belong here.
     */
    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0".self::class."\0password"] = hash('crc32c', (string) $this->password);
        unset($data["\0".self::class."\0plainPassword"], $data["\0".self::class."\0sendWelcomeEmail"]);

        return $data;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    public function getPlainPassword(): ?string
    {
        return $this->plainPassword;
    }

    public function setPlainPassword(?string $plainPassword): static
    {
        $this->plainPassword = $plainPassword;

        return $this;
    }

    public function isSendWelcomeEmail(): bool
    {
        return $this->sendWelcomeEmail;
    }

    public function setSendWelcomeEmail(bool $sendWelcomeEmail): static
    {
        $this->sendWelcomeEmail = $sendWelcomeEmail;

        return $this;
    }

    public function getRole(): ?Role
    {
        return $this->role;
    }

    public function setRole(?Role $role): static
    {
        $this->role = $role;

        return $this;
    }

    /**
     * @see UserInterface
     */
    public function getRoles(): array
    {
        if ($this->role === null) {
            return [];
        }

        $roles = [$this->role->getName()];
        if ($this->role->isAdmin()) {
            $roles[] = 'ROLE_ADMIN';
        }

        return array_unique($roles);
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

    public function getLastname(): ?string
    {
        return $this->lastname;
    }

    public function setLastname(?string $lastname): static
    {
        $this->lastname = $lastname;

        return $this;
    }

    public function getFullName(): string
    {
        return $this->name.($this->lastname ? ' '.$this->lastname : '');
    }

    public function getBirthdate(): ?\DateTime
    {
        return $this->birthdate;
    }

    public function setBirthdate(?\DateTime $birthdate): static
    {
        $this->birthdate = $birthdate;

        return $this;
    }

    public function getGender(): ?UserGender
    {
        return $this->gender;
    }

    public function setGender(?UserGender $gender): static
    {
        $this->gender = $gender;

        return $this;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): static
    {
        $this->phone = $phone;

        return $this;
    }

    public function getAvatar(): ?string
    {
        return $this->avatar;
    }

    public function setAvatar(?string $avatar): static
    {
        $this->avatar = $avatar;

        return $this;
    }

    public function isActive(): ?bool
    {
        return $this->active;
    }

    public function setActive(bool $active): static
    {
        $this->active = $active;

        return $this;
    }

    public function isVerified(): ?bool
    {
        return $this->verified;
    }

    public function setVerified(bool $verified): static
    {
        $this->verified = $verified;

        return $this;
    }

    public function getCreatedAt(): ?\DateTime
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTime $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    #[ORM\PrePersist]
    public function setCreatedAtValue(): void
    {
        $this->createdAt = new \DateTime('now');
    }
}

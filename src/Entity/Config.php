<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Patch;
use App\ApiPlatform\State\ConfigProcessor;
use App\ApiPlatform\State\ConfigProvider;
use App\Repository\ConfigRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: ConfigRepository::class)]
#[ORM\Table(name: 'config')]
#[ApiResource(
    shortName: 'Config',
    operations: [
        new Get(uriTemplate: '/config', uriVariables: [], provider: ConfigProvider::class),
        new Patch(uriTemplate: '/config', uriVariables: [], provider: ConfigProvider::class, processor: ConfigProcessor::class),
    ],
    normalizationContext: ['groups' => ['config:read']],
    denormalizationContext: ['groups' => ['config:write']],
)]
#[ApiResource(
    shortName: 'Settings',
    operations: [
        new Get(uriTemplate: '/settings', uriVariables: [], provider: ConfigProvider::class),
        new Patch(uriTemplate: '/settings', uriVariables: [], provider: ConfigProvider::class, processor: ConfigProcessor::class),
    ],
    normalizationContext: ['groups' => ['settings:read']],
    denormalizationContext: ['groups' => ['settings:write']],
)]
class Config
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['config:read', 'settings:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['settings:read', 'settings:write'])]
    private ?string $appName = null;

    #[ORM\Column(length: 7, nullable: true)]
    #[Groups(['settings:read', 'settings:write'])]
    private ?string $appColor = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['settings:read', 'settings:write'])]
    private ?string $appLogo = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['settings:read', 'settings:write'])]
    private ?string $appFavicon = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['settings:read', 'settings:write'])]
    private ?string $appDescription = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['settings:read', 'settings:write'])]
    private ?string $appTimezone = null;

    #[ORM\Column]
    #[Groups(['config:read', 'config:write'])]
    private ?bool $enablePublic = false;

    #[ORM\Column]
    #[Groups(['config:read', 'config:write'])]
    private ?bool $enableApi = false;

    #[ORM\Column]
    #[Groups(['config:read', 'config:write'])]
    private ?bool $enableResetPassword = false;

    #[ORM\Column]
    #[Groups(['config:read', 'config:write'])]
    private ?bool $enableRegister = false;

    #[ORM\ManyToOne]
    #[Groups(['config:read', 'config:write'])]
    private ?Role $roleDefaultRegister = null;

    #[ORM\Column]
    #[Groups(['config:read', 'config:write'])]
    private ?bool $enableProfileAvatar = false;

    #[ORM\Column]
    #[Groups(['config:read', 'config:write'])]
    private ?bool $enableCookies = false;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['settings:read', 'settings:write'])]
    private ?string $senderEmail = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['settings:read', 'settings:write'])]
    private ?string $privacyText = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['settings:read', 'settings:write'])]
    private ?string $cookiesText = null;

    public function __toString(): string
    {
        return $this->appName ?? '';
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAppName(): ?string
    {
        return $this->appName;
    }

    public function setAppName(?string $appName): static
    {
        $this->appName = $appName;

        return $this;
    }

    public function getAppColor(): ?string
    {
        return $this->appColor;
    }

    public function setAppColor(?string $appColor): static
    {
        $this->appColor = $appColor;

        return $this;
    }

    public function getAppLogo(): ?string
    {
        return $this->appLogo;
    }

    public function setAppLogo(?string $appLogo): static
    {
        $this->appLogo = $appLogo;

        return $this;
    }

    public function getAppFavicon(): ?string
    {
        return $this->appFavicon;
    }

    public function setAppFavicon(?string $appFavicon): static
    {
        $this->appFavicon = $appFavicon;

        return $this;
    }

    public function getAppDescription(): ?string
    {
        return $this->appDescription;
    }

    public function setAppDescription(?string $appDescription): static
    {
        $this->appDescription = $appDescription;

        return $this;
    }

    public function getAppTimezone(): ?string
    {
        return $this->appTimezone;
    }

    public function setAppTimezone(?string $appTimezone): static
    {
        $this->appTimezone = $appTimezone;

        return $this;
    }

    public function isEnablePublic(): ?bool
    {
        return $this->enablePublic;
    }

    public function setEnablePublic(bool $enablePublic): static
    {
        $this->enablePublic = $enablePublic;

        return $this;
    }

    public function isEnableApi(): ?bool
    {
        return $this->enableApi;
    }

    public function setEnableApi(bool $enableApi): static
    {
        $this->enableApi = $enableApi;

        return $this;
    }

    public function isEnableResetPassword(): ?bool
    {
        return $this->enableResetPassword;
    }

    public function setEnableResetPassword(bool $enableResetPassword): static
    {
        $this->enableResetPassword = $enableResetPassword;

        return $this;
    }

    public function isEnableRegister(): ?bool
    {
        return $this->enableRegister;
    }

    public function setEnableRegister(bool $enableRegister): static
    {
        $this->enableRegister = $enableRegister;

        return $this;
    }

    public function getRoleDefaultRegister(): ?Role
    {
        return $this->roleDefaultRegister;
    }

    public function setRoleDefaultRegister(?Role $roleDefaultRegister): static
    {
        $this->roleDefaultRegister = $roleDefaultRegister;

        return $this;
    }

    public function isEnableProfileAvatar(): ?bool
    {
        return $this->enableProfileAvatar;
    }

    public function setEnableProfileAvatar(bool $enableProfileAvatar): static
    {
        $this->enableProfileAvatar = $enableProfileAvatar;

        return $this;
    }

    public function isEnableCookies(): ?bool
    {
        return $this->enableCookies;
    }

    public function setEnableCookies(bool $enableCookies): static
    {
        $this->enableCookies = $enableCookies;

        return $this;
    }

    public function getSenderEmail(): ?string
    {
        return $this->senderEmail;
    }

    public function setSenderEmail(?string $senderEmail): static
    {
        $this->senderEmail = $senderEmail;

        return $this;
    }

    public function getPrivacyText(): ?string
    {
        return $this->privacyText;
    }

    public function setPrivacyText(?string $privacyText): static
    {
        $this->privacyText = $privacyText;

        return $this;
    }

    public function getCookiesText(): ?string
    {
        return $this->cookiesText;
    }

    public function setCookiesText(?string $cookiesText): static
    {
        $this->cookiesText = $cookiesText;

        return $this;
    }
}

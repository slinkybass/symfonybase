<?php

namespace App\Entity;

use App\Repository\EmailTemplateRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[ORM\Entity(repositoryClass: EmailTemplateRepository::class)]
#[ORM\Table(name: 'email_template')]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_CODE_LOCALE', fields: ['code', 'locale'])]
#[UniqueEntity(fields: ['code', 'locale'], message: 'emailTemplateCodeLocaleAlreadyExists')]
class EmailTemplate
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private ?string $code = null;

    #[ORM\Column(length: 10)]
    private ?string $locale = null;

    #[ORM\Column(length: 255)]
    private ?string $subject = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $body = null;

    #[ORM\Column]
    private ?bool $isLayout = false;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?self $layout = null;

    public function __toString(): string
    {
        return $this->subject ?: ($this->code ?? '');
    }

    /**
     * Merges optional layout shell (`{{ content }}`) with the body HTML.
     *
     * Prefers replacing a wrapping `<p>{{ content }}</p>` so block body HTML
     * is not nested inside a paragraph (invalid HTML, uneven spacing vs TinyMCE).
     */
    public function getFullContent(): string
    {
        $body = $this->body ?? '';
        $layoutBody = $this->layout?->getBody() ?? '';
        if ($layoutBody !== '') {
            if (str_contains($layoutBody, '<p>{{ content }}</p>')) {
                return str_replace('<p>{{ content }}</p>', $body, $layoutBody);
            }

            return str_replace('{{ content }}', $body, $layoutBody);
        }

        return $body;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(string $code): static
    {
        $this->code = $code;

        return $this;
    }

    public function getLocale(): ?string
    {
        return $this->locale;
    }

    public function setLocale(string $locale): static
    {
        $this->locale = $locale;

        return $this;
    }

    public function getSubject(): ?string
    {
        return $this->subject;
    }

    public function setSubject(string $subject): static
    {
        $this->subject = $subject;

        return $this;
    }

    public function getBody(): ?string
    {
        return $this->body;
    }

    public function setBody(?string $body): static
    {
        $this->body = $body;

        return $this;
    }

    public function isLayout(): ?bool
    {
        return $this->isLayout;
    }

    public function setIsLayout(bool $isLayout): static
    {
        $this->isLayout = $isLayout;

        return $this;
    }

    public function getLayout(): ?self
    {
        return $this->layout;
    }

    public function setLayout(?self $layout): static
    {
        $this->layout = $layout;

        return $this;
    }
}

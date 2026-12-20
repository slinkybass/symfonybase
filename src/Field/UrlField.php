<?php

namespace App\Field;

use App\Field\Trait\ContactLinkFieldTrait;
use App\Field\Trait\FieldTrait;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldInterface;
use EasyCorp\Bundle\EasyAdminBundle\Field\UrlField as EasyField;
use Symfony\Contracts\Translation\TranslatableInterface;

/** EasyAdmin `UrlField` wrapper with `FieldTrait`. Chain `asContactLink()` for the compact index UI. */
class UrlField implements FieldInterface
{
    use FieldTrait {
        applyDefaults as applyDefaultsTrait;
    }
    use ContactLinkFieldTrait;
    private EasyField $innerField;

    public static function new(string $propertyName, TranslatableInterface|string|bool|null $label = null): self
    {
        $field = new self();
        $field->innerField = EasyField::new($propertyName, $label);
        $field->initField($field->innerField);

        return $field;
    }

    private function applyDefaults(): void
    {
        $this->applyDefaultsTrait();
    }

    /** @return list<string> */
    protected function contactLinkKinds(): array
    {
        return [self::CONTACT_LINK_URL];
    }

    protected function defaultContactLinkKind(): string
    {
        return self::CONTACT_LINK_URL;
    }

    /** Scheme prepended when the value has none (e.g. `https`). */
    public function setDefaultProtocol(string $protocol): self
    {
        $this->innerField->setDefaultProtocol($protocol);

        return $this;
    }
}

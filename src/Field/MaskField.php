<?php

namespace App\Field;

use App\Field\Trait\ContactLinkFieldTrait;
use App\Field\Trait\FieldTrait;
use App\Field\Trait\IMaskFieldTrait;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldInterface;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField as EasyField;
use Symfony\Contracts\Translation\TranslatableInterface;

/** EasyAdmin `TextField` wrapper with IMask plugin options. Chain `asContactLink('phone')` for the compact index UI. */
class MaskField implements FieldInterface
{
    use FieldTrait {
        applyDefaults as applyDefaultsTrait;
    }
    use IMaskFieldTrait;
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
        $this->enablePlugin();
    }

    /** @return list<string> */
    protected function contactLinkKinds(): array
    {
        return [self::CONTACT_LINK_PHONE];
    }

    protected function defaultContactLinkKind(): string
    {
        throw new \LogicException('Pass a contact link kind ("phone") when calling asContactLink() on this field.');
    }
}

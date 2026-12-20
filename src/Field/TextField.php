<?php

namespace App\Field;

use App\Field\Trait\ContactLinkFieldTrait;
use App\Field\Trait\FieldTrait;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldInterface;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField as EasyField;
use Symfony\Contracts\Translation\TranslatableInterface;

/** EasyAdmin `TextField` wrapper with `FieldTrait`. Chain `asContactLink()` with an explicit kind for the compact index UI. For an address, chain `asContactLink('address')`; maps accept `setMapZoom()`, `setMapType()`, `setShowMap()` and `setMapHeight()`. */
class TextField implements FieldInterface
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
}

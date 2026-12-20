<?php

namespace App\Field\Trait;

/**
 * Opt-in compact index UI for email, phone, URL and address values: icon with copy and a primary action.
 * Detail keeps the text link, except address, which shows the value and a map. Forms are unchanged.
 *
 * `EmailField` defaults to email; `TelephoneField` defaults to phone; `UrlField` defaults to url.
 * `TextField` requires an explicit kind. `MaskField` accepts phone. `TextareaField` accepts address.
 *
 * Address maps default to zoom 16 and roadmap. Chain `setMapZoom()`, `setMapType()`, `setShowMap()`
 * and `setMapHeight()` after `asContactLink('address')`. Language follows the UI locale.
 */
trait ContactLinkFieldTrait
{
    public const CONTACT_LINK_EMAIL = 'email';
    public const CONTACT_LINK_PHONE = 'phone';
    public const CONTACT_LINK_URL = 'url';
    public const CONTACT_LINK_ADDRESS = 'address';
    public const OPTION_CONTACT_LINK_KIND = 'contactLinkKind';
    public const CSS_CLASS_CONTACT_LINK = 'contact-link-column';
    public const TEMPLATE_CONTACT_LINK = 'field/contactLink.html.twig';

    public const MAP_TYPE_ROADMAP = 'roadmap';
    public const MAP_TYPE_SATELLITE = 'satellite';
    public const OPTION_MAP_ZOOM = 'contactLinkMapZoom';
    public const OPTION_MAP_TYPE = 'contactLinkMapType';
    public const OPTION_SHOW_MAP = 'contactLinkShowMap';
    public const OPTION_MAP_HEIGHT = 'contactLinkMapHeight';
    public const DEFAULT_MAP_ZOOM = 16;
    public const DEFAULT_MAP_TYPE = 'roadmap';
    public const DEFAULT_SHOW_MAP = true;
    public const MIN_MAP_ZOOM = 0;
    public const MAX_MAP_ZOOM = 21;

    /**
     * Use the compact contact-link UI on index. Omit `$kind` to use the field default.
     */
    public function asContactLink(?string $kind = null): self
    {
        $kind ??= $this->defaultContactLinkKind();
        $allowedKinds = $this->contactLinkKinds();
        if (!\in_array($kind, $allowedKinds, true)) {
            throw new \InvalidArgumentException(sprintf('Contact link kind must be one of "%s", "%s" given.', implode('", "', $allowedKinds), $kind));
        }

        $this->setTemplatePath(self::TEMPLATE_CONTACT_LINK);
        $this->addCssClass(self::CSS_CLASS_CONTACT_LINK);
        $this->setTextAlign('center');
        $this->setCustomOption(self::OPTION_CONTACT_LINK_KIND, $kind);

        if (self::CONTACT_LINK_ADDRESS === $kind) {
            $this->setCustomOption(self::OPTION_MAP_ZOOM, self::DEFAULT_MAP_ZOOM);
            $this->setCustomOption(self::OPTION_MAP_TYPE, self::DEFAULT_MAP_TYPE);
            $this->setCustomOption(self::OPTION_SHOW_MAP, self::DEFAULT_SHOW_MAP);
        }

        return $this;
    }

    /** Initial map zoom on address detail, from 0 (world) to 21 (building). Default 16. */
    public function setMapZoom(int $zoom): self
    {
        $this->assertAddressContactLink();

        if ($zoom < self::MIN_MAP_ZOOM || $zoom > self::MAX_MAP_ZOOM) {
            throw new \InvalidArgumentException(sprintf('Map zoom must be between %d and %d, %d given.', self::MIN_MAP_ZOOM, self::MAX_MAP_ZOOM, $zoom));
        }

        $this->setCustomOption(self::OPTION_MAP_ZOOM, $zoom);

        return $this;
    }

    /** Map tiles on address detail: `roadmap` (default) or `satellite`. */
    public function setMapType(string $mapType): self
    {
        $this->assertAddressContactLink();

        $allowedTypes = [self::MAP_TYPE_ROADMAP, self::MAP_TYPE_SATELLITE];
        if (!\in_array($mapType, $allowedTypes, true)) {
            throw new \InvalidArgumentException(sprintf('Map type must be one of "%s", "%s" given.', implode('", "', $allowedTypes), $mapType));
        }

        $this->setCustomOption(self::OPTION_MAP_TYPE, $mapType);

        return $this;
    }

    /** Show the address map on detail. Default on. */
    public function setShowMap(bool $show = true): self
    {
        $this->assertAddressContactLink();
        $this->setCustomOption(self::OPTION_SHOW_MAP, $show);

        return $this;
    }

    /** CSS height of the address map on detail. Default is the `contact-link-map` stylesheet value. */
    public function setMapHeight(string $height): self
    {
        $this->assertAddressContactLink();

        $height = trim($height);
        if ('' === $height) {
            throw new \InvalidArgumentException('Map height must be a non-empty CSS length.');
        }

        $this->setCustomOption(self::OPTION_MAP_HEIGHT, $height);

        return $this;
    }

    /** @return list<string> */
    protected function contactLinkKinds(): array
    {
        return [self::CONTACT_LINK_EMAIL, self::CONTACT_LINK_PHONE, self::CONTACT_LINK_URL, self::CONTACT_LINK_ADDRESS];
    }

    protected function defaultContactLinkKind(): string
    {
        throw new \LogicException('Pass a contact link kind ("email", "phone", "url" or "address") when calling asContactLink() on this field.');
    }

    private function assertAddressContactLink(): void
    {
        if (self::CONTACT_LINK_ADDRESS !== $this->dto->getCustomOption(self::OPTION_CONTACT_LINK_KIND)) {
            throw new \LogicException('Map options require asContactLink("address") on this field.');
        }
    }
}

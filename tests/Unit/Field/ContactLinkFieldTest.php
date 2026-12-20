<?php

namespace App\Tests\Unit\Field;

use App\Field\EmailField;
use App\Field\MaskField;
use App\Field\TelephoneField;
use App\Field\TextareaField;
use App\Field\TextField;
use App\Field\UrlField;
use PHPUnit\Framework\TestCase;

final class ContactLinkFieldTest extends TestCase
{
    public function testEmailFieldDefaultsToEmailContactLink(): void
    {
        $dto = EmailField::new('email')->asContactLink()->getAsDto();

        self::assertSame(EmailField::TEMPLATE_CONTACT_LINK, $dto->getTemplatePath());
        self::assertSame(EmailField::CONTACT_LINK_EMAIL, $dto->getCustomOption(EmailField::OPTION_CONTACT_LINK_KIND));
        self::assertStringContainsString(EmailField::CSS_CLASS_CONTACT_LINK, (string) $dto->getCssClass());
    }

    public function testTelephoneAndUrlFieldsUseTheirDefaultKind(): void
    {
        self::assertSame(
            EmailField::CONTACT_LINK_PHONE,
            TelephoneField::new('phone')->asContactLink()->getAsDto()->getCustomOption(EmailField::OPTION_CONTACT_LINK_KIND),
        );
        self::assertSame(
            EmailField::CONTACT_LINK_URL,
            UrlField::new('website')->asContactLink()->getAsDto()->getCustomOption(EmailField::OPTION_CONTACT_LINK_KIND),
        );
    }

    public function testTextFieldRequiresAnExplicitKind(): void
    {
        $this->expectException(\LogicException::class);
        TextField::new('address')->asContactLink();
    }

    public function testTextFieldAcceptsAddressAndSetsMapDefaults(): void
    {
        $dto = TextField::new('address')->asContactLink(EmailField::CONTACT_LINK_ADDRESS)->getAsDto();

        self::assertSame(EmailField::CONTACT_LINK_ADDRESS, $dto->getCustomOption(EmailField::OPTION_CONTACT_LINK_KIND));
        self::assertSame(EmailField::DEFAULT_MAP_ZOOM, $dto->getCustomOption(EmailField::OPTION_MAP_ZOOM));
        self::assertSame(EmailField::DEFAULT_MAP_TYPE, $dto->getCustomOption(EmailField::OPTION_MAP_TYPE));
        self::assertTrue($dto->getCustomOption(EmailField::OPTION_SHOW_MAP));
    }

    public function testMaskAndTextareaRejectTheWrongKind(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        MaskField::new('phone')->asContactLink(EmailField::CONTACT_LINK_EMAIL);
    }

    public function testTextareaRequiresAddressKind(): void
    {
        $this->expectException(\LogicException::class);
        TextareaField::new('address')->asContactLink();
    }

    public function testMapOptionsRequireAddressKind(): void
    {
        $this->expectException(\LogicException::class);
        EmailField::new('email')->asContactLink()->setMapZoom(12);
    }

    public function testEmailFieldRejectsAForeignKind(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        EmailField::new('email')->asContactLink(EmailField::CONTACT_LINK_PHONE);
    }
}

<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Functional\Fixture;

use Setono\SyliusCMSPlugin\Attribute\AsLinkTarget;
use Setono\SyliusCMSPlugin\Link\RefCheckingLinkTargetInterface;
use Setono\SyliusCMSPlugin\Link\ResolvedLink;
use Setono\SyliusCMSPlugin\Rendering\RenderContext;

/**
 * A project's link target that checks its refs, as a project adds one: a chat on WhatsApp with a phone number in
 * international format, such as "+45 12 34 56 78", which editors type per locale. Publish refuses a ref that isn't one,
 * in a Link field and in rich text alike. Only ProjectChecksKernel registers it
 */
#[AsLinkTarget(code: 'app_whatsapp', label: 'app.cms.link_target.whatsapp', translatableRef: true)]
final class WhatsAppLinkTarget implements RefCheckingLinkTargetInterface
{
    /** A plus, then the country code and the number, with spaces between groups of digits */
    private const NUMBER = '/^\+[1-9][0-9]*(?: [0-9]+)*$/';

    public function resolve(string $ref, RenderContext $context): ?ResolvedLink
    {
        if (null !== $this->refError($ref)) {
            return null;
        }

        return new ResolvedLink('app_whatsapp', $ref, 'https://wa.me/' . str_replace(['+', ' '], '', $ref), $ref);
    }

    public function search(string $query, string $localeCode): iterable
    {
        return [];
    }

    public function refError(string $ref): ?string
    {
        return 1 === preg_match(self::NUMBER, $ref) ? null : 'app.cms.whatsapp.not_a_number';
    }
}

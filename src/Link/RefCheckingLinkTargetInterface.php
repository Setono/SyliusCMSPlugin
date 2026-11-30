<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Link;

/**
 * A link target that refuses some refs on publish, such as the url target's javascript: URL, in a Link field and in a
 * link in rich text alike. Optional: a target without it takes any ref, and a ref whose record is gone is a broken
 * reference, which the admin flags, rather than an error. See "Link targets" in docs/spec/extending.md
 */
interface RefCheckingLinkTargetInterface extends LinkTargetInterface
{
    /**
     * Why publish refuses the ref, as a translation key in the validators domain, or null when it takes it
     *
     * @param string $ref one locale's ref, for a target whose refs are per locale
     */
    public function refError(string $ref): ?string;
}

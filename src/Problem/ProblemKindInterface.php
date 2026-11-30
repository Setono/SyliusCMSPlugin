<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Problem;

use Setono\SyliusCMSPlugin\Model\EntryInterface;

/**
 * A kind of problem the admin flags, such as a block of a type the code no longer has. A project adds one as a service
 * that implements it, which autoconfiguration registers, so it changes nothing else: the entry's overview page lists its
 * problems, and the lists' marker, the Needs attention filter and the Content badge count them with the entry's other
 * problems. setono:cms:lint reports a kind too when its service is also tagged setono_sylius_cms.problem_kind with
 * `lint: true`. See "Problem kinds" in docs/spec/extending.md and "Problems" in docs/spec/admin.md
 */
interface ProblemKindInterface
{
    /**
     * The problems of this kind in the entry. It's called whenever the entry is counted, as its problems are stored with
     * it, and on its overview page, so it reads only what it needs, and never writes
     *
     * @param EntryInterface $entry the entry as it's checked, with its block tree upgraded: in the admin, its working
     *                              copy; in setono:cms:lint, its published content and its draft, one at a time
     *
     * @return iterable<Problem>
     */
    public function findIn(EntryInterface $entry): iterable;
}

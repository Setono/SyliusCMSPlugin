<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Problem;

use Setono\SyliusCMSPlugin\Preset\Preset;

/**
 * A kind of problem a preset can have, such as blocks of a type the code no longer has. A project adds one as a service
 * that implements it, which autoconfiguration registers. Every kind is asked about every preset editors are offered,
 * code presets and editor presets alike, once a request, and the Overview's Needs attention lists the problems, which
 * the Content badge counts. See "Problem kinds" in docs/spec/extending.md and "Problems" in docs/spec/admin.md
 */
interface PresetProblemKindInterface
{
    /**
     * @return iterable<PresetProblem>
     */
    public function findIn(Preset $preset): iterable;
}

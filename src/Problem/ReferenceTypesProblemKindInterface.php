<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Problem;

/**
 * A kind about the records of every reference type a loader loads, such as a broken reference. The records it reads are
 * those its own methods declare, and those of each reference type loader, by the class and field its
 * #[AsReferenceTypeLoader] names, which RegisterProblemKindsPass reads while the container builds, so a project's own
 * reference type counts as the shipped ones do
 *
 * @internal
 */
interface ReferenceTypesProblemKindInterface extends ReferenceProblemKindInterface
{
}

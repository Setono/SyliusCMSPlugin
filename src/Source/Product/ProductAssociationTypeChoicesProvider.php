<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Source\Product;

use Setono\SyliusCMSPlugin\Field\ChoicesProviderInterface;
use Setono\SyliusCMSPlugin\Localization\TranslatedName;
use Sylius\Component\Product\Model\ProductAssociationTypeInterface;
use Sylius\Resource\Doctrine\Persistence\RepositoryInterface;
use Symfony\Contracts\Service\ResetInterface;

/**
 * The store's association types, by code, with their names in the locale asked for, or their codes where they have no
 * name in it, ordered by that name, for the Associations source's association type. They're read once per request
 *
 * Its class name is promised, so a project's Choice field can name it in choicesProvider. Its constructor is internal.
 * See "Dynamic choices" in docs/spec/extending.md
 */
final class ProductAssociationTypeChoicesProvider implements ChoicesProviderInterface, ResetInterface
{
    /** @var array<ProductAssociationTypeInterface>|null */
    private ?array $types = null;

    /**
     * @internal
     *
     * @param RepositoryInterface<ProductAssociationTypeInterface> $associationTypeRepository
     */
    public function __construct(private readonly RepositoryInterface $associationTypeRepository)
    {
    }

    public function getChoices(string $localeCode): array
    {
        $this->types ??= $this->associationTypeRepository->findBy([], ['code' => 'ASC']);

        $choices = [];
        foreach ($this->types as $type) {
            $code = $type->getCode();
            if (null !== $code) {
                $choices[$code] = TranslatedName::of($type, $localeCode) ?? $code;
            }
        }

        uasort($choices, strnatcasecmp(...));

        return $choices;
    }

    /**
     * @internal
     */
    public function reset(): void
    {
        $this->types = null;
    }
}

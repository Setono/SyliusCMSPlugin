<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Targeting;

use Setono\SyliusCMSPlugin\Field\RecordChoicesProviderInterface;
use Sylius\Component\Customer\Model\CustomerGroupInterface;
use Sylius\Resource\Doctrine\Persistence\RepositoryInterface;
use Symfony\Contracts\Service\ResetInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * What a customer group condition picks from: guests and customers signed in without a group, then the store's
 * customer groups, by code, with their names. The groups are read once per request.
 * See "Reserved customer group values" in docs/spec/content-model.md
 *
 * Its class name is promised, so a project's Choice field can name it in choicesProvider. Its constructor is internal.
 * See "Dynamic choices" in docs/spec/extending.md
 */
final class CustomerGroupChoicesProvider implements RecordChoicesProviderInterface, ResetInterface
{
    /** @var array<array-key, string>|null */
    private ?array $groups = null;

    /**
     * @internal
     *
     * @param RepositoryInterface<CustomerGroupInterface> $customerGroupRepository
     */
    public function __construct(
        private readonly RepositoryInterface $customerGroupRepository,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function getChoices(string $localeCode): array
    {
        if (null === $this->groups) {
            $this->groups = [];
            foreach ($this->customerGroupRepository->findBy([], ['name' => 'ASC']) as $group) {
                $code = $group->getCode();
                if (null !== $code) {
                    $this->groups[$code] = $group->getName() ?? $code;
                }
            }
        }

        return [
            CustomerGroupValue::GUEST => $this->translator->trans('setono_sylius_cms.ui.audience.guests', [], null, $localeCode),
            CustomerGroupValue::NO_GROUP => $this->translator->trans('setono_sylius_cms.ui.audience.no_group', [], null, $localeCode),
        ] + $this->groups;
    }

    /**
     * @internal
     */
    public function reset(): void
    {
        $this->groups = null;
    }
}

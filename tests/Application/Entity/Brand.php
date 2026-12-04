<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Tests\Application\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * The test application's brands, a project's own records that aren't entries, which content refers to by code: a list
 * field of them lists those that are enabled (tests/Functional/Fixture/Brands.php)
 */
#[ORM\Entity]
#[ORM\Table(name: 'app_brand')]
class Brand
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    public function __construct(
        #[ORM\Column(type: 'string', unique: true)]
        private string $code,
        #[ORM\Column(type: 'string')]
        private string $name,
        #[ORM\Column(type: 'boolean')]
        private bool $enabled = true,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $code): void
    {
        $this->code = $code;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }
}

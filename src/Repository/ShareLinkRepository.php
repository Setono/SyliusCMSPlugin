<?php

declare(strict_types=1);

namespace Setono\SyliusCMSPlugin\Repository;

use Setono\SyliusCMSPlugin\Model\EntryInterface;
use Setono\SyliusCMSPlugin\Model\ShareLinkInterface;
use Setono\SyliusCMSPlugin\Model\UtcColumn;
use Sylius\Bundle\ResourceBundle\Doctrine\ORM\EntityRepository;

/**
 * The share link resource's repository. Share links made at the same time are ordered by id, the order they were stored in
 *
 * @internal
 */
class ShareLinkRepository extends EntityRepository implements ShareLinkRepositoryInterface
{
    public function findOneById(int $id): ?ShareLinkInterface
    {
        $shareLink = $this->find($id);

        return $shareLink instanceof ShareLinkInterface ? $shareLink : null;
    }

    public function lookUpToken(string $token): ?array
    {
        /** @var array{entry: string, channel: string, locale: string, shownTo: string, date: \DateTimeImmutable|null, placement: string|null, sampleKey: string|null, sampleRef: string|null}|null $shareLink */
        $shareLink = $this->createQueryBuilder('o')
            ->select('sharedEntry.uuid AS entry', 'o.channelCode AS channel', 'o.localeCode AS locale', 'o.shownTo AS shownTo', 'o.date AS date', 'sharedPlacement.uuid AS placement', 'o.sampleKey AS sampleKey', 'o.sampleRef AS sampleRef')
            ->join('o.entry', 'sharedEntry')
            ->leftJoin('o.placement', 'sharedPlacement')
            ->andWhere('o.token = :token')
            ->setParameter('token', $token)
            ->getQuery()
            ->getOneOrNullResult()
        ;

        if (null === $shareLink) {
            return null;
        }

        $shareLink['date'] = UtcColumn::read($shareLink['date']);

        return $shareLink;
    }

    public function findByEntry(EntryInterface $entry): array
    {
        /** @var list<ShareLinkInterface> $shareLinks */
        $shareLinks = $this->createQueryBuilder('o')
            ->andWhere('o.entry = :entry')
            ->setParameter('entry', $entry)
            ->addOrderBy('o.createdAt', 'DESC')
            ->addOrderBy('o.id', 'DESC')
            ->getQuery()
            ->getResult()
        ;

        return $shareLinks;
    }
}

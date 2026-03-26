<?php

namespace App\Repository;

use App\Entity\Candidature;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Candidature>
 */
class CandidatureRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Candidature::class);
    }

    public function findAppliedOfferIdsByUser(\App\Entity\User $user): array
    {
        return array_column(
            $this->createQueryBuilder('c')
                ->select('IDENTITY(c.offer) as offerId')
                ->where('c.user = :user')
                ->setParameter('user', $user)
                ->getQuery()
                ->getArrayResult(),
            'offerId'
        );
    }
}

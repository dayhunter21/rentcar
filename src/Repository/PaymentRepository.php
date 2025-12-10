<?php

namespace App\Repository;

use App\Entity\Payment;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Payment>
 */
class PaymentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Payment::class);
    }

    /**
     * Récupère les revenus totaux
     */
    public function getTotalRevenue(): string
    {
        $result = $this->createQueryBuilder('p')
            ->select('SUM(p.amount) as total')
            ->andWhere('p.status = :status')
            ->setParameter('status', 'completed')
            ->getQuery()
            ->getOneOrNullResult();

        return $result['total'] ?? '0';
    }

    /**
     * Revenus mensuels
     */
    public function getMonthlyRevenue(\DateTime $month): string
    {
        $firstDay = new \DateTime($month->format('Y-m-01'));
        $lastDay = new \DateTime($month->format('Y-m-t'));

        $result = $this->createQueryBuilder('p')
            ->select('SUM(p.amount) as total')
            ->andWhere('p.status = :status')
            ->andWhere('p.paymentDate >= :start')
            ->andWhere('p.paymentDate <= :end')
            ->setParameter('status', 'completed')
            ->setParameter('start', $firstDay)
            ->setParameter('end', $lastDay)
            ->getQuery()
            ->getOneOrNullResult();

        return $result['total'] ?? '0';
    }
}

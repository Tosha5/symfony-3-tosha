<?php

namespace App\Repository;

use App\Entity\Contact;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Contact>
 */
class ContactRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Contact::class);
    }

    /**
     * Поиск контактов по имени, фамилии, телефону, e-mail или компании.
     *
     * @return Contact[]
     */
    public function search(?string $query = null): array
    {
        $qb = $this->createQueryBuilder('c')
            ->addSelect('cat', 't')
            ->leftJoin('c.category', 'cat')
            ->leftJoin('c.tags', 't')
            ->orderBy('c.lastName', 'ASC')
            ->addOrderBy('c.firstName', 'ASC');

        if ($query !== null && trim($query) !== '') {
            $term = '%'.mb_strtolower(trim($query)).'%';
            $qb->andWhere(
                'LOWER(c.firstName) LIKE :term
                OR LOWER(c.lastName) LIKE :term
                OR LOWER(c.phone) LIKE :term
                OR LOWER(c.email) LIKE :term
                OR LOWER(c.company) LIKE :term'
            )->setParameter('term', $term);
        }

        return $qb->getQuery()->getResult();
    }

    public function findOneByPhone(string $phone): ?Contact
    {
        return $this->findOneBy(['phone' => $phone]);
    }
}

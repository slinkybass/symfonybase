<?php

namespace App\Repository;

use App\Entity\EmailTemplate;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<EmailTemplate>
 */
class EmailTemplateRepository extends AbstractRepository
{
    protected static string $alias = 'et';

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EmailTemplate::class);
    }
}

<?php

namespace App\Doctrine;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use App\Entity\Commande;
use Doctrine\ORM\QueryBuilder;

/**
 * GET /api/commandes-en-cours : ne renvoie que les commandes au statut "en_preparation".
 */
final class CommandesEnCoursExtension implements QueryCollectionExtensionInterface
{
    public function applyToCollection(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        if (Commande::class !== $resourceClass || 'commandes_en_cours' !== $operation?->getName()) {
            return;
        }

        $alias = $queryBuilder->getRootAliases()[0];
        $param = $queryNameGenerator->generateParameterName('statut');
        $queryBuilder
            ->andWhere(\sprintf('%s.statut = :%s', $alias, $param))
            ->setParameter($param, Commande::STATUT_EN_PREPARATION);
    }
}

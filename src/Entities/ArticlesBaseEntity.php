<?php

declare(strict_types=1);

namespace Pisko\CardMarket\Entities;

/**
 * Batch wrapper around {@see ArticleBaseEntity} (idArticle + amount).
 *
 * Used for batch stock quantity operations (PUT /stock/increase and
 * /stock/decrease) where each article only carries idArticle and amount,
 * as opposed to {@see ArticlesEntity} which wraps full ArticleEntity objects
 * used for add/update (POST/PUT /stock).
 */
class ArticlesBaseEntity extends MultipleEntity
{
    protected string $childEntity = ArticleBaseEntity::class;

    public function __construct(ArticleBaseEntity|array $entities)
    {
        parent::__construct($entities);
    }

    public function getMe(array $entities): MultipleEntity
    {
        return new self($entities);
    }
}

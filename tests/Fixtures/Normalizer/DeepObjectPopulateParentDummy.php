<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Fixtures\Normalizer;

/**
 * @author Jérôme Desjardin <jewome62@gmail.com>
 */
class DeepObjectPopulateParentDummy
{
    /**
     * @var DeepObjectPopulateChildDummy|null
     */
    private $child;

    public function setChild(?DeepObjectPopulateChildDummy $child): void
    {
        $this->child = $child;
    }

    public function getChild(): ?DeepObjectPopulateChildDummy
    {
        return $this->child;
    }
}

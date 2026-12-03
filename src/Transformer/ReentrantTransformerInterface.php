<?php

declare(strict_types=1);

namespace AutoMapper\Transformer;

/**
 * A transformer that can call the mapping again with the current context, like an ObjectMapper transform calling the
 * object mapper: the mapped object is registered in the context so that a circular reference reuses it.
 *
 * @internal
 */
interface ReentrantTransformerInterface
{
    public function isReentrant(): bool;
}

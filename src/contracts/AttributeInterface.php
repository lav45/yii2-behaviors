<?php declare(strict_types=1);

namespace lav45\behaviors\contracts;

/**
 * Interface AttributeInterface
 * @package lav45\behaviors\contracts
 */
interface AttributeInterface
{
    public function hasAttribute(string $name): bool;

    public function getAttribute(string $name): mixed;

    public function setAttribute(string $name, mixed $value): void;
}

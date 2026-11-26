<?php declare(strict_types=1);

namespace lav45\behaviors\contracts;

/**
 * Interface AttributeChangeInterface
 * @package lav45\behaviors\contracts
 */
interface AttributeChangeInterface extends AttributeInterface
{
    public function isAttributeChanged(string $name, bool $identical = true): bool;

    public function getOldAttribute(string $name): mixed;

    public function setOldAttribute(string $name, mixed $value): void;
}

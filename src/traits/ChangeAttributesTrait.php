<?php declare(strict_types=1);

namespace lav45\behaviors\traits;

/**
 * Class ChangeAttributesTrait
 * @package lav45\behaviors
 */
trait ChangeAttributesTrait
{
    /** @var array<mixed> */
    private array $data = [];
    /** @var array<mixed> */
    private array $oldData = [];

    private bool $isDataLoaded = false;

    abstract protected function readData(): void;

    public function isAttributeChanged(string $name, bool $identical = true): bool
    {
        $this->loadData();
        if (isset($this->data[$name], $this->oldData[$name])) {
            if ($identical) {
                return $this->data[$name] !== $this->oldData[$name];
            }
            return $this->data[$name] != $this->oldData[$name];
        }
        return isset($this->data[$name]) || isset($this->oldData[$name]);
    }

    public function getOldAttribute(string $name): mixed
    {
        $this->loadData();
        return $this->oldData[$name] ?? null;
    }

    /**
     * Sets the old value of the named attribute.
     * @param string $name the attribute name
     * @param mixed $value the old attribute value.
     */
    public function setOldAttribute(string $name, mixed $value): void
    {
        $this->loadData();
        $this->oldData[$name] = $value;
    }

    public function reloadData(): void
    {
        $this->isDataLoaded = false;
        $this->loadData();
    }

    public function loadData(): void
    {
        if ($this->isDataLoaded) {
            return;
        }
        $this->isDataLoaded = true;
        if ($this->owner->getIsNewRecord() === false) {
            $this->readData();
        }
    }
}

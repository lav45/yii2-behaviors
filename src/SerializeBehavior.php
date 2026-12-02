<?php declare(strict_types=1);

namespace lav45\behaviors;

use lav45\behaviors\contracts\AttributeChangeInterface;
use lav45\behaviors\traits\ChangeAttributesTrait;
use lav45\behaviors\traits\SerializeTrait;
use yii\base\Component;
use yii\base\InvalidConfigException;
use yii\db\AfterSaveEvent;
use yii\db\BaseActiveRecord;

/**
 * Class SerializeBehavior
 * @package lav45\behaviors
 *
 * @property BaseActiveRecord $owner
 */
class SerializeBehavior extends AttributeBehavior implements AttributeChangeInterface
{
    use SerializeTrait;

    use ChangeAttributesTrait;

    /**
     * @var string field in the database in which all data will be stored
     */
    public string $storageAttribute;

    private bool $changeStorageAttribute = false;

    /**
     * @inheritdoc
     * @return array<string, string>
     */
    public function events(): array
    {
        return [
            BaseActiveRecord::EVENT_AFTER_FIND => 'reloadData',
            BaseActiveRecord::EVENT_AFTER_REFRESH => 'reloadData',
            BaseActiveRecord::EVENT_BEFORE_INSERT => 'beforeSave',
            BaseActiveRecord::EVENT_BEFORE_UPDATE => 'beforeSave',
        ];
    }

    /**
     * @param Component $owner
     */
    public function attach($owner): void
    {
        parent::attach($owner);
        $owner->on(BaseActiveRecord::EVENT_AFTER_INSERT, [$this, 'afterSave'], null, false);
        $owner->on(BaseActiveRecord::EVENT_AFTER_UPDATE, [$this, 'afterSave'], null, false);
    }

    protected function readData(): void
    {
        $data = $this->decodeData($this->owner[$this->storageAttribute]);
        $this->oldData = $this->data = \is_array($data) ? $data : [];
    }

    public function beforeSave(): void
    {
        $this->loadData();
        if ($this->data !== $this->oldData) {
            $this->owner[$this->storageAttribute] = $this->encodeData($this->data);
            $this->changeStorageAttribute = true;
        }
    }

    public function afterSave(AfterSaveEvent $event): void
    {
        foreach ($this->data as $key => $_) {
            $attribute = $this->attributes[$key] ?? null;
            $old = $this->oldData[$key] ?? null;

            if ($old === null && $attribute !== null) {
                if ($attribute instanceof \Closure || (\is_array($attribute) && \is_callable($attribute))) {
                    $old = $attribute();
                } else {
                    $old = $attribute;
                }
            }

            if ($this->data[$key] !== $old) {
                $event->changedAttributes[$key] = $old;
            }
        }

        $this->oldData = $this->data;
        $this->changeStorageAttribute = false;
    }

    /**
     * @param array<int|string, mixed> $data
     * @throws InvalidConfigException
     */
    public function setAttributes(array $data): void
    {
        $this->attributes = [];
        foreach ($data as $key => $value) {
            if (\is_int($key)) {
                if (\is_string($value) === false) {
                    throw new InvalidConfigException('Attribute name must be a string.');
                }
                $key = $value;
                $value = null;
            }
            $this->attributes[$key] = $value;
        }
    }

    public function getAttribute(string $name): mixed
    {
        $this->loadData();
        if (\array_key_exists($name, $this->data)) {
            return $this->data[$name];
        }

        $value = $this->attributes[$name];

        if ($value instanceof \Closure || (\is_array($value) && \is_callable($value))) {
            return $value();
        }

        return $value;
    }

    public function setAttribute(string $name, mixed $value): void
    {
        $this->loadData();
        $this->data[$name] = $value;
        if ($this->changeStorageAttribute === true) {
            $this->beforeSave();
        }
    }
}

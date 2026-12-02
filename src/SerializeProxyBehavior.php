<?php declare(strict_types=1);

namespace lav45\behaviors;

use lav45\behaviors\contracts\AttributeChangeInterface;
use lav45\behaviors\traits\ChangeAttributesTrait;
use lav45\behaviors\traits\SerializeTrait;
use yii\db\BaseActiveRecord;

/**
 * Class SerializeProxyBehavior
 * @package lav45\behaviors
 *
 * @property BaseActiveRecord $owner
 */
class SerializeProxyBehavior extends AttributeBehavior implements AttributeChangeInterface
{
    use SerializeTrait;

    use ChangeAttributesTrait;

    /**
     * @var array<string, string> target attribute => storage attribute
     */
    public array $attributes = [];

    /**
     * @inheritdoc
     * @return array<string, string>
     */
    public function events(): array
    {
        return [
            BaseActiveRecord::EVENT_AFTER_FIND => 'reloadData',
            BaseActiveRecord::EVENT_AFTER_REFRESH => 'reloadData',
            BaseActiveRecord::EVENT_BEFORE_INSERT => 'saveData',
            BaseActiveRecord::EVENT_BEFORE_UPDATE => 'saveData',
        ];
    }

    protected function readData(): void
    {
        foreach ($this->attributes as $target => $storage) {
            $this->data[$target] = $this->decodeData($this->owner[$storage]);
            $this->oldData[$target] = $this->data[$target];
        }
    }

    public function saveData(): void
    {
        $this->loadData();
        foreach ($this->attributes as $target => $storage) {
            if (\array_key_exists($target, $this->data)) {
                $this->oldData[$target] = $this->data[$target];
                $this->owner[$storage] = $this->encodeData($this->data[$target]);
            }
        }
    }

    public function getAttribute(string $name): mixed
    {
        $this->loadData();
        return $this->data[$name] ?? null;
    }

    public function setAttribute(string $name, mixed $value): void
    {
        $this->loadData();
        $this->data[$name] = $value;
    }
}

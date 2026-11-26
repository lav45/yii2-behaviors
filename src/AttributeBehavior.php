<?php declare(strict_types=1);

namespace lav45\behaviors;

use lav45\behaviors\contracts\AttributeInterface;
use yii\base\Behavior;

/**
 * Class AttributeBehavior
 * @package lav45\behaviors
 */
abstract class AttributeBehavior extends Behavior implements AttributeInterface
{
    /**
     * @var array<string, mixed> flip target attributes
     */
    protected array $attributes = [];

    public function hasAttribute(string $name): bool
    {
        return \array_key_exists($name, $this->attributes);
    }

    /**
     * @inheritdoc
     */
    public function canGetProperty($name, $checkVars = true): bool
    {
        return $this->hasAttribute($name) || parent::canGetProperty($name, $checkVars);
    }

    /**
     * @inheritdoc
     */
    public function canSetProperty($name, $checkVars = true): bool
    {
        return $this->hasAttribute($name) || parent::canSetProperty($name, $checkVars);
    }

    /**
     * @inheritdoc
     */
    public function __get($name): mixed
    {
        return $this->hasAttribute($name) ? $this->getAttribute($name) : parent::__get($name);
    }

    /**
     * @inheritdoc
     */
    public function __set($name, $value): void
    {
        if ($this->hasAttribute($name)) {
            $this->setAttribute($name, $value);
        } else {
            parent::__set($name, $value);
        }
    }
}

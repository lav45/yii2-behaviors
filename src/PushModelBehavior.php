<?php declare(strict_types=1);

namespace lav45\behaviors;

use lav45\behaviors\traits\WatchAttributesTrait;
use yii\base\Behavior;
use yii\base\Event;
use yii\base\InvalidConfigException;
use yii\db\ActiveRecord;
use yii\db\AfterSaveEvent;
use yii\db\BaseActiveRecord;

/**
 * Class PushModelBehavior
 * @package lav45\behaviors
 * @property BaseActiveRecord $owner
 */
class PushModelBehavior extends Behavior
{
    use WatchAttributesTrait;

    /**
     * Class namespace or custom function that will return the desired object
     * @var class-string|array{class?: class-string, __class?: class-string, ...}|\Closure
     */
    public string|array|\Closure $targetClass;
    /**
     * @var array<string, string|\Closure|(callable&array)|false|null> [
     *      ActiveRecord::EVENT_AFTER_INSERT => 'method_save',
     *      ActiveRecord::EVENT_AFTER_UPDATE => function($model) { },
     *      ActiveRecord::EVENT_AFTER_DELETE => [$this, 'triggerAfterDelete'],
     * ]
     */
    public array $events = [
        ActiveRecord::EVENT_AFTER_INSERT => 'insert',
        ActiveRecord::EVENT_AFTER_UPDATE => 'update',
        ActiveRecord::EVENT_AFTER_DELETE => 'delete',
    ];

    /**
     * @inheritdoc
     * @return array<string, string>
     */
    public function events(): array
    {
        $events = \array_filter($this->events);
        $names = \array_keys($events);
        return \array_fill_keys($names, 'runTrigger');
    }

    /**
     * @throws InvalidConfigException
     */
    public function runTrigger(Event $event): void
    {
        if ($event instanceof AfterSaveEvent) {
            $attributes = $this->getChangedAttributes($event->changedAttributes);
        } else {
            $attributes = $this->attributes;
        }
        if ($attributes) {
            /** @var object $model */
            $model = \Yii::createObject($this->targetClass);
            $this->updateModel($model, $attributes);
            /** @var string|\Closure|(callable&array) $trigger */
            $trigger = $this->events[$event->name];
            $this->trigger($model, $trigger);
        }
    }

    /**
     * @param string|\Closure|(callable&array) $triggerFunc
     */
    private function trigger(object $model, string|array|\Closure $triggerFunc): void
    {
        if (\is_string($triggerFunc)) {
            $model->{$triggerFunc}();
        } else {
            $triggerFunc($model);
        }
    }
}

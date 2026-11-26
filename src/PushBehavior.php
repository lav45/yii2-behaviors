<?php declare(strict_types=1);

namespace lav45\behaviors;

use lav45\behaviors\traits\WatchAttributesTrait;
use yii\base\Behavior;
use yii\base\Event;
use yii\base\InvalidConfigException;
use yii\base\ModelEvent;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ActiveRecordInterface;
use yii\db\AfterSaveEvent;
use yii\db\BaseActiveRecord;

/**
 * Class PushBehavior
 *
 * ================ Example usage ================
 * public function behaviors()
 * {
 *      return [
 *          [
 *              'class' => PushBehavior::class,
 *              'relation' => 'apiUser',
 *              'updateRelation' => function (ActiveRecord $model) {
 *                  $model->save();
 *              },
 *              'deleteRelation' => false,
 *              'createRelation' => false,
 *              'enable' => function (\yii\base\Event $event) {
 *                  return true;
 *              },
 *              'attributes' => [
 *                  // Observe the change in the `status` attribute
 *                  // Writes the "value" in field `status` the relation model
 *                  'status',
 *
 *                  // Observe the change in the `status` attribute
 *                  // Writes the "value" in field `statusName` the relation model
 *                  'status' => 'statusName',
 *
 *                  // or
 *                  'status' => [  // Watch for changed attribute `status`
 *                      'field' => 'statusName', // and set this value in to the relation attribute `statusName`
 *                      'value' => 'status_name', // then get value from the attribute `status_name`
 *                  ],
 *
 *                  // Observe the change in the `status` attribute
 *                  [
 *                      'watch' => 'status', // if changed attribute `status`
 *                      // 'watch' => ['status', 'username'], // Watch for changes in a few fields
 *
 *                      'field' => 'statusName', // and set value in this relation attribute `statusName`
 *                      'value' => 'array.key', // then get value from the $this->array['key']
 *                      // 'value' => ['array', 'key'],
 *                      // 'value' => function($owner) {
 *                      //     return $owner->array['key'];
 *                      // },
 *                  ],
 *              ]
 *          ]
 *      ];
 * }
 *
 * @package lav45\behaviors
 * @property BaseActiveRecord $owner
 */
class PushBehavior extends Behavior
{
    use WatchAttributesTrait;

    /**
     * @var bool|\Closure|(callable&array)|callable-string
     * Can be passed to \Closure for enable or disable Behavior
     * function (\yii\base\Event $event) {
     *      return true;
     * }
     */
    public bool|\Closure|array|string $enable = true;
    /**
     * @var string target relation name
     */
    public string $relation;
    /**
     * @var bool|\Closure|(callable&array)|callable-string whether to create related models
     * Can be passed to \Closure, then the user can instantiate the associated model
     * function (ActiveRecord $model) {
     *     $model->save();
     * }
     */
    public bool|\Closure|array|string $updateRelation = true;
    /**
     * @var bool|null update relation models after insert owner model
     * default value [[createRelation]] !== false
     */
    public bool|null $updateRelationAfterInsert = null;
    /**
     * @var bool|\Closure|(callable&array)|callable-string whether to delete related models
     * Can be passed to \Closure then the user will be able to decide how to unlink the link to the linked model
     * function (ActiveRecord $model) {
     *      // performed necessary actions related model
     *      $model->delete();
     * }
     */
    public bool|\Closure|array|string $deleteRelation = true;
    /**
     * @var bool|\Closure|(callable&array)|callable-string whether to create related models
     * Can be passed to \Closure, then the user can instantiate the associated model
     * function () {
     *      return new Group(); // ActiveRecord extension
     * }
     */
    public bool|\Closure|array|string $createRelation = true;

    /**
     * @inheritdoc
     * @return array<string, string>
     */
    public function events(): array
    {
        $events = [];

        if ($this->updateRelationAfterInsert === null) {
            $this->updateRelationAfterInsert = false !== $this->createRelation;
        }

        if (false !== $this->createRelation || true === $this->updateRelationAfterInsert) {
            $events[BaseActiveRecord::EVENT_AFTER_INSERT] = 'afterInsert';
        }
        if (false !== $this->updateRelation) {
            $events[BaseActiveRecord::EVENT_AFTER_UPDATE] = 'afterUpdate';
        }
        if (false !== $this->deleteRelation) {
            $events[BaseActiveRecord::EVENT_BEFORE_DELETE] = 'beforeDelete';
        }

        return $events;
    }

    /**
     * Insert related model
     */
    final public function afterInsert(AfterSaveEvent $event): void
    {
        if (false === $this->updateRelationAfterInsert || $this->isEnable($event) === false) {
            return;
        }

        foreach ($this->getRelationIterator() as $model) {
            if (null === $model) {
                if (false === $this->createRelation) {
                    continue;
                }
                if (true === $this->createRelation) {
                    $model = $this->createRelationModel();
                } else {
                    $model = ($this->createRelation)();
                }
                if ($model instanceof ActiveRecordInterface === false) {
                    throw new InvalidConfigException('createRelation must return an instance of ' . ActiveRecordInterface::class);
                }
            }
            $this->updateModel($model, $this->attributes);
            if ($model->getIsNewRecord()) {
                $this->owner->link($this->relation, $model);
            } else {
                $model->save(false);
            }
        }
    }

    /**
     * Update fields in related model
     */
    final public function afterUpdate(AfterSaveEvent $event): void
    {
        if ($this->isEnable($event) === false) {
            return;
        }

        if ($changedAttributes = $this->getChangedAttributes($event->changedAttributes)) {
            foreach ($this->getRelationIterator(true) as $model) {
                $this->updateModel($model, $changedAttributes);
                if (true === $this->updateRelation) {
                    $model->save(false);
                } elseif (false !== $this->updateRelation) {
                    ($this->updateRelation)($model);
                }
            }
        }
    }

    /**
     * @throws \Exception
     * @throws \Throwable
     */
    final public function beforeDelete(ModelEvent $event): void
    {
        if ($this->isEnable($event) === false) {
            return;
        }

        foreach ($this->getRelationIterator(true) as $model) {
            if (true === $this->deleteRelation) {
                $model->delete();
            } elseif (false !== $this->deleteRelation) {
                ($this->deleteRelation)($model);
            }
        }
    }

    protected function createRelationModel(): ActiveRecordInterface
    {
        /** @var ActiveQuery<ActiveRecord> $relation */
        $relation = $this->owner->getRelation($this->relation);
        $class = $relation->modelClass;
        /** @var ActiveRecordInterface */
        return new $class();
    }

    /**
     * @return ($skipEmpty is true ? \Generator<int, ActiveRecordInterface> : \Generator<int, ActiveRecordInterface|null>)
     * @throws InvalidConfigException
     */
    private function getRelationIterator(bool $skipEmpty = false): \Generator
    {
        /** @var ActiveQuery<ActiveRecord>|null $relation */
        $relation = $this->owner->getRelation($this->relation);

        if ($relation === null) {
            throw new InvalidConfigException("Relation '{$this->relation}' not found.");
        }

        if (true === $relation->multiple) {
            /** @var ActiveRecordInterface $item */
            foreach ($relation->each() as $item) {
                yield $item;
            }
        } else {
            /** @var ActiveRecordInterface|null $item */
            $item = $relation->one();
            if (true === $skipEmpty) {
                if ($item) {
                    yield $item;
                }
            } else {
                yield $item;
            }
        }
    }

    protected function isEnable(Event $event): bool
    {
        if (\is_bool($this->enable)) {
            return $this->enable;
        }
        return (bool)($this->enable)($event);
    }
}

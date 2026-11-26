<?php declare(strict_types=1);

namespace lav45\behaviors\tests\units;

use lav45\behaviors\PushModelBehavior;
use lav45\behaviors\tests\models\PushModel;
use lav45\behaviors\tests\models\TargetARModel;
use lav45\behaviors\tests\models\TargetModel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use yii\db\ActiveRecord;

class PushModelBehaviorTest extends TestCase
{
    /**
     * @throws \yii\db\Exception
     */
    protected function tearDown(): void
    {
        TargetModel::$lastAction = [];
        TargetModel::$lastAttributes = [];

        \Yii::$app->getDb()->createCommand()
            ->truncateTable(PushModel::tableName())
            ->execute();
    }

    /**
     * @param \Closure|(callable&array)|null $targetInsert
     * @param \Closure|(callable&array)|null $targetUpdate
     * @param \Closure|(callable&array)|null $triggerBeforeDelete
     * @param \Closure|(callable&array)|null $triggerAfterDelete
     * @throws \Throwable
     * @throws \yii\db\StaleObjectException
     */
    #[DataProvider('getCRUDModelDataProvider')]
    public function testCRUDModel(
        \Closure|array|null $targetInsert,
        \Closure|array|null $targetUpdate,
        \Closure|array|null $triggerBeforeDelete,
        \Closure|array|null $triggerAfterDelete,
    ): void {
        // Create
        $model = new PushModel();
        /** @var PushModelBehavior $behavior */
        $behavior = $model->attachBehavior('push', [
            'class' => PushModelBehavior::class,
            'targetClass' => TargetModel::class,
            'events' => [
                ActiveRecord::EVENT_AFTER_INSERT => $targetInsert ?? 'insert',
                ActiveRecord::EVENT_AFTER_UPDATE => $targetUpdate ?? 'update',
                ActiveRecord::EVENT_BEFORE_DELETE => $triggerBeforeDelete ?? 'beforeDelete',
                ActiveRecord::EVENT_AFTER_DELETE => $triggerAfterDelete ?? 'afterDelete',
            ],
            'attributes' => [
                'id' => ['watch' => true],
                'username' => 'login',
            ],
        ]);

        $model->username = 'test';
        $model->save();

        $expected = [
            'id' => $model->id,
            'login' => $model->username,
        ];

        $this->assertEquals($expected, TargetModel::$lastAttributes);
        $this->assertEquals(TargetModel::ACTION_AFTER_INSERT, \array_pop(TargetModel::$lastAction));

        // Update
        $model->username = 'test 2';
        $model->save();

        $expected = [
            'id' => $model->id,
            'login' => $model->username,
        ];

        $this->assertEquals($expected, TargetModel::$lastAttributes);
        $this->assertEquals(TargetModel::ACTION_AFTER_UPDATE, \array_pop(TargetModel::$lastAction));

        // Update without change
        $model->save();

        $expected = [
            'id' => $model->id,
            'login' => null,
        ];

        $this->assertEquals($expected, TargetModel::$lastAttributes);
        $this->assertEquals(TargetModel::ACTION_AFTER_UPDATE, \array_pop(TargetModel::$lastAction));

        // Update without trigger update method from TargetModel
        TargetModel::$lastAction = [];
        TargetModel::$lastAttributes = [];

        $behavior->setAttributes(['id', 'username' => 'login']);

        $model->save();

        $this->assertEquals([], TargetModel::$lastAttributes);
        $this->assertEquals([], TargetModel::$lastAction);

        $behavior->setAttributes([
            'id' => ['watch' => true],
            'username' => 'login',
        ]);

        // Delete
        $model->delete();

        $expected = [
            'id' => $model->id,
            'login' => $model->username,
        ];

        $this->assertEquals($expected, TargetModel::$lastAttributes);
        $this->assertEquals(TargetModel::ACTION_AFTER_DELETE, \array_pop(TargetModel::$lastAction));
        $this->assertEquals(TargetModel::ACTION_BEFORE_DELETE, \array_pop(TargetModel::$lastAction));
    }

    /**
     * @return array<string, list<\Closure|(callable&array)|null>>
     */
    public static function getCRUDModelDataProvider(): array
    {
        return [
            'default triggers' => [
                null, null, null, null,
            ],
            'closure triggers' => [
                function (TargetModel $model) {
                    $model->insert();
                },
                function (TargetModel $model) {
                    $model->update();
                },
                function (TargetModel $model) {
                    $model->beforeDelete();
                },
                function (TargetModel $model) {
                    $model->afterDelete();
                },
            ],
            'array triggers' => [
                [self::class, 'targetInsert'],
                [self::class, 'targetUpdate'],
                [self::class, 'triggerBeforeDelete'],
                [self::class, 'triggerAfterDelete'],
            ],
        ];
    }

    public static function targetInsert(TargetModel $model): void
    {
        $model->insert();
    }

    public static function targetUpdate(TargetModel $model): void
    {
        $model->update();
    }

    public static function triggerBeforeDelete(TargetModel $model): void
    {
        $model->beforeDelete();
    }

    public static function triggerAfterDelete(TargetModel $model): void
    {
        $model->afterDelete();
    }

    public function testCustomTargetClass(): void
    {
        $model = new PushModel();
        $model->username = 'test';

        $model->attachBehavior('push', [
            'class' => PushModelBehavior::class,
            'targetClass' => function () use (&$flag) {
                $flag = true;
                return new TargetModel();
            },
            'events' => [
                ActiveRecord::EVENT_AFTER_INSERT => 'insert',
                ActiveRecord::EVENT_AFTER_UPDATE => 'update',
                ActiveRecord::EVENT_BEFORE_DELETE => 'beforeDelete',
                ActiveRecord::EVENT_AFTER_DELETE => 'afterDelete',
            ],
            'attributes' => [
                'id' => ['watch' => true],
                'username' => 'login',
            ],
        ]);

        $model->save();

        $expected = [
            'id' => $model->id,
            'login' => $model->username,
        ];

        $this->assertTrue($flag);
        $this->assertEquals($expected, TargetModel::$lastAttributes);
        $this->assertEquals(TargetModel::ACTION_AFTER_INSERT, \array_pop(TargetModel::$lastAction));
    }

    /**
     * @throws \Throwable
     * @throws \yii\db\StaleObjectException
     */
    public function testDisabledTrigger(): void
    {
        // Create
        $model = new PushModel();
        $model->attachBehavior('push', [
            'class' => PushModelBehavior::class,
            'events' => [
                ActiveRecord::EVENT_AFTER_INSERT => null,
                ActiveRecord::EVENT_AFTER_UPDATE => null,
                ActiveRecord::EVENT_BEFORE_DELETE => null,
                ActiveRecord::EVENT_AFTER_DELETE => null,
            ],
        ]);

        $model->username = 'test';
        $model->save();

        $this->assertEquals([], TargetModel::$lastAttributes);
        $this->assertEquals([], TargetModel::$lastAction);

        // Update
        $model->username = 'test 2';
        $model->save();

        $this->assertEquals([], TargetModel::$lastAttributes);
        $this->assertEquals([], TargetModel::$lastAction);

        // Delete
        $model->delete();

        $this->assertEquals([], TargetModel::$lastAttributes);
        $this->assertEquals([], TargetModel::$lastAction);
    }

    public function testTargetARModel(): void
    {
        // Create
        $model = new PushModel();
        $model->attachBehavior('push', [
            'class' => PushModelBehavior::class,
            'targetClass' => function () use ($model) {
                return TargetARModel::findOne($model->id) ?: new TargetARModel();
            },
            'attributes' => [
                'id' => ['watch' => true],
                'username',
            ],
        ]);

        $username = 'test';
        $model->username = $username;
        $model->save();

        $target_model = TargetARModel::findOne($model->id);
        $this->assertNotNull($target_model);
        $this->assertEquals($username, $target_model->username);

        // Update
        $username = 'test 2';
        $model->username = $username;
        $model->save();

        $target_model->refresh();
        $this->assertEquals($username, $target_model->username);

        // Delete
        $model->delete();
        $this->assertFalse($target_model->refresh());
    }
}

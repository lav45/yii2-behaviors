<?php declare(strict_types=1);

namespace lav45\behaviors\tests\units;

use lav45\behaviors\tests\models\Company;
use lav45\behaviors\tests\models\News;
use PHPUnit\Framework\TestCase;
use yii\db\AfterSaveEvent;

class SerializeBehaviorTest extends TestCase
{
    /**
     * @return array{description: string, meta: array{description: string, keywords: string}, is_active: bool, defaultFunc: int}
     */
    protected function getDefaultData(): array
    {
        return [
            'description' => 'description',
            'meta' => [
                'description' => 'meta-description',
                'keywords' => 'meta key words',
            ],
            'is_active' => true,
            'defaultFunc' => 3,
        ];
    }

    public function testCreate(): void
    {
        $data = $this->getDefaultData();
        $model = new News($data);

        $this->assertTrue($model->insert(false));
        $this->assertEquals($model->update(false), 0);

        $model->is_active = 1;
        $this->assertTrue($model->isAttributeChanged('is_active'));

        /** @var News $model */
        $model = News::findOne($model->id);

        $this->assertEquals($model->description, $data['description']);
        $this->assertEquals($model->meta, $data['meta']);
        $this->assertEquals($model->is_active, $data['is_active']);

        $_data = $data;
        $_data['meta_keywords'] = $data['meta']['keywords'];
        $_data = \json_encode($_data, 320);

        $this->assertEquals($model->_data, $_data);
    }

    public function testUpdate(): void
    {
        $data = $this->getDefaultData();
        $model = new News($data);

        $new_title = 'set title';
        $model->title = $new_title;
        $this->assertTrue($model->isAttributeChanged('title'));

        $this->assertEquals($model->getOldAttribute('title'), null);
        $this->assertTrue($model->save(false));
        $this->assertEquals($model->getOldAttribute('title'), $new_title);

        $model->description = 'new description';
        $model->is_active = 1;

        $data = $this->getDefaultData();

        $this->assertTrue($model->isAttributeChanged('description'));
        $this->assertEquals($model->getOldAttribute('description'), $data['description']);

        $this->assertFalse($model->isAttributeChanged('is_active', false));
        $this->assertTrue($model->isAttributeChanged('is_active', true));

        $this->assertEquals($model->getAttribute('not_fount_attribute'), null);
        $this->assertEquals($model->getOldAttribute('not_fount_attribute'), null);
        $this->assertFalse($model->isAttributeChanged('not_fount_attribute'));
    }

    public function testUpdateChangedAttributes(): void
    {
        $data = $this->getDefaultData();
        $model = new News($data);
        $model->title = 'set title';

        $model->on(News::EVENT_AFTER_INSERT, function (AfterSaveEvent $event) {
            $this->assertArrayHasKey('title', $event->changedAttributes);
            $this->assertNull($event->changedAttributes['title']);

            $this->assertArrayHasKey('_data', $event->changedAttributes);
            $this->assertNull($event->changedAttributes['_data']);

            $this->assertArrayHasKey('id', $event->changedAttributes);
            $this->assertNull($event->changedAttributes['id']);

            $this->assertArrayHasKey('description', $event->changedAttributes);
            $this->assertNull($event->changedAttributes['description']);

            $this->assertArrayHasKey('meta', $event->changedAttributes);
            $this->assertEquals(['keywords' => null, 'description' => null], $event->changedAttributes['meta']);

            $this->assertArrayHasKey('meta_keywords', $event->changedAttributes);
            $this->assertNull($event->changedAttributes['meta_keywords']);

            $this->assertArrayNotHasKey('is_active', $event->changedAttributes);

            $this->assertArrayNotHasKey('defaultFunc', $event->changedAttributes);
        });

        $model->save(false);
    }

    public function testGetDefaultValue(): void
    {
        $model = new News();

        $this->assertEquals($model->is_active, true);
        $this->assertEquals($model->getAttribute('is_active'), true);

        $this->assertEquals($model->description, null);
        $this->assertEquals($model->defaultValue, 1);
        $this->assertEquals($model->meta['keywords'], null);

        $this->assertEquals($model->defaultFunc, null);
        $this->assertTrue($model->save(false));
        $this->assertEquals($model->defaultFunc, $model->id);

        $this->assertEquals($model->_data, null);
        $this->assertEquals($model->getAttribute('id'), $model->id);

        $model->is_active = null;
        $model->save(false);

        $this->assertEquals($model->is_active, null);
        $this->assertEquals($model->_data, '{"meta_keywords":null,"is_active":null}');
    }

    public function testOldAttributeStaysNullWhenSavedAsNull(): void
    {
        $model = new News();
        $model->is_active = null;
        $this->assertTrue($model->save(false));

        $this->assertNull($model->getOldAttribute('is_active'));

        $model->is_active = true;
        $this->assertTrue($model->isAttributeChanged('is_active'));
        $this->assertNull($model->getOldAttribute('is_active'));

        $model = News::findOne($model->id);
        $this->assertNotNull($model);
        $this->assertNull($model->is_active);
        $this->assertNull($model->getOldAttribute('is_active'));
    }

    public function testEagerLoadedRelationUsesSerializedForeignKey(): void
    {
        $company = new Company();
        $company->name = 'Serialized';
        $this->assertTrue($company->save(false));

        $model = new News();
        $model->company_id = $company->id;
        $this->assertTrue($model->save(false));

        $model = News::find()
            ->where(['id' => $model->id])
            ->with('company')
            ->one();

        $this->assertNotNull($model);
        $this->assertSame($company->id, $model->company_id);
        $this->assertNotNull($model->company);
        $this->assertSame($company->id, $model->company->id);

        $company->delete();
    }

    public function testRefreshRereadsSerializedData(): void
    {
        $model = new News();
        $model->description = 'saved';
        $this->assertTrue($model->save(false));

        $other = News::findOne($model->id);
        $this->assertNotNull($other);
        $other->description = 'changed in database';
        $this->assertTrue($other->save(false));

        $model->description = 'not saved';
        $this->assertTrue($model->refresh());

        $this->assertSame('changed in database', $model->description);
        $this->assertSame('changed in database', $model->getOldAttribute('description'));
        $this->assertFalse($model->isAttributeChanged('description'));
    }

    public function testAfterFindOnNewModelReadsSerializedData(): void
    {
        $model = new News();
        $model->description = 'stored';
        $this->assertTrue($model->save(false));

        $copy = new News();
        $copy->setAttributes($model->getAttributes(), false);
        $copy->trigger(News::EVENT_AFTER_FIND);

        $this->assertSame('stored', $copy->description);
        $this->assertSame('stored', $copy->getOldAttribute('description'));
        $this->assertFalse($copy->isAttributeChanged('description'));
    }

    public function testIsset(): void
    {
        $model = new News();

        $this->assertTrue(isset($model->defaultValue));
        unset($model->defaultValue);
        $this->assertFalse(isset($model->defaultValue));
    }

    public function testDoableSetStorageAttribute(): void
    {
        $data = $this->getDefaultData();
        $model = new News($data);

        $model->save(false);

        $this->assertEquals($model->meta_keywords, $data['meta']['keywords']);
    }
}

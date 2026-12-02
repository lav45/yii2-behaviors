<?php declare(strict_types=1);

namespace lav45\behaviors\tests\units;

use lav45\behaviors\tests\models\Company;
use lav45\behaviors\tests\models\News;
use PHPUnit\Framework\TestCase;

class SerializeProxyBehaviorTest extends TestCase
{
    /**
     * @return array{tags: list<string>, options: array<string, string>}
     */
    protected function getDefaultData(): array
    {
        return [
            'tags' => ['tag1', 'tag2', 'tag3', 'tag4'],
            'options' => [
                'key1' => 'value1',
                'key2' => 'value2',
                'key3' => 'value3',
            ],
        ];
    }

    public function testCreate(): void
    {
        $data = $this->getDefaultData();
        $tags = $data['tags'];
        $options = $data['options'];

        $model = new News();

        $this->assertEquals($model->tags, null);
        $this->assertEquals($model->options, null);

        $this->assertTrue($model->insert(false));
        $this->assertEquals($model->update(false), 0);

        $this->assertEquals($model->_tags, null);
        $this->assertEquals($model->_options, null);

        $model->tags = $tags;
        $model->options = $options;
        $this->assertTrue($model->save(false));

        $this->assertEquals($model->_tags, \json_encode($tags, 320));
        $this->assertEquals($model->_options, \json_encode($options, 320));

        $model = News::findOne($model->id);
        $this->assertNotNull($model);
        $this->assertEquals($model->tags, $tags);
        $this->assertEquals($model->options, $options);
    }

    public function testUpdate(): void
    {
        $data = $this->getDefaultData();
        $model = new News($data);

        $this->assertTrue($model->save(false));

        $model->tags = ['new tag'];
        $model->options = null;

        $this->assertTrue($model->isAttributeChanged('tags'));
        $this->assertEquals($model->getOldAttribute('tags'), $data['tags']);
        $this->assertTrue($model->isAttributeChanged('options'));
        $this->assertEquals($model->getOldAttribute('options'), $data['options']);

        $this->assertEquals($model->update(false), 1);

        /** @var News $model */
        $model = News::findOne($model->id);

        $this->assertFalse($model->isAttributeChanged('tags'));
        $this->assertFalse($model->isAttributeChanged('options'));

        $this->assertEquals($model->tags, ['new tag']);
        $this->assertEquals($model->options, null);
    }

    public function testAfterFindOnNewModelReadsProxyData(): void
    {
        $model = new News();
        $model->tags = ['stored'];
        $this->assertTrue($model->save(false));

        $copy = new News();
        $copy->setAttributes($model->getAttributes(), false);
        $copy->trigger(News::EVENT_AFTER_FIND);

        $this->assertSame(['stored'], $copy->tags);
        $this->assertSame(['stored'], $copy->getOldAttribute('tags'));
        $this->assertFalse($copy->isAttributeChanged('tags'));
    }

    public function testEagerLoadedRelationUsesProxyForeignKey(): void
    {
        $company = new Company();
        $company->name = 'Proxy';
        $this->assertTrue($company->save(false));

        $model = new News();
        $model->parent_company_id = $company->id;
        $this->assertTrue($model->save(false));

        $model = News::find()
            ->where(['id' => $model->id])
            ->with('parentCompany')
            ->one();

        $this->assertNotNull($model);
        $this->assertSame($company->id, $model->parent_company_id);
        $this->assertNotNull($model->parentCompany);
        $this->assertSame($company->id, $model->parentCompany->id);

        $company->delete();
    }

    public function testRefreshRereadsProxyData(): void
    {
        $model = new News();
        $model->tags = ['saved'];
        $this->assertTrue($model->save(false));

        $other = News::findOne($model->id);
        $this->assertNotNull($other);
        $other->tags = ['changed in database'];
        $this->assertTrue($other->save(false));

        $model->tags = ['not saved'];
        $this->assertTrue($model->refresh());

        $this->assertSame(['changed in database'], $model->tags);
        $this->assertSame(['changed in database'], $model->getOldAttribute('tags'));
        $this->assertFalse($model->isAttributeChanged('tags'));
    }
}

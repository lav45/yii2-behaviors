<?php declare(strict_types=1);

namespace lav45\behaviors\tests\models;

use lav45\behaviors\SerializeBehavior;
use lav45\behaviors\SerializeProxyBehavior;
use lav45\behaviors\VirtualAttributesTrait;
use yii\behaviors\AttributeBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Class News
 * @package lav45\behaviors\tests\models
 *
 * @property integer $id
 * @property string $title
 * @property string $_data
 * @property string $_tags
 * @property string $_options
 * @property string $_parent_company_id
 *
 * Virtual attributes
 * ---------------------------
 * @property string $description
 * @property array<string, mixed> $meta
 * @property string $meta_keywords
 * @property bool|int|null $is_active
 * @property int $defaultValue
 * @property int $defaultFunc
 * @property int|null $company_id
 *
 * @property list<string>|null $tags
 * @property array<string, string>|null $options
 * @property int|null $parent_company_id
 *
 * @property Company|null $company
 * @property Company|null $parentCompany
 */
class News extends ActiveRecord
{
    use VirtualAttributesTrait;

    public function behaviors()
    {
        return [
            'serialize' => [
                'class' => SerializeBehavior::class,
                'storageAttribute' => '_data',
                'attributes' => [
                    'description',
                    'meta' => [
                        'keywords' => null,
                        'description' => null,
                    ],
                    'meta_keywords',
                    'company_id',
                    'is_active' => true,
                    'defaultValue' => 1,
                    'defaultFunc' => function () {
                        return $this->id;
                    },
                ],
            ],
            'serializeProxy' => [
                'class' => SerializeProxyBehavior::class,
                'attributes' => [
                    'tags' => '_tags',
                    'options' => '_options',
                    'parent_company_id' => '_parent_company_id',
                ],
            ],
            [
                'class' => AttributeBehavior::class,
                'attributes' => [
                    ActiveRecord::EVENT_BEFORE_INSERT => 'meta_keywords',
                    ActiveRecord::EVENT_BEFORE_UPDATE => 'meta_keywords',
                ],
                'value' => function () {
                    return $this->meta['keywords'];
                },
            ],
        ];
    }

    public function getCompany(): ActiveQuery
    {
        return $this->hasOne(Company::class, ['id' => 'company_id']);
    }

    public function getParentCompany(): ActiveQuery
    {
        return $this->hasOne(Company::class, ['id' => 'parent_company_id']);
    }
}

<?php declare(strict_types=1);

namespace lav45\behaviors\tests\models;

use lav45\behaviors\PushBehavior;
use yii\db\ActiveRecord;
use yii\helpers\ArrayHelper;

/**
 * Class UserPhone
 * @package lav45\behaviors\tests\models
 *
 * @property int $id
 * @property int $user_id
 * @property string $type
 * @property string $phone
 *
 * @property ApiUser $apiUser
 * @property User $user
 */
class UserPhone extends ActiveRecord
{
    /**
     * @return array<string, int>
     */
    public function transactions(): array
    {
        return [
            self::SCENARIO_DEFAULT => self::OP_ALL,
        ];
    }

    /**
     * @return array<int|string, array<string, mixed>>
     */
    public function behaviors(): array
    {
        return [
            [
                'class' => PushBehavior::class,
                'relation' => 'apiUser',
                'deleteRelation' => [$this, 'deleteRelation'],
                'createRelation' => false,
                'updateRelationAfterInsert' => true,
                'attributes' => [
                    'type' => [
                        'field' => 'phones',
                        'value' => 'apiPhones',
                    ],
                ],
            ],
        ];
    }

    public function deleteRelation(ApiUser $model): void
    {
        $model->phones = $this->getApiPhones(true);
        $model->save(false);
    }

    public function getApiPhones(bool $excludingSelf = false): string
    {
        $query = self::find()
            ->select(['id', 'phone', 'type'])
            ->where(['user_id' => $this->user_id])
            ->asArray();

        if ($excludingSelf) {
            $query->andWhere(['not', ['id' => $this->id]]);
        }

        $phones = $query->all();

        if ($phones) {
            $phones = ArrayHelper::map($phones, 'id', 'phone', 'type');
        }

        return \json_encode($phones, \JSON_THROW_ON_ERROR);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getApiUser()
    {
        return $this->hasOne(ApiUser::class, ['id' => 'user_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function User()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }
}

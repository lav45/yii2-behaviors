<?php declare(strict_types=1);

namespace lav45\behaviors\tests\models;

use lav45\behaviors\PushBehavior;
use yii\db\ActiveRecord;

/**
 * Class UserProfile
 * @package lav45\behaviors\tests\models
 *
 * @property int $user_id
 * @property int $birthday
 *
 * @property User $user
 */
class UserProfile extends ActiveRecord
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
            'push' => [
                'class' => PushBehavior::class,
                'relation' => 'apiUser',
                'deleteRelation' => [$this, 'deleteRelation'],
                'createRelation' => false,
                'updateRelationAfterInsert' => true,
                'attributes' => [
                    'birthday' => 'birthday',
                ],
            ],
        ];
    }

    public function deleteRelation(ApiUser $model): void
    {
        $model->birthday = null;
        $model->save(false);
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

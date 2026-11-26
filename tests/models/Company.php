<?php declare(strict_types=1);

namespace lav45\behaviors\tests\models;

use lav45\behaviors\PushBehavior;
use yii\db\ActiveRecord;

/**
 * Class Company
 * @package lav45\behaviors\tests\models
 *
 * @property int $id
 * @property string $name
 *
 * @property ApiUser[] $apiUsers
 * @property User[] $users
 */
class Company extends ActiveRecord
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
                'relation' => 'apiUsers',
                'deleteRelation' => [$this, 'deleteRelation'],
                'createRelation' => false,
                'attributes' => [
                    'name' => 'company_name',
                ],
            ],
        ];
    }

    public function deleteRelation(ApiUser $model): void
    {
        $model->company_id = null;
        $model->company_name = null;
        $model->save(false);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getApiUsers()
    {
        return $this->hasMany(ApiUser::class, ['id' => 'id'])
            ->via('users');
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getUsers()
    {
        return $this->hasMany(User::class, ['company_id' => 'id']);
    }
}

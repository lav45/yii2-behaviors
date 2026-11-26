<?php declare(strict_types=1);

namespace lav45\behaviors\tests\models;

use lav45\behaviors\PushBehavior;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * Class User
 * @package lav45\behaviors\tests\models
 *
 * @property int $id
 * @property string $login
 * @property string $first_name
 * @property string $last_name
 * @property int $created_at
 * @property int $updated_at
 * @property int $last_login
 * @property int $company_id
 *
 * @property ApiUser $apiUser
 * @property Company $company
 * @property UserProfile $profile
 * @property UserEmail $email
 * @property UserPhone[] $phones
 */
class User extends ActiveRecord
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
                'class' => TimestampBehavior::class,
            ],
            [
                'class' => PushBehavior::class,
                'relation' => 'apiUser',
                'attributes' => [
                    'id',

                    'login' => 'user_login',

                    'updated_at' => [
                        'field' => 'updatedAt',
                        'value' => 'data.updated',
                    ],

                    'created_at' => [
                        'field' => 'createdAt',
                        'value' => ['data', 'created'],
                    ],

                    'last_login' => [
                        'field' => 'lastLogin',
                        'value' => function (self $owner) {
                            return $owner->last_login;
                        },
                    ],

                    'fio' => [
                        'watch' => ['first_name', 'last_name'],
                    ],

                    'company_id' => 'company_id',

                    [
                        'watch' => 'company_id', // if changed attribute `company_id`
                        'value' => 'company.name', // then get value from the $this->company->name
                        'field' => 'company_name', // and set this value in to the relation attribute `company_name`
                    ],
                ],
            ],
        ];
    }

    /**
     * @return string
     */
    public function getFio()
    {
        if (empty($this->last_name)) {
            return $this->first_name;
        }
        return $this->first_name . ' ' . $this->last_name;
    }

    /**
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        return [
            'login' => $this->login,
            'updated' => $this->updated_at,
            'created' => $this->created_at,
            'last_login' => $this->last_login,
        ];
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getApiUser()
    {
        return $this->hasOne(ApiUser::class, ['id' => 'id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getCompany()
    {
        return $this->hasOne(Company::class, ['id' => 'company_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getProfile()
    {
        return $this->hasOne(UserProfile::class, ['user_id' => 'id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getEmail()
    {
        return $this->hasOne(UserEmail::class, ['user_id' => 'id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getPhones()
    {
        return $this->hasMany(UserPhone::class, ['user_id' => 'id']);
    }
}

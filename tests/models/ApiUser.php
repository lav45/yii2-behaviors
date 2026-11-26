<?php declare(strict_types=1);

namespace lav45\behaviors\tests\models;

use yii\db\ActiveRecord;

/**
 * Class ApiUser
 * @package lav45\behaviors\tests\models
 *
 * @property int $id
 * @property string $user_login
 * @property string $fio
 * @property int $createdAt
 * @property int $updatedAt
 * @property int $lastLogin
 * @property int|null $birthday
 * @property string $phones
 * @property string $email
 * @property int|null $company_id
 * @property string|null $company_name
 */
class ApiUser extends ActiveRecord {}

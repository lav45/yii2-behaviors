<?php declare(strict_types=1);

namespace lav45\behaviors\tests\models;

use yii\base\Model;

class TargetModel extends Model
{
    public const ACTION_AFTER_INSERT = 'insert';
    public const ACTION_AFTER_UPDATE = 'update';
    public const ACTION_BEFORE_DELETE = 'beforeDelete';
    public const ACTION_AFTER_DELETE = 'afterDelete';

    /** @var list<string> */
    public static array $lastAction = [];
    /** @var array<string, mixed> */
    public static array $lastAttributes = [];
    /** @var int */
    public $id;
    /** @var string */
    public $login;

    public function insert(): void
    {
        static::$lastAction[] = self::ACTION_AFTER_INSERT;
        static::$lastAttributes = $this->attributes;
    }

    public function update(): void
    {
        static::$lastAction[] = self::ACTION_AFTER_UPDATE;
        static::$lastAttributes = $this->attributes;
    }

    public function beforeDelete(): void
    {
        static::$lastAction[] = self::ACTION_BEFORE_DELETE;
    }

    public function afterDelete(): void
    {
        static::$lastAction[] = self::ACTION_AFTER_DELETE;
        static::$lastAttributes = $this->attributes;
    }
}

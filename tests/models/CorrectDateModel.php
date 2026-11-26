<?php declare(strict_types=1);

namespace lav45\behaviors\tests\models;

use lav45\behaviors\CorrectDateBehavior;
use yii\base\Model;

/**
 * Class CorrectDateModel
 * @package lav45\behaviors\tests\models
 *
 * @property string|null $dateFrom
 * @property string|null $dateTo
 */
class CorrectDateModel extends Model
{
    /**
     * @var int|null
     */
    public $date_from;
    /**
     * @var int|null
     */
    public $date_to;

    public function behaviors()
    {
        return [
            'correctDate' => [
                'class' => CorrectDateBehavior::class,
                'attributes' => [
                    'dateFrom' => 'date_from',
                    'dateTo' => 'date_to',
                ],
            ],
        ];
    }
}

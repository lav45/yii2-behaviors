<?php declare(strict_types=1);

namespace lav45\behaviors;

use yii\base\InvalidArgumentException;
use yii\di\Instance;
use yii\i18n\Formatter;

/**
 * Class CorrectDateBehavior
 * @package lav45
 *
 *  public function behaviors()
 *  {
 *      return [
 *          [
 *              'class' => CorrectDateBehavior::class,
 *              'formatter' => [
 *                  'timeZone' => 'UTC',
 *                  'datetimeFormat' => 'dd.MM.yyyy HH:mm:ss',
 *              ],
 *              'format' => 'datetime',
 *              'attributes' => [
 *                  'dateFrom' => 'date_from',
 *                  'dateTo' => 'date_to',
 *              ]
 *          ]
 *      ];
 *  }
 */
class CorrectDateBehavior extends AttributeBehavior
{
    /** @var array<string, string> flip target attributes */
    public array $attributes = [];
    /** @var string|array<string, mixed>|Formatter */
    public string|array|Formatter $formatter = 'formatter';

    public string $format = 'datetime';

    public bool $throwException = false;
    /** @var \Closure|(callable&array)|callable-string|null */
    public \Closure|array|string|null $beforeSetAttribute = null;

    private function getFormatter(): Formatter
    {
        if ($this->formatter instanceof Formatter === false) {
            $this->formatter = Instance::ensure($this->formatter, Formatter::class);
        }
        return $this->formatter;
    }

    public function getAttribute(string $name): string|null
    {
        $value = $this->owner->{$this->attributes[$name]};
        if (\is_numeric($value)) {
            /** @var string $result */
            $result = $this->getFormatter()->format($value, $this->format);
            return $result;
        }
        return null;
    }

    public function setAttribute(string $name, mixed $value): void
    {
        $value = $this->beforeSetAttribute($name, $value);
        $this->owner->{$this->attributes[$name]} = $this->format($value);
    }

    protected function beforeSetAttribute(string $name, mixed $value): mixed
    {
        if ($this->beforeSetAttribute === null) {
            return $value;
        }
        return ($this->beforeSetAttribute)($name, $value);
    }

    /**
     * @throws \Exception
     */
    protected function format(mixed $value): int|null
    {
        if (empty($value)) {
            return null;
        }
        if (\is_scalar($value) === false) {
            if ($this->throwException) {
                throw new InvalidArgumentException('Value is not a valid date time value: scalar expected.');
            }
            return null;
        }
        try {
            $formatter = $this->getFormatter();
            return (int)$formatter->asTimestamp((string)$value . ' ' . $formatter->timeZone);
        } catch (\Exception $e) {
            if ($this->throwException) {
                throw $e;
            }
            return null;
        }
    }
}

<?php declare(strict_types=1);

namespace lav45\behaviors\traits;

use Closure;
use yii\helpers\ArrayHelper;

/**
 * Trait WatchAttributesTrait
 * @package lav45\behaviors\traits
 *
 * @phpstan-type WatchAttribute array{watch: string|list<string>|true, field: string, value: string|list<string>|Closure}
 */
trait WatchAttributesTrait
{
    /**
     * @var list<WatchAttribute>
     * [
     *     [
     *         - watch: string|array|true => watch for changes in a few fields,
     *         - field: string => set value in this relation attribute,
     *         - value: string|array|\Closure => get value from the attribute or path,
     *     ],
     * ]
     */
    private array $attributes = [];

    /**
     * The method converts the value of the attributes field to a common form
     * @param array<int|string, string|array{watch?: string|list<string>|true, field?: string, value?: string|list<string>|\Closure}> $attributes
     * Example: [
     *      'id',
     *      'login' => 'user_login',
     *      'login' => [
     *          'field' => 'user_login',
     *          // 'watch' => 'login',
     *          // 'value' => 'login',
     *      ],
     *      [
     *          'watch' => 'status',
     *          // 'watch' => true, // always send this data
     *          // 'watch' => ['status', 'username'],
     *
     *          'field' => 'statusName',
     *
     *          'value' => 'status',
     *          // 'value' => 'array.key',
     *          // 'value' => ['array', 'key'],
     *          // 'value' => function($owner) {
     *          //     return $owner->array['key'];
     *          // },
     *      ],
     * ]
     */
    public function setAttributes(array $attributes): void
    {
        $this->attributes = [];
        foreach ($attributes as $key => $val) {
            if (\is_string($val) && \is_int($key)) {
                $key = $val;
            }
            $key = (string)$key;
            if (\is_string($val)) {
                $watch = $key;
                $field = $val;
                $value = $key;
            } else {
                $watch = ($val['watch'] ?? null) ?: $key;
                $field = ($val['field'] ?? null) ?: $key;
                $value = ($val['value'] ?? null) ?: $key;
            }
            $this->attributes[] = [
                'watch' => $watch,
                'field' => $field,
                'value' => $value,
            ];
        }
    }

    /**
     * @param list<WatchAttribute> $attributes
     */
    private function updateModel(object $model, array $attributes): void
    {
        foreach ($attributes as $attribute) {
            $model->{$attribute['field']} = ArrayHelper::getValue($this->owner, $attribute['value']);
        }
    }

    /**
     * @param array<mixed> $changedAttributes
     * @return list<WatchAttribute>
     */
    private function getChangedAttributes(array $changedAttributes): array
    {
        $result = [];
        foreach ($this->attributes as $attribute) {
            $watch = $attribute['watch'];
            if (true === $watch) {
                $result[] = $attribute;
                continue;
            }
            if (\is_array($watch)) {
                foreach ($watch as $item) {
                    if (\array_key_exists($item, $changedAttributes)) {
                        $result[] = $attribute;
                        break;
                    }
                }
                continue;
            }
            if (\array_key_exists($watch, $changedAttributes)) {
                $result[] = $attribute;
            }
        }
        return $result;
    }
}

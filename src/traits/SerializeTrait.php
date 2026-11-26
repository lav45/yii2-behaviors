<?php declare(strict_types=1);

namespace lav45\behaviors\traits;

trait SerializeTrait
{
    /**
     * @var \Closure|(callable&array)|callable-string|false|null method that will be used to encode data
     * If you set the value to false, no action will be taken
     */
    public \Closure|array|string|false|null $encode = null;
    /**
     * @var \Closure|(callable&array)|callable-string|false|null method that will be used to decode data
     * If you set the value to false, no action will be taken
     */
    public \Closure|array|string|false|null $decode = null;

    protected function encodeData(mixed $value): mixed
    {
        if (false === $this->encode) {
            return $value;
        }
        if (null === $this->encode) {
            return \json_encode($value, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE);
        }
        return ($this->encode)($value);
    }

    protected function decodeData(mixed $value): mixed
    {
        if (false === $this->decode) {
            return $value;
        }
        if (null === $this->decode) {
            return \is_string($value) ? \json_decode($value, true, flags: \JSON_THROW_ON_ERROR) : $value;
        }
        return ($this->decode)($value);
    }
}

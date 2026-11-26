# yii2-behaviors

[![Latest Stable
Version](https://poser.pugx.org/lav45/yii2-behaviors/v/stable)](https://packagist.org/packages/lav45/yii2-behaviors)
[![License](https://poser.pugx.org/lav45/yii2-behaviors/license)](https://packagist.org/packages/lav45/yii2-behaviors)
[![Total
Downloads](https://poser.pugx.org/lav45/yii2-behaviors/downloads)](https://packagist.org/packages/lav45/yii2-behaviors)
[![Build
Status](https://github.com/lav45/yii2-behaviors/workflows/build/badge.svg)](https://github.com/lav45/yii2-behaviors/actions)

This is a set of small Yii2 behaviors extensions.

## Installation

The preferred way to install this extension through [composer](http://getcomposer.org/download/).

You can set the console

```
~$ composer require lav45/yii2-behaviors --prefer-dist
```

or add

```
"lav45/yii2-behaviors": "0.6.*"
```

in ```require``` section in `composer.json` file.


## Contents

- [SerializeBehavior](docs/SerializeBehavior.md)
- [SerializeProxyBehavior](docs/SerializeProxyBehavior.md)
- [PushBehavior](docs/PushBehavior.md)
- [PushModelBehavior](docs/PushModelBehavior.md)
- [CorrectDateBehavior](docs/CorrectDateBehavior.md)


## Development

### Build docker image

```shell
./build.sh             # with the docker cache
./build.sh --no-cache  # without the cache: after a failed build or to pick up fresh base image packages
```

### Install require dependency

```shell
./composer update --prefer-dist
```

## Tests

```shell
./composer phpunit
./composer coverage # Generate coverage report in ./coverage/
./composer phpstan
./composer cs:fix
```

## License

**yii2-behaviors** it is available under a BSD 3-Clause License. Detailed information can be found in the `LICENSE.md`.

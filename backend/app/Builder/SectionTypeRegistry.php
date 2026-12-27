<?php

declare(strict_types=1);

namespace App\Builder;

use App\Builder\SectionTypes\SectionType;
use InvalidArgumentException;

/**
 * 사용할 수 있는 섹션 타입(에셋) 목록을 들고 있는 클래스.
 * config/builder.php 의 section_types 에 적힌 클래스들을 key 기준으로 모아둬요.
 */
class SectionTypeRegistry
{
    /** @var array<string, SectionType> */
    private array $types = [];

    public function __construct(array $classNames)
    {
        foreach ($classNames as $className) {
            $type = new $className;
            $this->types[$type->key()] = $type;
        }
    }

    /** @return array<string, SectionType> */
    public function all(): array
    {
        return $this->types;
    }

    public function has(string $key): bool
    {
        return isset($this->types[$key]);
    }

    public function get(string $key): SectionType
    {
        if (! $this->has($key)) {
            throw new InvalidArgumentException("Unknown section type: {$key}");
        }

        return $this->types[$key];
    }

    public function keys(): array
    {
        return array_keys($this->types);
    }
}

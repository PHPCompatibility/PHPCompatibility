<?php

/* Errors expected: readonly properties with a default value. */

// PHP 8.2: all properties of a readonly class are readonly.
readonly class ReadonlyClassWithDefaults {
    public int $withDefault = 1;
    public ?string $nullDefault = null;
    public array|string $arrayDefault = [3, 4];
    public int $noDefault;
}

readonly class ReadonlyClassWithDefault {
    public int $withDefault = 2;
}

readonly class ReadonlyClassNoDefaults {
    public int $noDefault;
    public string $typedOnly;
}

class ReadonlyProperty {
    public readonly int $withDefault = 5;
    protected readonly string $protectedDefault = 'alpha';
    readonly int $noVisibilityDefault = 6;
    public readonly int $noDefault;
    public readonly int $multiFirst = 7, $multiSecond;
    public readonly int $multiOnlySecond, $multiSecondDefault = 8;
    public readonly ?array $arrayDefault = ['k1' => 11, 'k2' => 12];
}

class NonReadonlyProperties {
    public int $plain = 13;
    public ?string $plainNull = null;
    public static int $staticPlain = 14;
    public int $plainNoDefault;
    public int $plainA = 15, $plainB = 16;
}

class PromotedProperties {
    public function __construct(
        public readonly int $promotedDefault = 17,
        readonly ?string $promotedNullable = null,
        public int $promotedPlain = 18,
    ) {}
}

readonly class PromotedInReadonlyClass {
    public function __construct(
        public int $promoted = 19,
    ) {}
}

trait ReadonlyPropertyInTrait {
    public readonly int $traitDefault = 20;
}

$anon = new class {
    public readonly int $anonDefault = 21;
};

// Traits can declare readonly properties.
trait ReadonlyTraitWithDefaults {
    public readonly int $traitDefault = 22;
    public readonly int $traitNoDefault;
    public int $traitPlainDefault = 23;
}

trait ReadonlyTraitPromotion {
    public function __construct(public readonly int $traitPromoted = 24) {}
}

// Interfaces and enums cannot declare properties, so they must never be flagged.
interface InterfaceWithoutProperties {
    const CONSTANT = 25;
    public function method(): int;
}

enum EnumWithoutProperties: string {
    case Foo = 'enum_foo';
    const BAR = 'enum_bar';
    public function label(): string {
        return $this->value;
    }
}

// Property hooks (PHP 8.4).
class PropertyHooks {
    public int $hookedDefault = 26 {
        get => $this->hookedDefault * 27;
    }
    public int $hookedSetDefault = 28 {
        set { $this->hookedSetDefault = $value; }
    }
    public int $hookedNoDefault {
        get => 29;
        set { $this->hookedNoDefault = $value; }
    }
    public readonly int $hookedReadonlyDefault = 30 {
        get => 31;
    }
}

// Constructor property promotion, multi-line and in a readonly class.
class PromotedMultiline {
    public function __construct(
        private readonly int $promotedA = 32,
        protected readonly ?array $promotedB = null,
    ) {}
}

readonly class PromotedReadonlyClass {
    public function __construct(
        public int $promotedC = 33,
        public readonly int $promotedD = 34,
    ) {}
}

// Interfaces may declare hooked properties (PHP 8.4).
interface InterfaceWithHookedProperties {
    public int $hookedNoDefault { get; }
    public readonly int $hookedReadonlyDefault = 35 { get; }
}

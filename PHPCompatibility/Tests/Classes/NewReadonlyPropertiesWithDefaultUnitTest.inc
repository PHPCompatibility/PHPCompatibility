<?php

/* Errors expected: readonly properties with a default value. */

// PHP 8.2: all properties of a readonly class are readonly.
readonly class ReadonlyClassWithDefaults {
    public int $withDefault = 1; // ERROR
    public ?string $nullDefault = null; // ERROR
    public array|string $arrayDefault = [3, 4]; // ERROR
    public int $noDefault; // OK
}

class ReadonlyProperty {
    public readonly int $withDefault = 5; // ERROR
    protected readonly string $protectedDefault = 'alpha'; // ERROR
    readonly int $noVisibilityDefault = 6; // ERROR
    public readonly int $noDefault; // OK
    public readonly int $multiFirst = 7, $multiSecond; // ERROR
    public readonly int $multiOnlySecond, $multiSecondDefault = 8; // ERROR
    public readonly ?array $arrayDefault = ['k1' => 11, 'k2' => 12]; // ERROR
}

class NonReadonlyProperties {
    public int $plain = 13; // OK
    public ?string $plainNull = null; // OK
    public static int $staticPlain = 14; // OK
    public int $plainNoDefault; // OK
    public int $plainA = 15, $plainB = 16; // OK
}

class PromotedProperties {
    public function __construct(
        public readonly int $promotedDefault = 17, // OK
        readonly ?string $promotedNullable = null, // OK
        public int $promotedPlain = 18, // OK
    ) {}
}

readonly class PromotedInReadonlyClass {
    public function __construct(
        public int $promoted = 19, // OK
    ) {}
}

trait ReadonlyPropertyInTrait {
    public readonly int $traitDefault = 20; // ERROR
}

$anon = new class {
    public readonly int $anonDefault = 21; // ERROR
};

// Traits can declare readonly properties.
trait ReadonlyTraitWithDefaults {
    public readonly int $traitDefault = 22; // ERROR
    public readonly int $traitNoDefault; // OK
    public int $traitPlainDefault = 23; // OK
}

trait ReadonlyTraitPromotion {
    public function __construct(public readonly int $traitPromoted = 24) {} // OK
}

// Interfaces and enums cannot declare properties, so they must never be flagged.
interface InterfaceWithoutProperties {
    const CONSTANT = 25; // OK
    public function method(): int;
}

enum EnumWithoutProperties: string {
    case Foo = 'enum_foo'; // OK
    const BAR = 'enum_bar'; // OK
    public function label(): string {
        return $this->value;
    }
}

// Property hooks (PHP 8.4).
class PropertyHooks {
    public int $hookedDefault = 26 { // OK
        get => $this->hookedDefault * 27;
    }
    public int $hookedSetDefault = 28 { // OK
        set { $this->hookedSetDefault = $value; } // OK
    }
    public int $hookedNoDefault { // OK
        get => 29; // OK
        set { $this->hookedNoDefault = $value; } // OK
    }
    public readonly int $hookedReadonlyDefault = 30 { // ERROR
        get => 31;
    }
}

// Constructor property promotion, multi-line and in a readonly class.
class PromotedMultiline {
    public function __construct(
        private readonly int $promotedA = 32, // OK
        protected readonly ?array $promotedB = null, // OK
    ) {}
}

readonly class PromotedReadonlyClass {
    public function __construct(
        public int $promotedC = 33, // OK
        public readonly int $promotedD = 34, // OK
    ) {}
}

// Interfaces may declare hooked properties (PHP 8.4).
interface InterfaceWithHookedProperties {
    public int $hookedNoDefault { get; } // OK
    public readonly int $hookedReadonlyDefault = 35 { get; } // ERROR
}

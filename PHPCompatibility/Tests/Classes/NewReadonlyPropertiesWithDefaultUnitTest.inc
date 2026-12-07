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

// Untyped properties in a class that is not readonly: a default value is allowed.
class UntypedProperties {
    public $untypedDefault = 36; // OK
    public $untypedNoDefault; // OK
    var $untypedVar = 37; // OK
}

// Untyped readonly property: PHP rejects it with a fatal error (must have type).
// The default value is flagged here, the missing type is not this sniff's concern.
class UntypedReadonlyProperty {
    public readonly $untypedReadonlyDefault = 38; // ERROR
    public readonly $untypedReadonlyNoDefault; // OK
}

// Untyped properties in a readonly class (PHP 8.2+): every property is readonly.
// The default value is flagged here, the missing type is not this sniff's concern.
readonly class UntypedReadonlyClass {
    public $untypedClassDefault = 39; // ERROR
    public $untypedClassNoDefault; // OK
}

// Types used by the intersection and DNF cases below.
interface IntersectionFirst {}
interface IntersectionSecond {}
interface IntersectionThird {}

// Intersection types (PHP 8.1+).
class IntersectionProperties {
    public IntersectionFirst&IntersectionSecond $intersectionNoDefault; // OK
    public readonly IntersectionFirst&IntersectionSecond $intersectionReadonlyNoDefault; // OK
    // Fatal error in PHP (null default is not allowed for a non-nullable type), the readonly default is flagged here.
    public readonly IntersectionFirst&IntersectionSecond $intersectionReadonlyDefault = null; // ERROR
}

// Disjunctive normal form types (PHP 8.2+).
class DnfProperties {
    public (IntersectionFirst&IntersectionSecond)|null $dnfNullDefault = null; // OK
    public readonly (IntersectionFirst&IntersectionSecond)|null $dnfReadonlyNullDefault = null; // ERROR
    public readonly (IntersectionFirst&IntersectionSecond)|IntersectionThird $dnfReadonlyNoDefault; // OK
}

// DNF types in a readonly class (PHP 8.2+): every property is readonly.
readonly class DnfReadonlyClass {
    public (IntersectionFirst&IntersectionSecond)|null $dnfClassDefault = null; // ERROR
    public (IntersectionFirst&IntersectionSecond)|IntersectionThird $dnfClassNoDefault; // OK
}

// Asymmetric visibility (PHP 8.4+) without readonly: a default value is allowed.
class AsymmetricVisibilityProperties {
    public private(set) int $asymDefault = 40; // OK
    public private(set) int $asymNoDefault; // OK
    private(set) int $asymSetOnly = 41; // OK
    public private(set) int $asymMultiFirst = 42, $asymMultiSecond = 43; // OK
    public private(set) ?int $asymNullable = null; // OK
}

// Asymmetric visibility combined with readonly: the default value is flagged, the no-default one is not.
class AsymmetricVisibilityReadonlyProperties {
    public protected(set) readonly int $asymReadonlyDefault = 44; // ERROR
    public protected(set) readonly int $asymReadonlyNoDefault; // OK
    public private(set) readonly int $asymReadonlyPrivateDefault = 45; // ERROR
}

// Asymmetric visibility in a readonly class (PHP 8.2+): every property is readonly.
readonly class AsymmetricVisibilityReadonlyClass {
    public private(set) int $asymClassDefault = 46; // ERROR
    public private(set) int $asymClassNoDefault; // OK
}

// Modifier order for readonly and visibility: PHP accepts any order.
class ModifierOrderReadonly {
    public readonly int $orderPubRo = 47; // ERROR
    readonly public int $orderRoPub = 48; // ERROR
    readonly int $orderRo = 49; // ERROR
}

// Modifier order for static and visibility, without readonly: a default value is allowed.
class ModifierOrderStatic {
    static public int $orderStaticPub = 50; // OK
    public static int $orderPubStatic = 51; // OK
    public static int $orderPubStaticNoDefault; // OK
}

// Modifier order for readonly with asymmetric visibility.
class ModifierOrderAsymmetric {
    public private(set) readonly int $orderAsymA = 52; // ERROR
    readonly public private(set) int $orderAsymB = 53; // ERROR
    public readonly private(set) int $orderAsymC = 54; // ERROR
    private(set) public int $orderAsymD = 55; // OK
    private(set) readonly public int $orderAsymE = 56; // ERROR
    readonly private(set) public int $orderAsymF = 57; // ERROR
}

// Modifier order for static with asymmetric visibility, without readonly: a default value is allowed.
class ModifierOrderStaticAsymmetric {
    static private(set) int $orderStaticAsymA = 58; // OK
    private(set) static int $orderStaticAsymB = 59; // OK
    public static private(set) int $orderStaticAsymC = 60; // OK
}

// Static and readonly together is fatal in PHP (Static property cannot be readonly) in every order.
// The default value is flagged here, the static keyword is not this sniff's concern.
class ModifierOrderStaticReadonly {
    static readonly int $orderStaticRoA = 61; // ERROR
    readonly static int $orderStaticRoB = 62; // ERROR
    public static readonly int $orderStaticRoC = 63; // ERROR
    readonly public static int $orderStaticRoD = 64; // ERROR
    static readonly int $orderStaticRoNoDefault; // OK
}

// Multiple property declarations in one statement, all readonly, mixing defaults and no defaults.
// The marker ERRORS gives the number of defaults on that line, each one is one error.
class MultiDeclarationReadonly {
    public readonly int $mdDefaultFirst = 65, $mdNoDefaultSecond; // ERRORS: 1
    public readonly int $mdNoDefaultFirst, $mdDefaultSecond = 66; // ERRORS: 1
    public readonly int $mdDefaultA = 67, $mdNoDefaultB, $mdDefaultC = 68; // ERRORS: 2
    public readonly int $mdNoDefaultX, $mdNoDefaultY, $mdDefaultZ = 69; // ERRORS: 1
    public readonly int $mdAllDefaultOne = 70, $mdAllDefaultTwo = 71; // ERRORS: 2
    public readonly int $mdNoneA, $mdNoneB; // OK
    public readonly array $mdArrayDefault = [74, 75], $mdArrayNoDefault; // ERRORS: 1
}

// Multiple declarations spread over several lines.
class MultiDeclarationReadonlyMultiline {
    public readonly int
        $mdLineOne = 72, // ERRORS: 1
        $mdLineTwo; // OK
}

// Multiple declarations in a readonly class (PHP 8.2+): every property is readonly.
readonly class MultiDeclarationReadonlyClass {
    public int $mdClassDefault = 73, $mdClassNoDefault; // ERRORS: 1
    public int $mdClassNoDefaultA, $mdClassNoDefaultB; // OK
}

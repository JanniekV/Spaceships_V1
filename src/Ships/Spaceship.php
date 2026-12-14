<?php

// Deze class staat in de map src/Ships, dus de namespace is Spaceships\Ships (PSR-4).
namespace Spaceships\Ships;

// use: zeg welke classes uit een andere namespace we hier gebruiken. De autoloader zoekt het
// bestand er zelf bij, dus include_once is niet meer nodig.
use Spaceships\Attack;
// Exception is een ingebouwde PHP-class uit de globale namespace. Zonder deze regel zou PHP
// zoeken naar Spaceships\Ships\Exception, en die bestaat niet.
use Exception;

// Spaceship is de parent class (basis-class) voor alle schepen.
// Hij is abstract: je kunt geen "los" Spaceship maken met new Spaceship(), alleen een specifiek type
// zoals een Fighter of een Tank. Die child classes erven (extends) alle properties en methods van
// deze class, en passen alleen aan wat bij hun type anders is.
abstract class Spaceship
{
    // ===== Constants =====
    // Een constant is een vaste waarde die nooit verandert. private: alleen deze class kan erbij,
    // dus een child class (Fighter of Tank) kan de reparatie niet sterker of zwakker maken.
    private const REPAIR_AMOUNT = 20;  // hoeveel HP één reparatie teruggeeft
    private const MAX_REPAIRS = 3;     // hoe vaak een schip mag repareren per gevecht
    private const MAX_RELOADS = 1;     // hoe vaak een schip mag herladen per gevecht

    // ===== Properties =====
    // public: de Game class en index.php mogen deze waarden uitlezen (bijvoorbeeld voor de statusbalken).
    public bool $isAlive;    // true zolang het schip niet vernietigd is
    public int $hitPoints;   // levenspunten, bij 0 is het schip vernietigd
    public int $ammo;        // munitie, nodig om aan te vallen
    public int $repairsLeft; // hoeveel reparaties er nog over zijn
    public int $reloadsLeft; // hoe vaak het schip nog mag herladen

    // De startwaarden. Die hebben we nodig om de statusbalken als percentage te tonen,
    // want een Tank heeft meer HP dan een Fighter.
    public int $maxHitPoints;
    public int $maxAmmo;

    // protected: alleen deze class en de child classes mogen hier bij.
    protected string $type = 'Spaceship';
    protected string $name = '';   // naam binnen een vloot, bijv. 'Fighter 2' (leeg = het type)
    protected array $attacks = []; // de Attack-objecten van dit schip, bijv. ['laser' => Attack]

    // ===== Constructor =====
    // Wordt aangeroepen door de constructor van de child class met parent::__construct(...).
    public function __construct(int $ammo = 100, int $hitPoints = 100)
    {
        $this->ammo = $ammo;
        $this->hitPoints = $hitPoints;

        $this->maxAmmo = $ammo;
        $this->maxHitPoints = $hitPoints;

        // self:: gebruik je om een constant van deze class op te halen.
        $this->repairsLeft = self::MAX_REPAIRS;
        $this->reloadsLeft = self::MAX_RELOADS;

        // isAlive is geen parameter: een nieuw schip begint altijd levend.
        $this->isAlive = true;

        // Elke child class bepaalt zelf welke aanvallen hij heeft.
        $this->attacks = $this->createAttacks();

        // Regel: elk schip moet minstens één aanval zonder cooldown hebben, zodat een speler nooit
        // vast komt te zitten. Klopt dat niet, dan stopt PHP met een duidelijke foutmelding.
        if (!$this->hasAttackWithoutCooldown()) {
            throw new Exception($this->type . ' moet minstens één aanval zonder cooldown hebben.');
        }
    }

    // ===== Abstracte methods =====
    // Elke child class MOET deze methods zelf invullen, anders geeft PHP een foutmelding.
    abstract public function getDescription(): string;

    // Geeft een array met Attack-objecten terug. De keys gebruiken we in het formulier.
    abstract protected function createAttacks(): array;

    // ===== Getters =====
    public function getType(): string
    {
        return $this->type;
    }

    // Heeft het schip (nog) geen naam gekregen? Dan gebruiken we het type als naam.
    public function getName(): string
    {
        return $this->name !== '' ? $this->name : $this->type;
    }

    // Setter: de Fleet geeft elk schip een eigen naam, zodat je ze in de ranking uit elkaar houdt.
    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getAttacks(): array
    {
        return $this->attacks;
    }

    public function getAttack(string $attackKey): ?Attack
    {
        return $this->attacks[$attackKey] ?? null;
    }

    public function getRepairAmount(): int
    {
        return self::REPAIR_AMOUNT;
    }

    public function getMaxRepairs(): int
    {
        return self::MAX_REPAIRS;
    }

    public function getMaxReloads(): int
    {
        return self::MAX_RELOADS;
    }

    // Kan deze aanval nu gebruikt worden? Hij moet bestaan, opgeladen zijn en er moet genoeg ammo zijn.
    public function canUseAttack(string $attackKey): bool
    {
        $attack = $this->getAttack($attackKey);

        return $this->isAlive
            && $attack !== null
            && $attack->isReady()
            && $this->ammo >= $attack->getAmmoCost();
    }

    // Is er minstens één aanval die nu gebruikt kan worden?
    public function canShoot(): bool
    {
        foreach (array_keys($this->attacks) as $attackKey) {
            if ($this->canUseAttack($attackKey)) {
                return true;
            }
        }
        return false;
    }

    // Kan het schip repareren? Het moet leven, reparaties over hebben en schade hebben.
    public function canRepair(): bool
    {
        return $this->isAlive && $this->repairsLeft > 0 && $this->hitPoints < $this->maxHitPoints;
    }

    // Kan het schip herladen? Het moet leven, nog mogen herladen en niet al volle ammo hebben.
    public function canReload(): bool
    {
        return $this->isAlive && $this->reloadsLeft > 0 && $this->ammo < $this->maxAmmo;
    }

    // ===== Methods =====

    // Shoot
    // Voert de gekozen aanval uit en geeft de schade terug. De Game class geeft die schade door aan
    // hit() van het andere schip. Returnt 0 als de aanval nu niet gebruikt kan worden.
    public function shoot(string $attackKey): int
    {
        if (!$this->canUseAttack($attackKey)) {
            return 0;
        }

        $attack = $this->getAttack($attackKey);
        $this->ammo -= $attack->getAmmoCost();

        // Eerst laden alle aanvallen een beurt verder op, daarna gaat de gebruikte aanval in cooldown.
        // In deze volgorde, anders zou de net gebruikte aanval meteen al een beurt korter wachten.
        $this->tickCooldowns();
        $attack->startCooldown();

        return $attack->getDamage();
    }

    // Hit
    // Verwerkt de schade die dit schip oploopt. $damage komt van shoot() van het andere schip.
    // HP kan niet onder 0 komen: bij 0 HP wordt het schip vernietigd (isAlive = false).
    public function hit(int $damage): void
    {
        if ($this->hitPoints - $damage > 0) {
            $this->hitPoints -= $damage;
        } else {
            $this->hitPoints = 0;
            $this->isAlive = false;
        }
    }

    // Repair
    // Geeft het schip HP terug en geeft terug hoeveel HP er echt bij kwam (0 als repareren niet kan).
    // final: een child class mag deze method NIET overschrijven. Zo werkt repareren voor elk type
    // schip precies hetzelfde.
    // HP kan niet boven het maximum komen: min() pakt de kleinste van de twee waarden.
    final public function repair(): int
    {
        if (!$this->canRepair()) {
            return 0;
        }

        $before = $this->hitPoints;
        $this->hitPoints = min($this->hitPoints + self::REPAIR_AMOUNT, $this->maxHitPoints);
        $this->repairsLeft--;

        // Repareren kost ook een beurt, dus de aanvallen laden verder op.
        $this->tickCooldowns();

        return $this->hitPoints - $before;
    }

    // Reload
    // Vult de ammo helemaal bij tot het maximum van dit schip en geeft terug hoeveel ammo erbij kwam
    // (0 als herladen niet kan). Ook final: herladen werkt voor elk type schip hetzelfde.
    final public function reload(): int
    {
        if (!$this->canReload()) {
            return 0;
        }

        $added = $this->maxAmmo - $this->ammo;
        $this->ammo = $this->maxAmmo;
        $this->reloadsLeft--;

        // Herladen kost ook een beurt, dus de aanvallen laden verder op.
        $this->tickCooldowns();

        return $added;
    }

    // ===== Hulpmethods (alleen voor intern gebruik) =====

    // Na elke eigen beurt laadt elke aanval één beurt verder op.
    private function tickCooldowns(): void
    {
        foreach ($this->attacks as $attack) {
            $attack->tickCooldown();
        }
    }

    private function hasAttackWithoutCooldown(): bool
    {
        foreach ($this->attacks as $attack) {
            if ($attack->getCooldown() === 0) {
                return true;
            }
        }
        return false;
    }
}

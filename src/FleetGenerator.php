<?php

namespace Spaceships;

use Spaceships\Ships\Spaceship;
use Spaceships\Ships\Fighter;
use Spaceships\Ships\Tank;
use Spaceships\Ships\Scout;
use Spaceships\Ships\Bomber;
use InvalidArgumentException;

// De FleetGenerator is de randomizer: hij maakt vloten met een willekeurig aantal willekeurige schepen.
class FleetGenerator
{
    // ===== Constants =====
    // Fighter::class geeft de volledige naam van de class als tekst: 'Spaceships\Ships\Fighter'.
    // Een nieuw scheepstype toevoegen aan de randomizer is daardoor één regel in deze lijst.
    private const SHIP_TYPES = [
        Fighter::class,
        Tank::class,
        Scout::class,
        Bomber::class,
    ];

    // Elke vloot krijgt een eigen naam en kleur (er zijn afbeeldingen voor deze vier kleuren).
    // De volgorde is bewust: rood en groen staan niet naast elkaar, zodat ook kleurenblinde
    // spelers de vloten in de grafieken uit elkaar kunnen houden.
    private const FLEETS = [
        ['name' => 'Blauwe Vloot', 'color' => 'blue'],
        ['name' => 'Rode Vloot',   'color' => 'red'],
        ['name' => 'Gele Vloot',   'color' => 'yellow'],
        ['name' => 'Groene Vloot', 'color' => 'green'],
    ];

    public const MIN_FLEETS = 2;
    public const MAX_FLEETS = 4;

    private int $minShips;
    private int $maxShips;

    public function __construct(int $minShips = 3, int $maxShips = 6)
    {
        $this->minShips = $minShips;
        $this->maxShips = $maxShips;
    }

    // ===== Methods =====

    // Maakt $amount vloten (minimaal 2, maximaal 4).
    public function generateFleets(int $amount): array
    {
        if ($amount < self::MIN_FLEETS || $amount > self::MAX_FLEETS) {
            throw new InvalidArgumentException('Kies tussen ' . self::MIN_FLEETS . ' en ' . self::MAX_FLEETS . ' vloten.');
        }

        $fleets = [];
        for ($i = 0; $i < $amount; $i++) {
            $fleets[] = $this->generateFleet(self::FLEETS[$i]['name'], self::FLEETS[$i]['color']);
        }
        return $fleets;
    }

    // Maakt één vloot met een willekeurig aantal schepen tussen minShips en maxShips.
    public function generateFleet(string $name, string $color): Fleet
    {
        $fleet = new Fleet($name, $color);

        // random_int() geeft een willekeurig geheel getal, inclusief de grenzen.
        $size = random_int($this->minShips, $this->maxShips);

        for ($i = 0; $i < $size; $i++) {
            $fleet->addShip($this->createRandomShip());
        }

        return $fleet;
    }

    // ===== Hulpmethods =====

    // Kiest een willekeurig type uit SHIP_TYPES en maakt daar een object van.
    // array_rand() geeft een willekeurige key, en new $class() maakt een object van de class
    // waarvan de naam in de variabele staat.
    private function createRandomShip(): Spaceship
    {
        $class = self::SHIP_TYPES[array_rand(self::SHIP_TYPES)];
        return new $class();
    }
}

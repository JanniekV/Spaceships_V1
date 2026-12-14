<?php

namespace Spaceships;

use Spaceships\Ships\Spaceship;

// Een Fleet (vloot) is een verzameling schepen die samen vechten.
// De vloot weet niet of een schip een Fighter of een Tank is: hij werkt met het type Spaceship.
// Daardoor past elk schip dat Spaceship extendt in een vloot, ook types die je later toevoegt.
class Fleet
{
    // ===== Properties =====
    private string $name;
    private string $color;      // kleur voor de weergave: blue, red, green of yellow
    private array $ships = [];  // array met Spaceship-objecten

    public function __construct(string $name, string $color)
    {
        $this->name = $name;
        $this->color = $color;
    }

    // ===== Getters =====
    public function getName(): string
    {
        return $this->name;
    }

    public function getColor(): string
    {
        return $this->color;
    }

    public function getShips(): array
    {
        return $this->ships;
    }

    // Alleen de schepen die nog leven.
    // array_filter gooit de vernietigde schepen eruit, array_values nummert de array opnieuw (0, 1, 2...).
    public function getAliveShips(): array
    {
        return array_values(array_filter($this->ships, function (Spaceship $ship) {
            return $ship->isAlive;
        }));
    }

    public function countShips(): int
    {
        return count($this->ships);
    }

    // De vloot is verslagen als er geen enkel schip meer leeft.
    public function isDefeated(): bool
    {
        return count($this->getAliveShips()) === 0;
    }

    // Totale HP van alle schepen samen. Handig voor de grafiek van het gevecht.
    public function getTotalHitPoints(): int
    {
        $total = 0;
        foreach ($this->ships as $ship) {
            $total += $ship->hitPoints;
        }
        return $total;
    }

    public function getMaxHitPoints(): int
    {
        $total = 0;
        foreach ($this->ships as $ship) {
            $total += $ship->maxHitPoints;
        }
        return $total;
    }

    // ===== Methods =====

    // Voeg een schip toe. Het schip krijgt een naam met een nummer per type, bijv. 'Tank 2'.
    public function addShip(Spaceship $ship): void
    {
        $number = 1;
        foreach ($this->ships as $existing) {
            if ($existing->getType() === $ship->getType()) {
                $number++;
            }
        }

        $ship->setName($ship->getType() . ' ' . $number);
        $this->ships[] = $ship;
    }
}

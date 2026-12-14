<?php

namespace Spaceships;

use Spaceships\Ships\Spaceship;

// ShipStats houdt de statistieken van één schip tijdens een vlootgevecht bij.
// Dit staat bewust niet in Spaceship zelf: een schip vecht, ShipStats houdt de score bij.
// Zo heeft elke class één taak.
class ShipStats
{
    // ===== Properties =====
    private Spaceship $ship;
    private Fleet $fleet;       // bij welke vloot het schip hoort
    private int $shotsFired = 0;
    private int $hits = 0;
    private int $damageDealt = 0;
    private int $damageTaken = 0;
    private int $kills = 0;
    private int $repairs = 0;

    public function __construct(Spaceship $ship, Fleet $fleet)
    {
        $this->ship = $ship;
        $this->fleet = $fleet;
    }

    // ===== Getters =====
    public function getShip(): Spaceship
    {
        return $this->ship;
    }

    public function getFleet(): Fleet
    {
        return $this->fleet;
    }

    public function getShotsFired(): int
    {
        return $this->shotsFired;
    }

    public function getHits(): int
    {
        return $this->hits;
    }

    public function getDamageDealt(): int
    {
        return $this->damageDealt;
    }

    public function getDamageTaken(): int
    {
        return $this->damageTaken;
    }

    public function getKills(): int
    {
        return $this->kills;
    }

    public function getRepairs(): int
    {
        return $this->repairs;
    }

    public function hasSurvived(): bool
    {
        return $this->ship->isAlive;
    }

    // Nauwkeurigheid in procenten: treffers gedeeld door schoten.
    // Geen schoten gelost? Dan 0, anders deel je door 0 en krijg je een foutmelding.
    public function getAccuracy(): float
    {
        if ($this->shotsFired === 0) {
            return 0;
        }
        return round($this->hits / $this->shotsFired * 100, 1);
    }

    // ===== Methods om de statistieken bij te werken =====
    public function addShot(): void
    {
        $this->shotsFired++;
    }

    public function addHit(int $damage): void
    {
        $this->hits++;
        $this->damageDealt += $damage;
    }

    public function addDamageTaken(int $damage): void
    {
        $this->damageTaken += $damage;
    }

    public function addKill(): void
    {
        $this->kills++;
    }

    public function addRepair(): void
    {
        $this->repairs++;
    }
}

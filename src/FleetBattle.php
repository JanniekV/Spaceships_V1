<?php

namespace Spaceships;

use Spaceships\Ships\Spaceship;
use InvalidArgumentException;

// FleetBattle is het algoritme voor een automatisch, willekeurig gevecht tussen twee of meer vloten.
//
// Zo werkt één ronde:
// 1. Alle levende schepen van alle vloten worden in een willekeurige volgorde gezet (shuffle),
//    zodat geen enkele vloot altijd als eerste mag.
// 2. Elk schip doet om de beurt één actie:
//    - Is de HP lager dan 30% en zijn er nog reparaties? Dan repareren.
//    - Anders een willekeurige bruikbare aanval op een willekeurig levend schip van een vijandelijke vloot.
//      De raakkans van de aanval bepaalt of het schot raak is.
//    - Kan het schip niet aanvallen (geen ammo)? Dan herladen als dat nog kan, anders beurt overslaan.
// 3. Na de ronde slaan we de totale HP van elke vloot op voor de grafiek.
// Het gevecht stopt als er nog maar één vloot over is, of na MAX_ROUNDS rondes.
class FleetBattle
{
    // ===== Constants =====
    private const MAX_ROUNDS = 50;          // voorkomt een gevecht dat nooit eindigt
    private const REPAIR_THRESHOLD = 0.3;   // repareren onder 30% HP

    // ===== Properties =====
    private array $fleets;
    private array $stats = [];      // ShipStats per schip, met spl_object_id() van het schip als key
    private array $hpPerRound = []; // per ronde de totale HP van elke vloot, voor de grafiek
    private array $log = [];
    private ?Fleet $winner = null;
    private int $rounds = 0;
    private bool $finished = false;

    public function __construct(array $fleets)
    {
        if (count($fleets) < 2) {
            throw new InvalidArgumentException('Een gevecht heeft minstens twee vloten nodig.');
        }

        $this->fleets = $fleets;

        // Maak voor elk schip een ShipStats-object.
        // spl_object_id() geeft elk object een uniek nummer, zo vinden we de stats van een schip terug.
        foreach ($fleets as $fleet) {
            foreach ($fleet->getShips() as $ship) {
                $this->stats[spl_object_id($ship)] = new ShipStats($ship, $fleet);
            }
        }

        // Ronde 0: de startsituatie.
        $this->recordHitPoints();
    }

    // ===== Getters =====
    public function getFleets(): array
    {
        return $this->fleets;
    }

    public function getStats(): array
    {
        return array_values($this->stats);
    }

    public function getHpPerRound(): array
    {
        return $this->hpPerRound;
    }

    public function getLog(): array
    {
        return $this->log;
    }

    public function getWinner(): ?Fleet
    {
        return $this->winner;
    }

    public function getRounds(): int
    {
        return $this->rounds;
    }

    // ===== Het gevecht =====
    public function run(): void
    {
        if ($this->finished) {
            return; // een gevecht kan maar één keer gespeeld worden
        }

        for ($round = 1; $round <= self::MAX_ROUNDS; $round++) {
            $this->rounds = $round;
            $this->addLog($round, "--- Ronde $round ---", 'round');

            // Alle levende schepen in een willekeurige volgorde.
            $turnOrder = $this->getAllAliveShips();
            shuffle($turnOrder);

            foreach ($turnOrder as $entry) {
                // Een schip kan eerder in deze ronde al vernietigd zijn.
                if (!$entry['ship']->isAlive) {
                    continue;
                }
                $this->takeTurn($entry['ship'], $entry['fleet'], $round);

                if ($this->countRemainingFleets() <= 1) {
                    break;
                }
            }

            $this->recordHitPoints();

            if ($this->countRemainingFleets() <= 1) {
                break;
            }
        }

        $this->decideWinner();
        $this->finished = true;
    }

    // ===== Hulpmethods =====

    // Eén beurt van één schip.
    private function takeTurn(Spaceship $ship, Fleet $fleet, int $round): void
    {
        $stats = $this->getStatsFor($ship);
        $name = $this->label($ship, $fleet);

        // 1. Bijna kapot? Eerst repareren.
        $lowHp = $ship->hitPoints < $ship->maxHitPoints * self::REPAIR_THRESHOLD;
        if ($lowHp && $ship->canRepair()) {
            $repaired = $ship->repair();
            $stats->addRepair();
            $this->addLog($round, "$name repareert zich: +$repaired HP.", 'repair');
            return;
        }

        // 2. Kies een willekeurige aanval die nu gebruikt kan worden.
        $attackKey = $this->pickRandomAttack($ship);

        // 3. Geen aanval mogelijk? Herladen als dat kan, anders beurt overslaan.
        if ($attackKey === null) {
            if ($ship->canReload()) {
                $ship->reload();
                $this->addLog($round, "$name herlaadt zijn ammo.", 'reload');
            } else {
                $this->addLog($round, "$name kan niets doen en slaat zijn beurt over.", 'end');
            }
            return;
        }

        // 4. Kies een willekeurig doelwit uit een vijandelijke vloot.
        $target = $this->pickRandomTarget($fleet);
        $targetFleet = $this->getStatsFor($target['ship'])->getFleet();
        $targetName = $this->label($target['ship'], $targetFleet);

        // 5. Aanvallen. shoot() verbruikt ammo en start de cooldown, rollHit() bepaalt of het raak is.
        $attack = $ship->getAttack($attackKey);
        $damage = $ship->shoot($attackKey);
        $stats->addShot();

        if (!$attack->rollHit()) {
            $this->addLog($round, "$name vuurt {$attack->getName()} af op $targetName, maar mist!", 'miss');
            return;
        }

        $target['ship']->hit($damage);
        $stats->addHit($damage);
        $this->getStatsFor($target['ship'])->addDamageTaken($damage);
        $this->addLog($round, "$name raakt $targetName met {$attack->getName()} ($damage schade).", 'attack');

        if (!$target['ship']->isAlive) {
            $stats->addKill();
            $this->addLog($round, "$targetName is vernietigd door $name!", 'bad');

            if ($targetFleet->isDefeated()) {
                $this->addLog($round, $targetFleet->getName() . ' is volledig verslagen!', 'bad');
            }
        }
    }

    // Geeft de key van een willekeurige bruikbare aanval terug, of null als er geen is.
    private function pickRandomAttack(Spaceship $ship): ?string
    {
        $usable = [];
        foreach (array_keys($ship->getAttacks()) as $attackKey) {
            if ($ship->canUseAttack($attackKey)) {
                $usable[] = $attackKey;
            }
        }

        if (count($usable) === 0) {
            return null;
        }
        return $usable[array_rand($usable)];
    }

    // Kiest een willekeurig levend schip dat NIET in de eigen vloot zit.
    private function pickRandomTarget(Fleet $ownFleet): array
    {
        $targets = array_filter($this->getAllAliveShips(), function (array $entry) use ($ownFleet) {
            return $entry['fleet'] !== $ownFleet;
        });
        $targets = array_values($targets);

        return $targets[array_rand($targets)];
    }

    // Alle levende schepen van alle vloten, samen met hun vloot.
    private function getAllAliveShips(): array
    {
        $ships = [];
        foreach ($this->fleets as $fleet) {
            foreach ($fleet->getAliveShips() as $ship) {
                $ships[] = ['ship' => $ship, 'fleet' => $fleet];
            }
        }
        return $ships;
    }

    private function countRemainingFleets(): int
    {
        $remaining = 0;
        foreach ($this->fleets as $fleet) {
            if (!$fleet->isDefeated()) {
                $remaining++;
            }
        }
        return $remaining;
    }

    // Winnaar: de enige vloot die overblijft. Is de tijd op? Dan wint de vloot met de meeste HP.
    private function decideWinner(): void
    {
        $best = null;
        foreach ($this->fleets as $fleet) {
            if ($fleet->isDefeated()) {
                continue;
            }
            if ($best === null || $fleet->getTotalHitPoints() > $best->getTotalHitPoints()) {
                $best = $fleet;
            }
        }
        $this->winner = $best;

        if ($this->countRemainingFleets() > 1) {
            $this->addLog($this->rounds, 'Na ' . self::MAX_ROUNDS . ' rondes is de tijd op. De vloot met de meeste HP wint.', 'end');
        }
        if ($best !== null) {
            $this->addLog($this->rounds, $best->getName() . ' wint het gevecht!', 'good');
        }
    }

    private function recordHitPoints(): void
    {
        $hp = [];
        foreach ($this->fleets as $fleet) {
            $hp[$fleet->getName()] = $fleet->getTotalHitPoints();
        }
        $this->hpPerRound[] = $hp;
    }

    private function getStatsFor(Spaceship $ship): ShipStats
    {
        return $this->stats[spl_object_id($ship)];
    }

    // 'Tank 2 (Rode Vloot)'
    private function label(Spaceship $ship, Fleet $fleet): string
    {
        return $ship->getName() . ' (' . $fleet->getName() . ')';
    }

    private function addLog(int $round, string $message, string $type = ''): void
    {
        $this->log[] = ['round' => $round, 'message' => $message, 'type' => $type];
    }
}

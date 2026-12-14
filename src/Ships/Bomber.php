<?php

namespace Spaceships\Ships;

// Spaceship staat in dezelfde namespace (Spaceships\Ships), dus daarvoor is geen use nodig.
// Attack staat in een andere namespace, die importeren we wel.
use Spaceships\Attack;

// Bomber is een child class van Spaceship (extends).
// Het tegenovergestelde van de Scout: de Bomber gokt. Zijn bommen doen enorme schade,
// maar missen vaak en laden langzaam op.
class Bomber extends Spaceship
{
    // Eigen waarden. Die overschrijven de standaardwaarden van de parent class.
    protected string $type = 'Bomber';

    public function __construct()
    {
        // Roep de constructor van de parent aan met de startwaarden van een Bomber.
        // Volgorde: ammo, hitPoints
        parent::__construct(100, 135);
    }

    // Verplicht, omdat getDescription() abstract is in Spaceship.
    public function getDescription(): string
    {
        return 'Zwaar bewapend en riskant. Enorme klappen, maar mist vaak.';
    }

    // Verplicht, omdat createAttacks() abstract is in Spaceship.
    // new Attack(naam, beschrijving, schade, ammo, cooldown, raakkans %)
    protected function createAttacks(): array
    {
        return [
            'boordkanon' => new Attack('Boordkanon', 'Klein kanon voor tussendoor', 15, 5, 0, 80),
            'clusterbom' => new Attack('Clusterbom', 'Valt uiteen in kleine explosies', 40, 25, 2, 65),
            'zwarebom'   => new Attack('Zware bom', 'De grootste klap van het spel', 75, 45, 3, 50),
        ];
    }
}

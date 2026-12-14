<?php

namespace Spaceships\Ships;

// Spaceship staat in dezelfde namespace (Spaceships\Ships), dus daarvoor is geen use nodig.
// Attack staat in een andere namespace, die importeren we wel.
use Spaceships\Attack;

// Scout is een child class van Spaceship (extends).
// Een klein, licht verkenningsschip: minder HP en minder schade per schot, maar hij raakt bijna
// altijd, heeft veel munitie en zijn sterkere aanvallen laden snel weer op.
class Scout extends Spaceship
{
    // Eigen waarden. Die overschrijven de standaardwaarden van de parent class.
    protected string $type = 'Scout';

    public function __construct()
    {
        // Roep de constructor van de parent aan met de startwaarden van een Scout.
        // Volgorde: ammo, hitPoints
        parent::__construct(120, 100);
    }

    // Verplicht, omdat getDescription() abstract is in Spaceship.
    public function getDescription(): string
    {
        return 'Licht en precies. Minder HP, maar raakt bijna altijd en laadt snel op.';
    }

    // Verplicht, omdat createAttacks() abstract is in Spaceship.
    // new Attack(naam, beschrijving, schade, ammo, cooldown, raakkans %)
    protected function createAttacks(): array
    {
        return [
            'pulslaser'     => new Attack('Pulslaser', 'Snelle, zuivere puls', 20, 5, 0, 95),
            'precisieschot' => new Attack('Precisieschot', 'Gericht op een zwakke plek', 30, 15, 1, 90),
            'zwermraketten' => new Attack('Zwermraketten', 'Kleine raketten die hun doel volgen', 45, 35, 2, 85),
        ];
    }
}

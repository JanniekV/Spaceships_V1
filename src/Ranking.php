<?php

namespace Spaceships;

// Ranking berekent een score voor elk schip en elke vloot, en sorteert ze van hoog naar laag.
//
// De formule per schip:
//
//   score = 1   x schade gedaan
//         + 50  x kills
//         + 5   x treffers
//         + 0,5 x nauwkeurigheid (in %)
//         + 100 als het schip het gevecht overleeft
//
// Waarom zo?
// - Schade is de basis: wie veel schade doet, draagt het meest bij.
// - Een kill is extra waard, want een vernietigd schip kan niet meer terugschieten.
// - Treffers en nauwkeurigheid belonen schepen die vaak raak schieten, niet alleen met dure aanvallen.
// - Overleven is belangrijk: een schip dat aan het einde nog vecht, telt mee voor de overwinning.
//
// De score van een vloot is de som van de scores van haar schepen.
class Ranking
{
    // Alle punten staan als constants bovenaan, zodat je de formule op één plek kunt aanpassen.
    private const POINTS_PER_DAMAGE = 1;
    private const POINTS_PER_KILL = 50;
    private const POINTS_PER_HIT = 5;
    private const POINTS_PER_ACCURACY = 0.5;
    private const POINTS_FOR_SURVIVAL = 100;

    // ===== Score van één schip =====
    public function calculateScore(ShipStats $stats): int
    {
        $score = $stats->getDamageDealt() * self::POINTS_PER_DAMAGE
            + $stats->getKills() * self::POINTS_PER_KILL
            + $stats->getHits() * self::POINTS_PER_HIT
            + $stats->getAccuracy() * self::POINTS_PER_ACCURACY;

        if ($stats->hasSurvived()) {
            $score += self::POINTS_FOR_SURVIVAL;
        }

        return (int) round($score);
    }

    // ===== Ranking van alle schepen =====
    // Geeft een array terug met per schip de stats en de score, gesorteerd van hoog naar laag.
    public function rankShips(array $allStats): array
    {
        $ranking = [];
        foreach ($allStats as $stats) {
            $ranking[] = [
                'stats' => $stats,
                'score' => $this->calculateScore($stats),
            ];
        }

        // usort sorteert met een eigen vergelijking. De spaceship-operator <=> geeft -1, 0 of 1.
        // $b <=> $a (in plaats van $a <=> $b) sorteert van hoog naar laag.
        usort($ranking, function (array $a, array $b) {
            return $b['score'] <=> $a['score'];
        });

        return $ranking;
    }

    // ===== Ranking van de vloten =====
    // Telt de scores van de schepen per vloot op.
    public function rankFleets(array $allStats): array
    {
        $ranking = [];
        foreach ($allStats as $stats) {
            $fleet = $stats->getFleet();
            $name = $fleet->getName();

            if (!isset($ranking[$name])) {
                $ranking[$name] = ['fleet' => $fleet, 'score' => 0, 'kills' => 0, 'damage' => 0];
            }

            $ranking[$name]['score'] += $this->calculateScore($stats);
            $ranking[$name]['kills'] += $stats->getKills();
            $ranking[$name]['damage'] += $stats->getDamageDealt();
        }

        $ranking = array_values($ranking);
        usort($ranking, function (array $a, array $b) {
            return $b['score'] <=> $a['score'];
        });

        return $ranking;
    }
}

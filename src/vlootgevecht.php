<?php
// Vlootgevecht: genereert willekeurige vloten, laat ze automatisch vechten en toont de strijd en de
// ranking in grafieken. Bij elke keer laden van de pagina is er een nieuw, willekeurig gevecht.
require __DIR__ . '/../vendor/autoload.php';

use Spaceships\FleetGenerator;
use Spaceships\FleetBattle;
use Spaceships\Ranking;

// Aantal vloten uit de URL (vlootgevecht.php?fleets=3). Ongeldige waarde? Dan 2 vloten.
$amount = (int) ($_GET['fleets'] ?? 2);
if ($amount < FleetGenerator::MIN_FLEETS || $amount > FleetGenerator::MAX_FLEETS) {
    $amount = FleetGenerator::MIN_FLEETS;
}

// 1. Randomizer: maak de vloten.
$generator = new FleetGenerator();
$fleets = $generator->generateFleets($amount);

// 2. Battle: laat ze vechten.
$battle = new FleetBattle($fleets);
$battle->run();

// 3. Ranking: bereken de scores.
$ranking = new Ranking();
$shipRanking = $ranking->rankShips($battle->getStats());
$fleetRanking = $ranking->rankFleets($battle->getStats());
$winner = $battle->getWinner();

// Grafiekkleuren per vloot. Iets donkerder dan de neonkleuren van de site, zodat vlakken en lijnen
// goed leesbaar zijn op de donkere achtergrond, ook voor kleurenblinde spelers (gecontroleerd).
$chartColors = [
    'blue' => '#1b9fcc',
    'red' => '#e8457f',
    'yellow' => '#bf930f',
    'green' => '#1fb370',
];

// ===== Data voor JavaScript =====
// PHP rekent alles uit, JavaScript tekent alleen. json_encode() zet een PHP-array om naar JSON.
$hpPerRound = $battle->getHpPerRound();
$chartData = [
    'rounds' => array_keys($hpPerRound),   // 0, 1, 2, ... (ronde 0 = de start)
    'fleets' => [],
    'ships' => [],
];

foreach ($fleets as $fleet) {
    $chartData['fleets'][] = [
        'name' => $fleet->getName(),
        'color' => $chartColors[$fleet->getColor()],
        'hp' => array_column($hpPerRound, $fleet->getName()),
    ];
}

foreach ($shipRanking as $row) {
    $stats = $row['stats'];
    $chartData['ships'][] = [
        'label' => $stats->getShip()->getName() . ' (' . $stats->getFleet()->getName() . ')',
        'fleet' => $stats->getFleet()->getName(),
        'score' => $row['score'],
        'color' => $chartColors[$stats->getFleet()->getColor()],
    ];
}

// Het logboek per ronde groeperen.
$logPerRound = [];
foreach ($battle->getLog() as $entry) {
    $logPerRound[$entry['round']][] = $entry;
}

function shipImage(string $type, string $color): string
{
    return 'img/' . strtolower($type) . '-' . $color . '.svg';
}
?>

<!doctype html>
<html lang="nl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vlootgevecht - Spaceship Battle</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;800&family=Share+Tech+Mono&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <!-- Chart.js tekent de grafieken -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
</head>

<body>
    <div class="stars" aria-hidden="true"></div>
    <div class="stars stars--slow" aria-hidden="true"></div>

    <header class="header">
        <h1 class="title">Fleet <span>Battle</span></h1>
        <nav class="nav">
            <a href="index.php" class="nav__link">Duel 1 tegen 1</a>
            <a href="vlootgevecht.php" class="nav__link nav__link--active">Vlootgevecht</a>
        </nav>

        <form method="get" class="fleet-form">
            <label for="fleets">Aantal vloten</label>
            <select name="fleets" id="fleets">
                <?php for ($i = FleetGenerator::MIN_FLEETS; $i <= FleetGenerator::MAX_FLEETS; $i++) { ?>
                    <option value="<?= $i ?>" <?= $i === $amount ? 'selected' : '' ?>><?= $i ?></option>
                <?php } ?>
            </select>
            <button type="submit" class="btn btn--start btn--inline">Nieuw gevecht</button>
        </form>

        <?php if ($winner !== null) { ?>
            <p class="turn turn--fleet" style="--fleet-color: <?= $chartColors[$winner->getColor()] ?>">
                <strong><?= $winner->getName() ?></strong> wint na <?= $battle->getRounds() ?> rondes
            </p>
        <?php } ?>
    </header>

    <main class="fleet-page">

        <!-- ===== De vloten ===== -->
        <section class="fleets">
            <?php foreach ($fleets as $fleet) {
                $hpPercent = (int) round($fleet->getTotalHitPoints() / $fleet->getMaxHitPoints() * 100);
            ?>
                <article class="panel fleet <?= $fleet->isDefeated() ? 'fleet--defeated' : '' ?>"
                    style="--fleet-color: <?= $chartColors[$fleet->getColor()] ?>">
                    <h2 class="fleet__name"><?= $fleet->getName() ?></h2>
                    <p class="fleet__status">
                        <?= count($fleet->getAliveShips()) ?> / <?= $fleet->countShips() ?> schepen over
                        &middot; <?= $fleet->getTotalHitPoints() ?> / <?= $fleet->getMaxHitPoints() ?> HP
                    </p>
                    <div class="bar"><div class="bar__fill bar__fill--hp" style="width: <?= $hpPercent ?>%"></div></div>
                    <ul class="fleet__ships">
                        <?php foreach ($fleet->getShips() as $ship) { ?>
                            <li class="fleet__ship <?= $ship->isAlive ? '' : 'fleet__ship--dead' ?>"
                                title="<?= $ship->getName() ?>: <?= $ship->hitPoints ?> HP">
                                <img src="<?= shipImage($ship->getType(), $fleet->getColor()) ?>" alt="">
                                <span><?= $ship->getName() ?></span>
                            </li>
                        <?php } ?>
                    </ul>
                </article>
            <?php } ?>
        </section>

        <!-- ===== Grafiek: de strijd ===== -->
        <section class="panel chart-panel">
            <h2 class="panel__title">De strijd: totale HP per vloot</h2>
            <div class="chart-box"><canvas id="battleChart" aria-label="Lijngrafiek van de totale HP per vloot per ronde"></canvas></div>
        </section>

        <!-- ===== Ranking ===== -->
        <section class="ranking">
            <article class="panel">
                <h2 class="panel__title">Ranking vloten</h2>
                <ol class="fleet-ranking">
                    <?php foreach ($fleetRanking as $row) { ?>
                        <li style="--fleet-color: <?= $chartColors[$row['fleet']->getColor()] ?>">
                            <span class="fleet-ranking__name"><?= $row['fleet']->getName() ?></span>
                            <span class="fleet-ranking__score"><?= $row['score'] ?> punten</span>
                            <span class="fleet-ranking__meta"><?= $row['damage'] ?> schade &middot; <?= $row['kills'] ?> kills</span>
                        </li>
                    <?php } ?>
                </ol>
                <p class="formula">
                    Score per schip = schade + 50 &times; kills + 5 &times; treffers
                    + 0,5 &times; nauwkeurigheid (%) + 100 als het schip overleeft.
                    De vlootscore is de som van de scheepsscores.
                </p>
            </article>

            <article class="panel chart-panel">
                <h2 class="panel__title">Ranking schepen</h2>
                <div class="chart-legend">
                    <?php foreach ($fleets as $fleet) { ?>
                        <span><i style="background: <?= $chartColors[$fleet->getColor()] ?>"></i><?= $fleet->getName() ?></span>
                    <?php } ?>
                </div>
                <div class="chart-box" style="height: <?= max(240, count($shipRanking) * 26 + 40) ?>px">
                    <canvas id="rankingChart" aria-label="Staafgrafiek van de score per schip"></canvas>
                </div>
            </article>
        </section>

        <!-- ===== Tabel met alle cijfers ===== -->
        <section class="panel">
            <h2 class="panel__title">Statistieken per schip</h2>
            <div class="table-wrap">
                <table class="stats-table">
                    <thead>
                        <tr>
                            <th>#</th><th>Schip</th><th>Vloot</th><th>Score</th><th>Schade</th>
                            <th>Treffers</th><th>Schoten</th><th>Nauwkeurig</th><th>Kills</th><th>Overleefd</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($shipRanking as $i => $row) {
                            $stats = $row['stats'];
                        ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= $stats->getShip()->getName() ?></td>
                                <td><i class="dot" style="background: <?= $chartColors[$stats->getFleet()->getColor()] ?>"></i><?= $stats->getFleet()->getName() ?></td>
                                <td><strong><?= $row['score'] ?></strong></td>
                                <td><?= $stats->getDamageDealt() ?></td>
                                <td><?= $stats->getHits() ?></td>
                                <td><?= $stats->getShotsFired() ?></td>
                                <td><?= $stats->getAccuracy() ?>%</td>
                                <td><?= $stats->getKills() ?></td>
                                <td><?= $stats->hasSurvived() ? 'Ja' : 'Nee' ?></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- ===== Logboek ===== -->
        <section class="panel">
            <h2 class="panel__title">Mission log</h2>
            <?php foreach ($logPerRound as $round => $entries) { ?>
                <details class="round-log" <?= $round === $battle->getRounds() ? 'open' : '' ?>>
                    <summary>Ronde <?= $round ?></summary>
                    <?php foreach ($entries as $entry) {
                        if ($entry['type'] === 'round') {
                            continue;
                        }
                    ?>
                        <p class="log__line log__line--<?= $entry['type'] ?>"><?= htmlspecialchars($entry['message']) ?></p>
                    <?php } ?>
                </details>
            <?php } ?>
        </section>

    </main>

    <script>
        // De data komt uit PHP (json_encode). JavaScript hoeft alleen nog te tekenen.
        const data = <?= json_encode($chartData) ?>;

        // Algemene stijl, passend bij de donkere ruimte-layout.
        Chart.defaults.color = '#8a93b8';
        Chart.defaults.font.family = '"Share Tech Mono", monospace';
        Chart.defaults.borderColor = 'rgba(255, 255, 255, 0.08)';

        // ===== Lijngrafiek: totale HP per vloot per ronde =====
        new Chart(document.getElementById('battleChart'), {
            type: 'line',
            data: {
                labels: data.rounds,
                datasets: data.fleets.map(fleet => ({
                    label: fleet.name,
                    data: fleet.hp,
                    borderColor: fleet.color,
                    backgroundColor: fleet.color,
                    borderWidth: 2,
                    pointRadius: 0,
                    pointHoverRadius: 5,
                    tension: 0.2,
                })),
            },
            options: {
                maintainAspectRatio: false,
                // Hover op een ronde toont de HP van alle vloten tegelijk.
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'top', labels: { usePointStyle: true, pointStyle: 'line' } },
                    tooltip: { callbacks: { title: items => 'Ronde ' + items[0].label } },
                },
                scales: {
                    x: { title: { display: true, text: 'Ronde' }, grid: { display: false } },
                    y: { title: { display: true, text: 'Totale HP' }, beginAtZero: true },
                },
            },
        });

        // ===== Staafgrafiek: score per schip, gekleurd per vloot =====
        new Chart(document.getElementById('rankingChart'), {
            type: 'bar',
            data: {
                labels: data.ships.map(ship => ship.label),
                datasets: [{
                    label: 'Score',
                    data: data.ships.map(ship => ship.score),
                    backgroundColor: data.ships.map(ship => ship.color),
                    borderRadius: 4,
                    borderSkipped: 'start',
                    barPercentage: 0.75,
                }],
            },
            options: {
                indexAxis: 'y', // liggende staven: de namen blijven goed leesbaar
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }, // eigen legenda boven de grafiek
                    tooltip: { callbacks: { label: item => item.raw + ' punten' } },
                },
                scales: {
                    x: { title: { display: true, text: 'Score' }, beginAtZero: true },
                    y: { grid: { display: false }, ticks: { color: '#dfe6ff' } },
                },
            },
        });
    </script>
</body>

</html>

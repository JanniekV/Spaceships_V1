<?php
// De autoloader van Composer. Dit is de enige require die nog nodig is: zodra je een class gebruikt,
// zoekt de autoloader via de namespace (PSR-4) zelf het juiste bestand op en laadt het in.
// Dat werkt ook bij session_start(): opgeslagen objecten worden automatisch teruggebouwd.
require __DIR__ . '/../vendor/autoload.php';

use Spaceships\Game;
use Spaceships\Ships\Spaceship;

session_start();

// Een webpagina "vergeet" alles na elke klik. Daarom bewaren we het Game-object in de sessie.
// Bestaat er nog geen spel? Dan maken we een nieuwe instantie aan.
if (!isset($_SESSION['spaceshipBattle']) || !($_SESSION['spaceshipBattle'] instanceof Game)) {
    $_SESSION['spaceshipBattle'] = new Game();
}
$game = $_SESSION['spaceshipBattle'];

// Is er op een knop gedrukt? Dan roepen we de juiste method van het Game-object aan.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $shipId = $_POST['ship'] ?? '';
    $type = $_POST['type'] ?? '';
    $attackKey = $_POST['attack'] ?? '';

    switch ($action) {
        case 'choose':
            $game->chooseShip($shipId, $type);
            break;
        case 'start':
            $game->start();
            break;
        case 'shoot':
            $game->shoot($shipId, $attackKey);
            break;
        case 'repair':
            $game->repair($shipId);
            break;
        case 'reload':
            $game->reload($shipId);
            break;
        case 'reset':
            $_SESSION['spaceshipBattle'] = new Game();
            break;
    }

    // Post/Redirect/Get: na de actie laden we de pagina opnieuw, zodat F5 de actie niet herhaalt.
    header('Location: index.php');
    exit;
}

// Hulpfunctie: zet een waarde om naar een percentage voor de statusbalken.
function percentage(int $value, int $max): int
{
    if ($max <= 0) {
        return 0;
    }
    return max(0, min(100, (int) round($value / $max * 100)));
}

// Hulpfunctie: het pad naar de afbeelding, bijv. img/tank-red.svg
function shipImage(Spaceship $ship, string $color): string
{
    return 'img/' . strtolower($ship->getType()) . '-' . $color . '.svg';
}

// Weergave-instellingen per speler (alleen uiterlijk, de echte data zit in de objecten).
$players = [
    'ship1' => ['name' => 'Speler 1', 'mod' => 'blue'],
    'ship2' => ['name' => 'Speler 2', 'mod' => 'red'],
];

$gameOver = $game->isGameOver();
?>

<!doctype html>
<html lang="nl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Spaceship Battle</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;800&family=Share+Tech+Mono&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <div class="stars" aria-hidden="true"></div>
    <div class="stars stars--slow" aria-hidden="true"></div>

    <header class="header">
        <h1 class="title">Spaceship <span>Battle</span></h1>
        <nav class="nav">
            <a href="index.php" class="nav__link nav__link--active">Duel 1 tegen 1</a>
            <a href="vlootgevecht.php" class="nav__link">Vlootgevecht</a>
        </nav>

        <!-- Status-indicator: kiezen, wie aan de beurt is, of voorbij -->
        <?php if (!$game->isStarted()) { ?>
            <p class="turn turn--select">Kies allebei een schip</p>
        <?php } elseif ($gameOver) { ?>
            <p class="turn turn--over">Gevecht voorbij</p>
        <?php } else {
            $turnPlayer = $players[$game->getCurrentTurn()];
        ?>
            <p class="turn turn--<?= $turnPlayer['mod'] ?>">
                Ronde <?= $game->getRound() ?> &middot; <strong><?= $turnPlayer['name'] ?></strong> is aan de beurt
            </p>
        <?php } ?>
    </header>

    <!-- Tijdens het kiezen krijgen de spelerpanelen de volle breedte, zodat alle schepen naast elkaar passen -->
    <main class="dashboard <?= $game->isStarted() ? '' : 'dashboard--select' ?>">

        <section class="ships">
            <?php if (!$game->isStarted()) { ?>

                <!-- ===== Fase 1: schepen kiezen ===== -->
                <?php foreach ($players as $playerId => $player) {
                    $chosen = $game->getShip($playerId);
                ?>
                    <article class="panel select ship--<?= $player['mod'] ?>">
                        <h2 class="ship__name"><?= $player['name'] ?></h2>
                        <p class="select__hint">
                            <?= $chosen === null ? 'Kies je schip:' : 'Gekozen: <strong>' . $chosen->getType() . '</strong>' ?>
                        </p>

                        <div class="choices">
                            <?php foreach (Game::getShipTypes() as $typeKey => $example) {
                                $isChosen = $chosen !== null && $chosen->getType() === $example->getType();
                            ?>
                                <form method="post">
                                    <input type="hidden" name="action" value="choose">
                                    <input type="hidden" name="ship" value="<?= $playerId ?>">
                                    <input type="hidden" name="type" value="<?= $typeKey ?>">
                                    <button type="submit" class="choice <?= $isChosen ? 'choice--selected' : '' ?>">
                                        <img class="choice__img" src="<?= shipImage($example, $player['mod']) ?>" alt="<?= $example->getType() ?>">
                                        <span class="choice__type"><?= $example->getType() ?></span>
                                        <span class="choice__desc"><?= $example->getDescription() ?></span>
                                        <span class="choice__stats">
                                            <span>HP</span><span><?= $example->maxHitPoints ?></span>
                                            <span>Ammo</span><span><?= $example->maxAmmo ?></span>
                                        </span>
                                        <span class="choice__attacks">
                                            <?php foreach ($example->getAttacks() as $attack) { ?>
                                                <span class="choice__attack">
                                                    <strong><?= $attack->getName() ?></strong>
                                                    <span><?= $attack->getDamage() ?> schade &middot; <?= $attack->getAmmoCost() ?> ammo &middot; <?= $attack->getAccuracy() ?>% raak</span>
                                                </span>
                                            <?php } ?>
                                        </span>
                                    </button>
                                </form>
                            <?php } ?>
                        </div>
                    </article>
                <?php } ?>

                <form method="post">
                    <button type="submit" name="action" value="start" class="btn btn--start"
                        <?= $game->canStart() ? '' : 'disabled' ?>>
                        Start gevecht
                    </button>
                </form>

            <?php } else { ?>

                <!-- ===== Fase 2: het gevecht ===== -->
                <?php foreach ($game->getShips() as $shipId => $ship) {
                    $player = $players[$shipId];
                    // Mag dit schip nu iets doen? Alleen als het zijn beurt is en het gevecht nog bezig is.
                    $myTurn = !$gameOver && $game->isTurnOf($shipId);
                ?>
                    <article class="panel ship ship--<?= $player['mod'] ?> <?= $ship->isAlive ? '' : 'ship--dead' ?> <?= $myTurn ? 'ship--active' : 'ship--waiting' ?>">
                        <div class="ship__top">
                            <img class="ship__img" src="<?= shipImage($ship, $player['mod']) ?>" alt="<?= $ship->getType() ?>">
                            <div>
                                <h2 class="ship__name"><?= $player['name'] ?></h2>
                                <p class="ship__type"><?= $ship->getType() ?></p>
                                <span class="badge <?= $ship->isAlive ? 'badge--alive' : 'badge--dead' ?>">
                                    <?= $ship->isAlive ? 'Online' : 'Destroyed' ?>
                                </span>
                            </div>
                        </div>

                        <div class="stat">
                            <div class="stat__label"><span>Hitpoints</span><span><?= $ship->hitPoints ?> / <?= $ship->maxHitPoints ?></span></div>
                            <div class="bar"><div class="bar__fill bar__fill--hp" style="width: <?= percentage($ship->hitPoints, $ship->maxHitPoints) ?>%"></div></div>
                        </div>
                        <div class="stat">
                            <div class="stat__label"><span>Ammo</span><span><?= $ship->ammo ?> / <?= $ship->maxAmmo ?></span></div>
                            <div class="bar"><div class="bar__fill bar__fill--ammo" style="width: <?= percentage($ship->ammo, $ship->maxAmmo) ?>%"></div></div>
                        </div>

                        <!-- Elke knop is een eigen formulier dat de actie, het schip en de aanval meestuurt -->
                        <div class="actions">
                            <?php foreach ($ship->getAttacks() as $attackKey => $attack) {
                                $onCooldown = !$attack->isReady();
                            ?>
                                <form method="post" class="actions__attack">
                                    <input type="hidden" name="action" value="shoot">
                                    <input type="hidden" name="ship" value="<?= $shipId ?>">
                                    <input type="hidden" name="attack" value="<?= $attackKey ?>">
                                    <button type="submit" class="btn btn--shoot <?= $onCooldown ? 'btn--cooldown' : '' ?>"
                                        title="<?= $attack->getDescription() ?>"
                                        <?= (!$myTurn || !$ship->canUseAttack($attackKey)) ? 'disabled' : '' ?>>
                                        <?= $attack->getName() ?>
                                        <small><?= $attack->getDamage() ?> schade &middot; <?= $attack->getAmmoCost() ?> ammo</small>
                                        <small><?= $attack->getAccuracy() ?>% raakkans</small>
                                        <small class="btn__cooldown">
                                            <?php if ($onCooldown) { ?>
                                                Laadt op: nog <?= $attack->getRemainingCooldown() ?> beurt(en)
                                            <?php } elseif ($attack->getCooldown() === 0) { ?>
                                                Geen cooldown
                                            <?php } else { ?>
                                                Klaar &middot; cooldown <?= $attack->getCooldown() ?>
                                            <?php } ?>
                                        </small>
                                    </button>
                                </form>
                            <?php } ?>

                            <form method="post" class="actions__support">
                                <input type="hidden" name="action" value="repair">
                                <input type="hidden" name="ship" value="<?= $shipId ?>">
                                <button type="submit" class="btn btn--repair"
                                    <?= (!$myTurn || !$ship->canRepair()) ? 'disabled' : '' ?>>
                                    Repareren
                                    <small>+<?= $ship->getRepairAmount() ?> HP</small>
                                    <small class="btn__cooldown">nog <?= $ship->repairsLeft ?>/<?= $ship->getMaxRepairs() ?> over</small>
                                </button>
                            </form>

                            <form method="post" class="actions__support">
                                <input type="hidden" name="action" value="reload">
                                <input type="hidden" name="ship" value="<?= $shipId ?>">
                                <button type="submit" class="btn btn--reload"
                                    <?= (!$myTurn || !$ship->canReload()) ? 'disabled' : '' ?>>
                                    Herladen
                                    <small>ammo naar <?= $ship->maxAmmo ?></small>
                                    <small class="btn__cooldown">nog <?= $ship->reloadsLeft ?>/<?= $ship->getMaxReloads() ?> over</small>
                                </button>
                            </form>
                        </div>
                    </article>
                <?php } ?>

            <?php } ?>
        </section>

        <!-- Logboek: wat er tot nu toe is gebeurd (nieuwste bovenaan) -->
        <section class="panel log">
            <div class="log__header">
                <h2 class="panel__title">Mission log</h2>
                <form method="post">
                    <button type="submit" name="action" value="reset" class="btn btn--reset">Opnieuw</button>
                </form>
            </div>
            <div class="log__screen">
                <span class="cursor" aria-hidden="true"></span>
                <?php foreach ($game->getLog() as $entry) { ?>
                    <p class="log__line <?= $entry['type'] ? 'log__line--' . $entry['type'] : '' ?>">
                        <?= htmlspecialchars($entry['message']) ?>
                    </p>
                <?php } ?>
            </div>
        </section>

    </main>

    <script>
        // Na een klik herlaadt de pagina en spring je normaal terug naar boven.
        // Daarom onthouden we vlak voor het versturen hoe ver je gescrold was, en zetten dat na het laden terug.
        document.querySelectorAll('form').forEach(function (form) {
            form.addEventListener('submit', function () {
                try { sessionStorage.setItem('scrollY', window.scrollY); } catch (e) {}
            });
        });

        try {
            const scrollY = sessionStorage.getItem('scrollY');
            if (scrollY !== null) {
                window.scrollTo(0, parseInt(scrollY));
                sessionStorage.removeItem('scrollY');
            }
        } catch (e) {}
    </script>
</body>

</html>

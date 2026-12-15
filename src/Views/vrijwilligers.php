<?php
$activities = $activities ?? [];
$databaseUnavailable = $databaseUnavailable ?? false;
?>

<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EasyEvents | Vrijwilligers</title>

    <link rel="shortcut icon" href="/images/icons/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="/css/bootstrap.min.css">
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/nav.css">
    <link rel="stylesheet" href="/css/vrijwilligers.css">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>

<body>

<?php require __DIR__ . '/../../parts/nav.php'; ?>

<main class="container volunteer-page py-4">

    <section id="open-activiteiten" aria-labelledby="activities-heading">

        <h1 id="activities-heading" class="volunteer-title">
            Open activiteiten
        </h1>

        <!-- Filterknoppen + teller (zelfde knoppen als de evenementenpagina) -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">

            <div class="nav-buttons d-flex flex-wrap row-gap-2 mb-0" role="group" aria-label="Filter activiteiten">
                <button type="button" class="btn btn-primary active" data-filter="open" aria-pressed="true">Open activiteiten</button>
                <button type="button" class="btn btn-primary" data-filter="ingeschreven" aria-pressed="false">Ingeschreven</button>
                <button type="button" class="btn btn-primary" data-filter="afwachting" aria-pressed="false">In afwachting</button>
            </div>

            <span class="volunteer-count">
                <?= count($activities) ?>
                <?= count($activities) === 1 ? 'activiteit' : 'activiteiten' ?>
            </span>

        </div>

        <!-- Zoekbalk (zelfde als de evenementenpagina) -->
        <label for="volunteer-search-input" class="visually-hidden">Zoek op event of activiteit</label>
        <input type="text"
               id="volunteer-search-input"
               class="form-control rounded-2 mb-3"
               placeholder="Zoek op event of activiteit"
               autocomplete="off">

        <?php if (isset($_GET['ingeschreven'])): ?>

            <div class="alert alert-success" role="alert">
                Je bent ingeschreven! Je activiteiten zie je hieronder met een groen label.
            </div>

        <?php endif; ?>

        <?php if ($databaseUnavailable): ?>

            <div class="alert alert-warning" role="alert">
                <strong>Activiteiten laden niet. Controleer de databaseverbinding of SQL-query.</strong>
            </div>

        <?php elseif (empty($activities)): ?>

            <div class="volunteer-empty">

                <i class="bi bi-calendar-heart" aria-hidden="true"></i>

                <h3>
                    Er zijn nog geen open activiteiten
                </h3>

                <p>
                    Er zijn momenteel geen activiteiten gevonden.
                    Bekijk later nog eens wat er beschikbaar is.
                </p>

                <a href="/events" class="btn btn-outline-primary">
                    Bekijk evenementen
                </a>

            </div>

        <?php else: ?>

            <div class="volunteer-activity-list">

                <?php foreach ($activities as $activity):

                    $activityDate = strtotime($activity['event_date']);
                    $registeredVolunteers = (int) $activity['registered_volunteers'];
                    $isRegistered = !empty($activity['is_registered']);

                ?>

                    <article class="volunteer-card">

                        <div class="volunteer-date"
                             aria-label="<?= htmlspecialchars(date('d-m-Y', $activityDate)) ?>">

                            <span>
                                <?= htmlspecialchars(date('M', $activityDate)) ?>
                            </span>

                            <strong>
                                <?= htmlspecialchars(date('d', $activityDate)) ?>
                            </strong>

                        </div>

                        <div class="volunteer-card-content">

                            <span class="volunteer-card-event">
                                <?= htmlspecialchars($activity['event_name']) ?>
                            </span>

                            <h3>
                                <?= htmlspecialchars($activity['activity_name']) ?>
                            </h3>

                            <?php if ($isRegistered): ?>
                                <span class="badge bg-success mb-2">
                                    <i class="bi bi-check-circle" aria-hidden="true"></i>
                                    Je bent ingeschreven
                                </span>
                            <?php endif; ?>

                            <ul class="volunteer-details">

                                <li>
                                    <i class="bi bi-clock" aria-hidden="true"></i>

                                    <?= htmlspecialchars(substr($activity['start_time'], 0, 5)) ?>
                                    –
                                    <?= htmlspecialchars(substr($activity['end_time'], 0, 5)) ?>
                                </li>

                                <li>
                                    <i class="bi bi-geo-alt" aria-hidden="true"></i>

                                    <?= htmlspecialchars($activity['location'] ?? '') ?>
                                </li>

                                <li>
                                    <i class="bi bi-people" aria-hidden="true"></i>

                                    <?= $registeredVolunteers ?>

                                    <?= $registeredVolunteers === 1
                                        ? 'aanmelding'
                                        : 'aanmeldingen' ?>
                                </li>

                            </ul>

                        </div>

                        <?php if (isset($_SESSION['gebruiker'])): ?>

                            <a
                                class="btn btn-primary volunteer-action"
                                href="/event-info?eventID=<?= (int) $activity['event_id'] ?>"
                            >
                                <?= $isRegistered ? 'Bekijk je inschrijving' : 'Bekijk &amp; meld je aan' ?>
                            </a>

                        <?php else: ?>

                            <a
                                class="btn btn-primary volunteer-action"
                                href="/login"
                            >
                                Inschrijven
                            </a>

                        <?php endif; ?>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

    <section class="volunteer-help mt-5">

        <i class="bi bi-info-circle" aria-hidden="true"></i>

        <p class="mb-0">
            <strong>Hoe werkt aanmelden?</strong>
            Open een evenement, bekijk de activiteit en kies je beschikbare moment.
            Inloggen is nodig om je plek vast te leggen.
        </p>

    </section>

</main>

<script src="/js/bootstrap.bundle.js"></script>

</body>
</html>

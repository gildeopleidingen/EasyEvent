<?php

use App\Models\EventEditModel;

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- favicons -->
    <link rel="shortcut icon" href="/images/icons/favicon.ico" type="image/x-icon">
    <link rel="shortcut icon" href="/images/icons/favicon-16x16.png" type="image/x-icon" sizes="16x16">
    <link rel="shortcut icon" href="/images/icons/favicon-32x32.png" type="image/x-icon" sizes="32x32">

    <title>Beheer | Event overzicht</title>

    <!-- css -->
    <link rel="stylesheet" href="/css/bootstrap.min.css">
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/event-info.css">
    <link rel="stylesheet" href="/css/nav.css">
    <link rel="stylesheet" href="/css/event-aanmaken.css?v=<?= filemtime(__DIR__ . '/../../../css/event-aanmaken.css') ?>">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body>
<div class="container-fluid vh-100 d-flex flex-column">
    <?php require_once('./parts/nav.php'); ?>
    <div class="container my-4 pb-4">
        <h1 class="mb-4">Activiteiten 
                <?php if (!empty($eventid)): ?>
                    <?= EventEditModel::getEventByID($eventid)['naam'];
                ?>
        </h1>

            <?php
            $schrijfDatum = function (string $datum): string {
                $tijd = strtotime($datum);
                $dagen = ['zondag', 'maandag', 'dinsdag', 'woensdag', 'donderdag', 'vrijdag', 'zaterdag'];
                $maanden = ['januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december'];
                return $dagen[date('w', $tijd)] . ' ' . date('j', $tijd) . ' ' . $maanden[date('n', $tijd) - 1] . ' ' . date('Y', $tijd);
            };
            $vorigeDatum = null;
            ?>
                <?php foreach ($activiteiten as $index => $activiteit): ?>
                    <?php if ($activiteit['activiteitDatum'] !== $vorigeDatum): ?>
                        <?php if ($vorigeDatum !== null): ?>
                </tbody>
            </table>
            </div>
                        <?php endif; ?>
                        <?php $vorigeDatum = $activiteit['activiteitDatum']; ?>
            <div class="table-responsive event-tabel accordion mb-3">
            <table class="table mb-0">
                <thead>
                <tr>
                    <th scope="col" colspan="3"><?= $schrijfDatum($vorigeDatum) ?></th>
                </tr>
                </thead>
                <tbody>
                    <?php endif; ?>
                    <tr>
                        <td class="text-nowrap pe-5">
                            <?=htmlspecialchars($activiteit['activiteitNaam']) ?>
                        </td>
                        <td class="text-nowrap">
                            <i class="bi bi-clock"></i>
                            <?= htmlspecialchars(substr($activiteit['activiteitBeginTijd'], 0, 5)) ?> - <?= htmlspecialchars(substr($activiteit['activiteitEindTijd'], 0, 5)) ?>
                        </td>
                        <td class="text-end w-100">
                            <div class="d-flex align-items-center justify-content-end gap-4">
                            <?php if ($activiteit['aantalAfwachting'] > 0): ?>
                                <span class="badge rounded-pill afwachting-badge me-4"><?= (int) $activiteit['aantalAfwachting'] ?> in afwachting</span>
                            <?php endif; ?>
                            <span class="fw-semibold text-nowrap"><?= (int) $activiteit['aantalGoedgekeurd'] ?>/<?= (int) $activiteit['activiteitAantalPersonen'] ?></span>
                            <?php // TODO: uitklappen staat nog uit. Aanzetten: data-bs-toggle="collapse" en data-bs-target="#planning{index}" op deze knop. ?>
                            <button class="accordion-button collapsed planning-knop" type="button"
                                    aria-label="Toon planning"></button>
                            </div>
                        </td>
                    </tr>
                    <tr class="collapse" id="planning<?= $index ?>">
                        <td colspan="3" class="planning-cel">
                            <?php $planning = $planningen[$activiteit['activiteitID']] ?? []; ?>
                            <?php if (empty($planning)): ?>
                                <p class="mb-0 text-muted">Er is nog niemand ingepland.</p>
                            <?php else: ?>
                            <table class="table table-sm mb-0">
                                <thead>
                                <tr>
                                    <th scope="col">Voornaam</th>
                                    <th scope="col">Achternaam</th>
                                    <th scope="col">Telefoon</th>
                                    <th scope="col">Ingeplande Starttijd</th>
                                    <th scope="col">Ingeplande Eindtijd</th>
                                    <th scope="col">Vereniging</th>
                                    <th scope="col">Betaald</th>
                                    <th scope="col">Goedgekeurd</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($planning as $plan): ?>
                                    <?php $vereniging = $plan->getUser()->getOrganisations()[0] ?? null; ?>
                                    <tr>
                                        <td><?= htmlspecialchars($plan->getUser()->getVoornaam()) ?></td>
                                        <td><?= htmlspecialchars($plan->getUser()->getAchternaam()) ?></td>
                                        <td><?= htmlspecialchars($plan->getUser()->getTelefoon() ?? '-') ?></td>
                                        <td><?= htmlspecialchars(substr($plan->getBeginTijd(), 0, 5)) ?></td>
                                        <td><?= htmlspecialchars(substr($plan->getEindTijd(), 0, 5)) ?></td>
                                        <td><?= htmlspecialchars($vereniging ?? '-') ?></td>
                                        <td><?= $plan->getBetaalt() ? 'Ja' : 'Nee' ?></td>
                                        <td><?= $plan->getIsGoedGekeurd() ? 'Ja' : 'Nee' ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($vorigeDatum !== null): ?>
                </tbody>
            </table>
            </div>
                <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js" integrity="sha512-7eHRwcbYkK4d9g/6tD/mhkf++eoTHwpNM9woBxtPUBWm67zeAfFC+HrdoE2GanKeocly/VxeLvIqwvCdk7qScg==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script src="/js/bootstrap.bundle.js"></script>
<script src="/js/form-validatie.js"></script>
<script src="/js/image-preview.js"></script>
<script src="/js/animaties.js"></script>
<script src="/js/activiteit-toevoegen.js"></script>
</body>
</html>

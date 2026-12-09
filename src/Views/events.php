<?php 
use App\Models\SectorModel;
use App\Models\InschrijfModel;

// Datum uitgeschreven, bijv. "maandag 7 december 2026".
$schrijfDatum = function (string $datum): string {
    $tijd = strtotime($datum);
    $dagen = ['zondag', 'maandag', 'dinsdag', 'woensdag', 'donderdag', 'vrijdag', 'zaterdag'];
    $maanden = ['januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december'];
    return $dagen[date('w', $tijd)] . ' ' . date('j', $tijd) . ' ' . $maanden[date('n', $tijd) - 1] . ' ' . date('Y', $tijd);
};

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- Favicons -->
    <link rel="shortcut icon" href="/images/icons/favicon.ico" type="image/x-icon">
    <link rel="shortcut icon" href="/images/icons/favicon-16x16.png" type="image/x-icon" sizes="16x16">
    <link rel="shortcut icon" href="/images/icons/favicon-32x32.png" type="image/x-icon" sizes="32x32">

    <title>EasyEvents | Events</title>

    <!-- CSS -->
    <link rel="stylesheet" href="/css/bootstrap.min.css">
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/events.css?v=<?= filemtime(__DIR__ . '/../../css/events.css') ?>">
    <link rel="stylesheet" href="/css/nav.css">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>

<body>
<?php require_once("./parts/nav.php"); ?>

<div class="container py-4">
    <div class="row g-4">
        
        <!-- Category Buttons -->
        <div class="col-12">
            <div class="nav-buttons d-flex mb-3">
                <button type="button" class="btn btn-primary active" data-sector-filter="all" aria-pressed="true">Alle</button>
                <?php
                if (isset($_SESSION['gebruiker']) && isset($events)) {
                    $user = unserialize($_SESSION['gebruiker']);
                    $gebruikerId = $user->getId();

                    $inschrijfModel = new InschrijfModel();
                    $events = $inschrijfModel->markeerInschrijvingen($events, $gebruikerId);
                }
                ?>

                <?php foreach (SectorModel::getAllSectors() as $sector): ?>
                    <button type="button" class="btn btn-primary" data-sector-filter="<?= (int)$sector->getId() ?>" aria-pressed="false">
                        <?= htmlspecialchars($sector->getSector()) ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Event List Column -->
        <div class="col-lg-8">
            <input type="text"
                   id="search-input-top"
                   class="form-control rounded-2 mb-3"
                     placeholder="Search events..."
                     >
            

            <?php if (!empty($_SESSION['inschrijf_melding'])): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($_SESSION['inschrijf_melding']) ?></div>
                <?php unset($_SESSION['inschrijf_melding']); ?>
            <?php endif; ?>
            <?php $inschrijfPopups = []; ?>
            <?php if (!empty($events)): ?>
                <div class="accordion" id="eventsAccordion">
                    <?php
                    foreach ($events as $index => $event):?>
                        <?php $datums = $event->getEventDates(); ?>
                        <div class="accordion-item ev-item"
                             data-sector-ids="<?= htmlspecialchars($event->getEventSectorAsString()) ?>"
                             data-event-date="<?= htmlspecialchars($datums[0] ?? '') ?>"
                             data-event-dates="<?= htmlspecialchars(implode(' ', $datums)) ?>">
                            <h2 class="accordion-header" id="heading<?= $index ?>">
                                <button class="accordion-button collapsed"
                                        type="button"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#collapse<?= $index ?>"
                                        aria-expanded="false"
                                        aria-controls="collapse<?= $index ?>">
                                    <?= htmlspecialchars($event->getEventName()) ?>
                                </button>
                            </h2>
                            <div id="collapse<?= $index ?>"
                                 class="accordion-collapse collapse"
                                 data-bs-parent="#eventsAccordion">
                                <div class="accordion-body d-flex flex-column">
                                    <p class="event-beschrijving"><?= htmlspecialchars($event->getEventInfo()) ?></p>
                                    <?php if ($event->getIngeschreven()): ?>
                                        <?php $mijnInschrijvingen = $inschrijfModel->getMijnInschrijvingen($gebruikerId, $event->getEventID()); ?>
                                        <p class="mb-1 fw-semibold">Je bent ingeschreven<?= empty($mijnInschrijvingen) ? '.' : ' voor:' ?></p>
                                        <?php
                                        // Per dag groeperen: één vak per dag met de datum bovenaan.
                                        $mijnPerDag = [];
                                        foreach ($mijnInschrijvingen as $mijn) {
                                            $mijnPerDag[$mijn['datum']][] = $mijn;
                                        }
                                        ?>
                                        <div class="d-flex flex-column gap-2 mb-3">
                                            <?php foreach ($mijnPerDag as $datum => $inschrijvingen): ?>
                                                <div class="mijn-dag">
                                                    <div class="mijn-dag-datum"><?= $schrijfDatum($datum) ?></div>
                                                    <ul class="list-unstyled mb-0 p-2">
                                                        <?php foreach ($inschrijvingen as $mijn): ?>
                                                            <li class="d-flex flex-wrap align-items-center gap-1">
                                                                <?= htmlspecialchars($mijn['naam']) ?> als <?= $mijn['status'] === null ? 'speler' : 'vrijwilliger' ?>
                                                                <?php if ($mijn['status'] !== null): ?>
                                                                    <span class="badge status-<?= htmlspecialchars($mijn['status']) ?>">
                                                                        <?= ['in_afwachting' => 'in afwachting van goedkeuring', 'goedgekeurd' => 'goedgekeurd', 'afgekeurd' => 'afgekeurd'][$mijn['status']] ?? htmlspecialchars($mijn['status']) ?>
                                                                    </span>
                                                                <?php endif; ?>
                                                                <small class="text-muted ms-auto"><?= (int)$mijn['aantal_ingeschreven'] ?>/<?= (int)$mijn['aantal_personen'] ?> ingeschreven</small>
                                                            </li>
                                                        <?php endforeach; ?>
                                                    </ul>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <?php // TODO maak hier een POST FORM van. ?>
                                        <a href="/uitschrijven?event_id=<?= htmlspecialchars($event->getEventID()) ?>" class="btn btn-danger ms-auto">
                                            Uitschrijven
                                        </a>
                                    <?php else: ?>
                                        <?php $inschrijfModel = $inschrijfModel ?? new \App\Models\InschrijfModel(); ?>
                                        <?php $eventTijden = $inschrijfModel->getEventTijden($event->getEventID()); ?>

                                        <?php $inschrijfPopups[] = $event; ?>
                                        <form method="post" action="/inschrijven" id="inschrijf-form-<?= (int)$event->getEventID() ?>" class="d-flex w-100 align-items-center justify-content-between">
                                            <div class="d-flex flex-column">

                                                <?php foreach ($eventTijden as $tijd): ?>
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox"
                                                               name="event_tijd_ids[]"
                                                               value="<?= $tijd['id'] ?>"
                                                               id="tijd-<?= htmlspecialchars($event->getEventID()) ?>-<?= htmlspecialchars($tijd['id']) ?>">
                                                        <label class="form-check-label" for="tijd-<?= htmlspecialchars($event->getEventID()) ?>-<?= htmlspecialchars($tijd['id']) ?>">
                                                            <?= $schrijfDatum($tijd['datum']) ?>
                                                        </label>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                            <div class="ms-3">
                                                <input type="hidden" name="event_id" value="<?= htmlspecialchars($event->getEventID()) ?>">
                                                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#inschrijfModal<?= (int)$event->getEventID() ?>">Inschrijven</button>
                                            </div>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Calendar Column -->
        <div class="col-lg-4 d-flex justify-content-center">
            <div class="calendar p-3">
                <div class="calendar-header d-flex justify-content-between align-items-center">
                    <button class="btn btn-outline-light btn-sm" onclick="prevMonth()">&lt;</button>
                    <h3 class="px-2" id="calendar-month-year"></h3>
                    <button class="btn btn-outline-light btn-sm" onclick="nextMonth()">&gt;</button>
                </div>

                <table class="calendar-grid mt-4">
                    <tr>
                        <th>ma</th>
                        <th>di</th>
                        <th>wo</th>
                        <th>do</th>
                        <th>vr</th>
                        <th>za</th>
                        <th>zo</th>
                    </tr>

                    <tbody id="calendar-days">
                        <!-- JS will generate calendar days here -->
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<!-- Inschrijf-pop-up per evenement: per activiteit kiezen als Speler of Vrijwilliger -->
<?php foreach ($inschrijfPopups as $event): ?>
    <?php $formId = 'inschrijf-form-' . (int)$event->getEventID(); ?>
    <div class="modal fade" id="inschrijfModal<?= (int)$event->getEventID() ?>" data-form="<?= $formId ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?= htmlspecialchars($event->getEventName()) ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Sluiten"></button>
                </div>
                <div class="modal-body">
                    <?php
                    // Activiteiten per dag, voor een tab per dag.
                    $popupDagen = [];
                    foreach ($inschrijfModel->getActiviteiten($event->getEventID()) as $aetId => $activiteit) {
                        $popupDagen[(int)$activiteit['event_tijd_id']][$aetId] = $activiteit;
                    }
                    ?>
                    <ul class="nav dag-knoppen flex-wrap gap-2 mb-3" role="tablist">
                        <?php foreach ($popupDagen as $dagId => $activiteiten): ?>
                            <li class="nav-item" role="presentation" data-dag-id="<?= (int)$dagId ?>">
                                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="tab" role="tab"
                                        data-bs-target="#dag-<?= (int)$event->getEventID() ?>-<?= (int)$dagId ?>">
                                    <?= $schrijfDatum(reset($activiteiten)['datum']) ?>
                                </button>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <div class="tab-content">
                        <?php foreach ($popupDagen as $dagId => $activiteiten): ?>
                            <div class="tab-pane js-dag" id="dag-<?= (int)$event->getEventID() ?>-<?= (int)$dagId ?>" data-dag-id="<?= (int)$dagId ?>" role="tabpanel">
                                <?php foreach ($activiteiten as $aetId => $activiteit): ?>
                                    <div class="border-bottom py-2 js-activiteit">
                                        <div class="d-flex justify-content-between align-items-center gap-2">
                                            <div>
                                                <?= htmlspecialchars($activiteit['naam']) ?>
                                                <small class="text-muted"><?= substr($activiteit['begin_tijd'], 0, 5) ?>–<?= substr($activiteit['eind_tijd'], 0, 5) ?></small>
                                            </div>
                                            <select class="form-select form-select-sm w-auto" name="activiteiten[<?= (int)$aetId ?>][rol]" form="<?= $formId ?>">
                                                <option value="">Niet</option>
                                                <option value="speler">Speler</option>
                                                <option value="vrijwilliger">Vrijwilliger</option>
                                            </select>
                                        </div>
                                        <div class="mt-2 js-tijden" hidden>
                                            Beschikbaar van
                                            <input type="time" class="form-control form-control-sm d-inline-block w-auto" name="activiteiten[<?= (int)$aetId ?>][begin_tijd]" form="<?= $formId ?>" disabled>
                                            tot
                                            <input type="time" class="form-control form-control-sm d-inline-block w-auto" name="activiteiten[<?= (int)$aetId ?>][eind_tijd]" form="<?= $formId ?>" disabled>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="text-danger js-geen-dag" hidden>Vink eerst minstens één dag aan.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuleren</button>
                    <button type="submit" class="btn btn-primary" form="<?= $formId ?>">Bevestigen</button>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<!-- JS -->
<script src="/js/bootstrap.bundle.js"></script>
<script>
    document.querySelectorAll('.modal[data-form]').forEach((modal) => {
        // Bij Vrijwilliger de beschikbaarheid tonen en verplicht maken.
        modal.querySelectorAll('select').forEach((select) => select.addEventListener('change', () => {
            const tijden = select.closest('.js-activiteit').querySelector('.js-tijden');
            tijden.hidden = select.value !== 'vrijwilliger';
            tijden.querySelectorAll('input').forEach((input) => {
                input.disabled = tijden.hidden;
                input.required = !tijden.hidden;
            });
        }));

        // Bij openen alleen tabs van de aangevinkte dagen tonen, en de eerste daarvan openen.
        modal.addEventListener('show.bs.modal', () => {
            const form = document.getElementById(modal.dataset.form);
            const dagen = Array.from(form.querySelectorAll('input[type="checkbox"]:checked')).map((check) => check.value);
            modal.querySelectorAll('.nav-item[data-dag-id]').forEach((tab) => {
                tab.hidden = !dagen.includes(tab.dataset.dagId);
            });
            // Keuzes op niet-aangevinkte dagen leegmaken, zodat ze niet worden verstuurd.
            modal.querySelectorAll('.js-dag').forEach((dag) => {
                if (!dagen.includes(dag.dataset.dagId)) {
                    dag.querySelectorAll('select').forEach((select) => {
                        select.value = '';
                        select.dispatchEvent(new Event('change'));
                    });
                }
            });
            const eersteTab = modal.querySelector('.nav-item:not([hidden]) [data-bs-toggle="tab"]');
            if (eersteTab) {
                bootstrap.Tab.getOrCreateInstance(eersteTab).show();
            }
            modal.querySelector('.js-geen-dag').hidden = dagen.length > 0;
            modal.querySelector('button[type="submit"]').disabled = dagen.length === 0;
        });
    });
</script>
<script src="/js/script.js"></script>
<script src="https://kit.fontawesome.com/a70ad4540c.js" crossorigin="anonymous"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js" crossorigin="anonymous"></script>
<script src="/js/animaties.js"></script>
<script src="/js/calendar.js?v=<?= filemtime(__DIR__ . '/../../js/calendar.js') ?>"></script>
<script src="/js/searchbar.js?v=<?= filemtime(__DIR__ . '/../../js/searchbar.js') ?>"></script>

</body>
</html>

<?php
use App\Models\EventsModel;
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?>
<?php 
$bevoegd = false;
if (isset($_SESSION['Gebruikersemail'])) {
    $gebruiker = unserialize($_SESSION['gebruiker']);
    $roles = $gebruiker->getRoles();
    foreach ($roles as $role) {
        if ($role == "Admin") {
            $bevoegd = true;
        }
    }
}
else {
    $roles = "";
}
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
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <h1 class="mb-0">Event overzicht</h1>
            <a href="/beheer/event-aanmaken" class="btn btn-primary"><i class="bi bi-plus-lg text-white"></i> Nieuw event</a>
        </div>
        <?php if (!empty($events)): ?>
        <div class="table-responsive event-tabel">
        <table class="table align-middle mb-0">
            <thead>
            <tr>
                <th scope="col">Titel</th>
                <th scope="col"></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($events as $event): ?>
            <tr>
                <td><?= htmlspecialchars($event->getEventName()) ?></td>
                <td class="text-end text-nowrap">
                    <a href="/beheer/event/activiteiten?eventID=<?= (int)$event->getEventID() ?>" class="me-3">Activiteiten</a>
                    <a href="/beheer/event-bewerken?eventID=<?= (int)$event->getEventID() ?>" class="me-3">Bewerken</a>
                    <?php if ($bevoegd): ?>
                    <a href="/beheer/event/delete?eventID=<?= (int)$event->getEventID() ?>" class="btn btn-danger btn-sm" title="Verwijder event" onclick="return (confirm('Weet je zeker dat je dit evenement wilt verwijderen? Je kunt NIET meer terug!'));"><i class="bi bi-trash text-white"></i></a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php else: ?>
        <p class="text-center">Er zijn nog geen events.</p>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js" integrity="sha512-7eHRwcbYkK4d9g/6tD/mhkf++eoTHwpNM9woBxtPUBWm67zeAfFC+HrdoE2GanKeocly/VxeLvIqwvCdk7qScg==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script src="/js/bootstrap.bundle.min.js"></script><script src="/js/animaties.js"></script>
</body>
</html>
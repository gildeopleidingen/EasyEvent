<?php
namespace App\Controllers;

use App\Models\InschrijfModel;
use App\Controller;

class InschrijfController extends Controller
{
    public function inschrijven(): void
    {
        if (!isset($_SESSION['gebruiker'], $_POST['event_id'], $_POST['activiteiten'])) {
            $this->redirect('/events');
            return;
        }

        $user = unserialize($_SESSION['gebruiker']);
        $gebruikerId = $user->getId();
        $eventId = (int)$_POST['event_id'];

        $model = new InschrijfModel();
        $fout = $model->inschrijven($gebruikerId, $eventId, (array)$_POST['activiteiten']);
        if ($fout !== null) {
            $_SESSION['inschrijf_melding'] = $fout;
        }

        $this->redirect('/events');
    }

    public function uitschrijven(): void
    {
        if (!isset($_SESSION['gebruiker'], $_GET['event_id'])) {
            $this->redirect('/events');
        }

        $user = unserialize($_SESSION['gebruiker']);
        $gebruikerId = $user->getId();
        $eventId = (int)$_GET['event_id'];

        $model = new InschrijfModel();
        $model->uitschrijven($gebruikerId, $eventId);

        $this->redirect('/events');
    }
}

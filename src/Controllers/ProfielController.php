<?php
namespace App\Controllers;

use App\Models\UserModel;
use App\Controller;
use Exception;

class ProfielController extends Controller
{
    public function index()
    {
        if (!isset($_SESSION['gebruiker'])) {
            return $this->render('login', ['error' => 'Je moet ingelogd zijn om je profiel te bekijken.']);
        }

        $gebruiker = unserialize($_SESSION['gebruiker']);

        $gebruiker = UserModel::getById($gebruiker->getId());

        if (!$gebruiker) {
            return $this->render('login', ['error' => 'Gebruiker niet gevonden. Log opnieuw in.']);
        }

        return $this->render('profiel', ['gebruiker' => $gebruiker]);
    }

    public function kinderenOverzicht()
    {
        if (!isset($_SESSION['gebruiker'])) {
            return $this->render('login', ['error' => 'Je moet ingelogd zijn om je kinderen te bekijken.']);
        }

        $gebruiker = unserialize($_SESSION['gebruiker']);
        $stmt = \App\Conn::getPDO()->prepare(
            'SELECT voornaam, achternaam, geboortedatum
             FROM kinderen
             WHERE ouder_id = ?
             ORDER BY achternaam, voornaam'
        );
        $stmt->execute([$gebruiker->getId()]);

        return $this->render('kinderen-overzicht', [
            'kinderen' => $stmt->fetchAll(\PDO::FETCH_ASSOC)
        ]);
    }

    public function updateTelefoon()
    {
        if (!isset($_SESSION['gebruiker']) || empty($_POST['newPhone'])) {
            return $this->render('profiel', ['error' => 'Ongeldige invoer']);
        }

        $gebruiker = unserialize($_SESSION['gebruiker']);
        $gebruiker->updateTelefoon(trim($_POST['newPhone']));

        return $this->render('profiel', [
            'gebruiker' => $gebruiker,
            'success' => 'Telefoonnummer bijgewerkt'
        ]);
    }

    public function updateAdresGegevens()
    {
        if (!isset($_SESSION['gebruiker'])) {
            return $this->render('profiel', ['error' => 'Je moet ingelogd zijn om je adresgegevens te wijzigen.']);
        }

        $gebruiker = unserialize($_SESSION['gebruiker']);
        
        $newPostCode = trim($_POST['newPostCode']) ?: null;
        $newCity = trim($_POST['newCity']) ?: null;
        $newHouseNumber = trim($_POST['newHouseNumber']) ?: null;

        $gebruiker->updateAdresGegevens($newPostCode, $newCity, $newHouseNumber);

        return $this->render('profiel', [
            'gebruiker' => $gebruiker,
            'success' => 'Adresgegevens succesvol bijgewerkt'
        ]);
    }

    public function updateWachtwoord()
    {
        if (!isset($_SESSION['gebruiker'])) {
            return $this->render('profiel', ['error' => 'Je moet ingelogd zijn om je wachtwoord te wijzigen.']);
        }

        $gebruiker = unserialize($_SESSION['gebruiker']);

        try {
            $message = $gebruiker->updateWachtwoord($_POST['currentPassword'], $_POST['newPassword'], $_POST['confirmPassword']);
            return $this->render('profiel', ['gebruiker' => $gebruiker, 'success' => $message]);
        } catch (Exception $e) {
            return $this->render('profiel', ['error' => 'wachtwoord komt niet overeen']);
        }
    }

    public function addChildForm() {
        if (!isset($_SESSION['gebruiker'])) {
            return $this->render('login', ['error' => 'Je moet ingelogd zijn om een kind toe te voegen.']);
        }

        $gebruiker = unserialize($_SESSION['gebruiker']);
        $gebruiker = UserModel::getById($gebruiker->getId());

        return $this->render('add-child', ['gebruiker' => $gebruiker]);    }

    public function addChild()
    {
        if (!isset($_SESSION['gebruiker'])) {
            return $this->render('login', ['error' => 'Je moet ingelogd zijn om een kind toe te voegen.']);
        }

        $gebruiker = unserialize($_SESSION['gebruiker']);
        $voornaam = trim($_POST['voornaam'] ?? '');
        $achternaam = trim($_POST['achternaam'] ?? '');
        $geboortedatum = $_POST['geboortedatum'] ?? '';

        if ($voornaam === '' || $achternaam === '' || $geboortedatum === '') {
            return $this->render('add-child', [
                'gebruiker' => $gebruiker,
                'error' => 'Alle velden zijn verplicht.'
            ]);
        }

        $stmt = \App\Conn::getPDO()->prepare(
            "INSERT INTO kinderen (voornaam, achternaam, geboortedatum, ouder_id)
             VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([
            $voornaam,
            $achternaam,
            $geboortedatum,
            $gebruiker->getId()
        ]);

        return $this->render('add-child', [
            'gebruiker' => $gebruiker,
            'success' => 'Kind succesvol toegevoegd!'
        ]);
    }


}

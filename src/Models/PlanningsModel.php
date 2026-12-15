<?php

namespace App\Models;

use App\Conn;
use PDO;

class PlanningsModel extends DBModel
{
    public int $gebruiker_id;
    public int $rol_id;
    public array $planningModels = [];
    public array $defaultActivities = [];
    public array $oldActivities = [];
    public array $activities = [];
    public int $verenigingId;
    public float $gewerkteUren;

    public bool $betaalt = false;

    public bool $isGoedGekeurd = false;

    public function __construct(int $gebruiker_id, int $rol_id, array $plannedModels, int $verenigingId, array $defaultActivities, array $oldActivities)
    {
        $this->gebruiker_id = $gebruiker_id;
        $this->rol_id = $rol_id;
        $this->defaultActivities = $defaultActivities;
        $this->oldActivities = $oldActivities;

        foreach ($plannedModels as $plannedModel) {
            if (isset($plannedModel['checked'])) {
                $planned = new PlanningModel();
                $planned->setActiviteitEventTijdId($plannedModel['checked']);
                $planned->setBeginTijd($plannedModel['startTime']);
                $planned->setEindTijd($plannedModel['endTime']);
                $this->planningModels[] = $planned;
            }
        }

        $this->verenigingId = $verenigingId;
    }

    public function setActivities(array $activities)
    {
        $this->activities = $activities;
    }

    public static function removeOldPlannedModels(array $oldActivities)
    {
        $idsToDelete = [];

        foreach ($oldActivities as $activity) {
            $idsToDelete[] = $activity->getPlannedID();
        }

        if (empty($idsToDelete)) {
            return true;
        }

        $mysql = Conn::getInstance();
        $db = $mysql->getPDO();

        $placeholders = implode(',', array_fill(0, count($idsToDelete), '?'));
        $sql = "DELETE FROM planning WHERE id IN ($placeholders)";

        $stmt = $db->prepare($sql);

        if ($stmt->execute($idsToDelete)) {
            return "Successfully removed planning!";
        }

        return "removed from `planning` table failed!";
    }

    public function validate()
    {
        // Controleer eerst of de gekozen rol bij de gebruiker hoort.
        $roles = RolModel::getRolesByUserId($this->gebruiker_id);
        $hasRole = false;

        foreach ($roles as $role) {
            if ((int) $role->getID() === $this->rol_id) {
                $hasRole = true;
                break;
            }
        }

        if (!$hasRole) {
            return false;
        }

        // Zet tijden om naar minuten. Dit voorkomt problemen door
        // verschillen in notatie zoals 09:00 en 09:00:00.
        $toMinutes = static function (?string $time): ?int {
            if ($time === null || trim($time) === '') {
                return null;
            }

            $parts = explode(':', trim($time));

            if (count($parts) < 2 ||
                !is_numeric($parts[0]) ||
                !is_numeric($parts[1])) {
                return null;
            }

            return ((int) $parts[0] * 60) + (int) $parts[1];
        };

        foreach ($this->planningModels as $plannedModel) {
            $matchingActivity = null;

            foreach ($this->defaultActivities as $default) {
                if ((int) $plannedModel->getID() === (int) $default->getID()) {
                    $matchingActivity = $default;
                    break;
                }
            }

            // Een aangevinkte activiteit moet daadwerkelijk bestaan.
            if ($matchingActivity === null) {
                return false;
            }

            $activityStart = $toMinutes($matchingActivity->getBeginTijd());
            $activityEnd = $toMinutes($matchingActivity->getEindTijd());
            $plannedStart = $toMinutes($plannedModel->getBeginTijd());
            $plannedEnd = $toMinutes($plannedModel->getEindTijd());

            if ($activityStart === null || $activityEnd === null ||
                $plannedStart === null || $plannedEnd === null) {
                return false;
            }

            // Ondersteun ook activiteiten die over middernacht lopen.
            if ($activityEnd < $activityStart) {
                $activityEnd += 24 * 60;
            }

            if ($plannedStart < $activityStart) {
                $plannedStart += 24 * 60;
            }

            if ($plannedEnd < $activityStart) {
                $plannedEnd += 24 * 60;
            }

            // De ingeplande periode moet volledig binnen de activiteit vallen.
            if ($plannedStart < $activityStart ||
                $plannedEnd > $activityEnd ||
                $plannedEnd <= $plannedStart) {
                return false;
            }
        }

        // Verwijder oude inschrijvingen pas nadat alle controles zijn geslaagd.
        self::removeOldPlannedModels($this->oldActivities);

        return true;
    }

    public static function sendPlanning(PlanningsModel $planning)
    {
        if (empty($planning->planningModels)) {
            return true;
        }

        $mysql = Conn::getInstance();
        $pdo = $mysql->getPDO();

        $sql = "INSERT INTO planning (gebruiker_id, activiteit_event_tijd_id, begin_tijd, eind_tijd, vereniging_id, rol_id) VALUES ";

        $placeholders = [];
        $params = [];

        foreach ($planning->planningModels as $index => $planningModel) {
            $placeholders[] = "(:gebruiker_id{$index}, :activiteit_event_tijd_id{$index}, :beginTijd{$index}, :eindTijd{$index}, :vereniging_ID{$index}, :rol_ID{$index})";

            $params[":gebruiker_id{$index}"] = $planning->gebruiker_id;
            $params[":activiteit_event_tijd_id{$index}"] = $planningModel->activiteit_event_tijd_id;
            $params[":beginTijd{$index}"] = $planningModel->beginTijd;
            $params[":eindTijd{$index}"] = $planningModel->eindTijd;
            $params[":vereniging_ID{$index}"] = $planning->verenigingId;
            $params[":rol_ID{$index}"] = $planning->rol_id;
        }

        $sql .= implode(", ", $placeholders);

        $stmt = $pdo->prepare($sql);

        if ($stmt->execute($params)) {
            return "Successfully added planning!";
        }

        return "Insertion into `planning` table failed!";
    }

    public static function getPlanning($eventID)
    {
        $mysql = Conn::getInstance();
        $pdo = $mysql->getPDO();

        $sql = "SELECT et.datum         as eventDatum,
                       e.naam           as eventNaam,
                       et.begin_tijd    as eventBeginTijd,
                       et.eind_tijd     as eventEindTijd,
                       a.naam           as activiteitNaam,
                       aet.begin_tijd   as activiteitBeginTijd,
                       aet.eind_tijd    as activiteitEindTijd,
                       p.begin_tijd     as planningBeginTijd,
                       p.eind_tijd      as planningEindTijd,
                       g.voornaam,
                       g.achternaam,
                       g.telefoon,
                       v.naam           as verenigingNaam,
                       p.is_betaald,
                       p.goedgekeurd
                FROM `planning` p
                JOIN gebruiker g on g.id = p.gebruiker_id
                JOIN vereniging v on v.id = p.vereniging_id
                JOIN activiteit_event_tijd aet on aet.id = p.activiteit_event_tijd_id
                JOIN `event_tijd` et on et.id = aet.event_tijd_id
                JOIN activiteit a on a.id = aet.activiteit_id
                JOIN `event` e on e.id = et.event_id
                AND e.id = :eventid
                ORDER by et.datum, et.begin_tijd, aet.begin_tijd, p.begin_tijd
                ";

        $stmt = $pdo->prepare($sql);

        if (!$stmt->execute(['eventid' => $eventID])) {
            die('Query failed: ' . implode(' ', $stmt->errorInfo()));
        }

        $planned = [];

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $event = new EventModel();
            $event->setEventName($row['eventNaam']);
            $event->addEventTimeSlot($row['eventDatum'], $row['eventBeginTijd'], $row['eventEindTijd']);
            
            $activity = new ActivityModel($row['activiteitNaam'], $row['activiteitBeginTijd'], $row['activiteitEindTijd']);
            $activity->setNaam($row['activiteitNaam']);
            $activity->setBeginTijd($row['activiteitBeginTijd']);
            $activity->setEindTijd($row['activiteitEindTijd']);

            $user = new UserModel([]);
            $user->setVoornaam($row['voornaam']);
            $user->setAchternaam($row['achternaam']);
            $user->setTelefoon($row['telefoon']);
            $user->setOrganisations([$row['verenigingNaam']]);

            $plan = new PlanningModel();
            $plan->setActivity($activity);
            $plan->setUser($user);
            $plan->setEvent($event);
            $plan->setBeginTijd($row['planningBeginTijd']);
            $plan->setEindTijd($row['planningEindTijd']);
            $plan->setBetaalt($row['is_betaald']);
            $plan->setIsGoedGekeurd($row['goedgekeurd']);

            $planned[] = $plan;
        }

        return $planned;
    }
}

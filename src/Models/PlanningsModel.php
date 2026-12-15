<?php

namespace App\Models;

use App\Conn;
use PDO;

class PlanningsModel extends DBModel
{
    public int $gebruiker_id;
    public array $planningModels = [];
    public array $defaultActivities = [];
    public array $oldActivities = [];
    public array $activities = [];
    public ?int $verenigingId = null;
    public float $gewerkteUren;

    public bool $betaalt = false;

    public bool $isGoedGekeurd = false;

    /**
     * @param array $plannedModels     De geposte activiteiten: [id => ['checked' => id, 'startTime' => .., 'endTime' => ..]]
     * @param array $defaultActivities Alle activiteiten van het event (voor de controle van de tijden)
     * @param array $oldActivities     De huidige inschrijvingen van de gebruiker (worden vervangen)
     */
    public function __construct(int $gebruiker_id, array $plannedModels, ?int $verenigingId, array $defaultActivities, array $oldActivities)
    {
        $this->gebruiker_id = $gebruiker_id;
        $this->verenigingId = $verenigingId;
        $this->defaultActivities = $defaultActivities;
        $this->oldActivities = $oldActivities;

        foreach ($plannedModels as $plannedModel) {
            if (isset($plannedModel['checked'])) {
                $planned = new PlanningModel();
                $planned->setActiviteitEventTijdId($plannedModel['checked']);
                $planned->setBeginTijd((string) ($plannedModel['startTime'] ?? ''));
                $planned->setEindTijd((string) ($plannedModel['endTime'] ?? ''));
                $this->planningModels[] = $planned;
            }
        }
    }

    public function setActivities(array $activities)
    {
        $this->activities = $activities;
    }

    /** Zet een tijd als 09:00 of 09:00:00 om naar het databaseformaat H:i:s. */
    private static function normaliseerTijd(string $tijd): string
    {
        return date('H:i:s', strtotime($tijd));
    }

    /**
     * Controleert alleen of de gekozen tijden kloppen. Verandert niets in de database.
     */
    public function validate(): bool
    {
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

        return true;
    }

    /**
     * Vervangt de oude inschrijvingen van de gebruiker door de nieuwe, in één transactie:
     * lukt het opslaan niet, dan blijven de oude inschrijvingen gewoon staan.
     */
    public static function savePlanning(PlanningsModel $planning): bool
    {
        $db = Conn::getPDO();

        try {
            $db->beginTransaction();
            self::removeOldPlannedModels($db, $planning->oldActivities);
            self::insertPlanning($db, $planning);
            $db->commit();
            return true;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log('Inschrijving opslaan mislukt: ' . $e->getMessage());
            return false;
        }
    }

    private static function removeOldPlannedModels(PDO $db, array $oldActivities): void
    {
        $idsToDelete = [];

        foreach ($oldActivities as $activity) {
            if ($activity->getPlannedID() !== null) {
                $idsToDelete[] = $activity->getPlannedID();
            }
        }

        if (empty($idsToDelete)) {
            return;
        }

        $placeholders = implode(',', array_fill(0, count($idsToDelete), '?'));
        $stmt = $db->prepare("DELETE FROM planning WHERE id IN ($placeholders)");
        $stmt->execute($idsToDelete);
    }

    private static function insertPlanning(PDO $db, PlanningsModel $planning): void
    {
        if (empty($planning->planningModels)) {
            return;
        }

        $sql = "INSERT INTO planning (gebruiker_id, activiteit_event_tijd_id, begin_tijd, eind_tijd, vereniging_id) VALUES ";

        $placeholders = [];
        $params = [];

        foreach ($planning->planningModels as $index => $planningModel) {
            $placeholders[] = "(:gebruiker_id{$index}, :activiteit_event_tijd_id{$index}, :beginTijd{$index}, :eindTijd{$index}, :vereniging_ID{$index})";

            $params[":gebruiker_id{$index}"] = $planning->gebruiker_id;
            $params[":activiteit_event_tijd_id{$index}"] = $planningModel->activiteit_event_tijd_id;
            $params[":beginTijd{$index}"] = self::normaliseerTijd($planningModel->beginTijd);
            $params[":eindTijd{$index}"] = self::normaliseerTijd($planningModel->eindTijd);
            $params[":vereniging_ID{$index}"] = $planning->verenigingId;
        }

        $stmt = $db->prepare($sql . implode(", ", $placeholders));
        $stmt->execute($params);
    }

    public static function getPlanning($activiteitID)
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
                LEFT JOIN vereniging v on v.id = p.vereniging_id
                JOIN activiteit_event_tijd aet on aet.id = p.activiteit_event_tijd_id
                JOIN `event_tijd` et on et.id = aet.event_tijd_id
                JOIN activiteit a on a.id = aet.activiteit_id
                JOIN `event` e on e.id = et.event_id
                WHERE a.id = :activiteitid
                ORDER by et.datum, et.begin_tijd, aet.begin_tijd, p.begin_tijd
                ";

        $stmt = $pdo->prepare($sql);

        if (!$stmt->execute(['activiteitid' => $activiteitID])) {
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

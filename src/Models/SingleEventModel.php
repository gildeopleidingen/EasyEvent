<?php

namespace App\Models;

use App\Conn;
use PDO;

class SingleEventModel extends DBModel
{
    public $message;
    public $gebruikerID;

    public $event;
    public $activities;
    public $organisations;
    public $active_roles;

    public function __construct()
    {
    }

    public function setMessage(string $message)
    {
        $this->message = $message;
    }

    public function setGebruikerId(int $gebruikerID)
    {
        $this->gebruikerID = $gebruikerID;
    }

    public function setEvent(EventModel $event)
    {
        $this->event = $event;
    }

    public function setActivities(array $activities)
    {
        $this->activities = $activities;
    }

    public function setOrganisations(array $organisations)
    {
        $this->organisations = $organisations;
    }

    public function setRoles(array $active_roles)
    {
        $this->active_roles = $active_roles;
    }

    public static function getOrganisations()
    {
        $mysql = Conn::getInstance();
        $db = $mysql->getPDO();

        $sql = "SELECT * FROM vereniging";
        $stmt = $db->prepare($sql);

        if (!$stmt->execute()) {
            die('Query failed: ' . implode(' ', $stmt->errorInfo()));
        }

        $organisations = [];

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $organisation = new OrganisationModel($row['id'], $row['naam']);
            $organisations[] = $organisation;
        }

        return $organisations;
    }

    public static function getActivitiesByEventId(int $id)
    {
        $mysql = Conn::getInstance();
        $db = $mysql->getPDO();

        $sql = "SELECT aet.id AS activiteit_event_tijd_id,
                       aet.event_tijd_id AS event_tijd_id,
                       aet.begin_tijd AS begin_tijd,
                       aet.eind_tijd AS eind_tijd,
                       a.id AS activiteit_id,
                       a.naam AS activiteit_naam
                FROM activiteit_event_tijd AS aet
                INNER JOIN event_tijd AS et ON aet.event_tijd_id = et.id
                INNER JOIN activiteit AS a ON aet.activiteit_id = a.id
                WHERE et.event_id = :eventid";

        $stmt = $db->prepare($sql);

        if (!$stmt->execute(['eventid' => $id])) {
            throw new \RuntimeException('Activiteiten konden niet worden opgehaald.');
        }

        $activities = [];

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $activity = new ActivityModel(
                $row['activiteit_naam'],
                $row['begin_tijd'],
                $row['eind_tijd']
            );

            $activity->setActiviteitEventTijdId((int) $row['activiteit_event_tijd_id']);
            $activity->setActiviteitId((int) $row['activiteit_id']);
            $activity->setEventTijdId((int) $row['event_tijd_id']);

            $activities[] = $activity;
        }

        return $activities;
    }


public static function getPlanningByEventIdAndUserId(int $id, int $gebruiker_id)
{
    $mysql = Conn::getInstance();
    $db = $mysql->getPDO();

    $sql = "SELECT
                aet.id AS aet_id,
                aet.event_tijd_id AS et_id,
                p.begin_tijd AS begin_tijd,
                p.eind_tijd AS eind_tijd,
                a.id AS Activiteit_ID,
                a.naam AS naam,
                p.id AS Planning_ID,
                p.gebruiker_id,
                p.vereniging_id
            FROM activiteit_event_tijd AS aet
            INNER JOIN event_tijd AS et
                ON aet.event_tijd_id = et.id
            INNER JOIN activiteit AS a
                ON aet.activiteit_id = a.id
            INNER JOIN planning AS p
                ON aet.id = p.activiteit_event_tijd_id
            WHERE et.event_id = :eventid
            AND p.gebruiker_id = :userid";

    $stmt = $db->prepare($sql);
    $stmt->execute([
        'eventid' => $id,
        'userid' => $gebruiker_id
    ]);

    $activities = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $activity = new ActivityModel($row['naam'], $row['begin_tijd'], $row['eind_tijd']);
        $activity->setActiviteitEventTijdId($row['aet_id']);
        $activity->setActiviteitId($row['Activiteit_ID']);
        $activity->setEventTijdId($row['et_id']);
        $activity->setNaam($row['naam']);
        $activity->setBeginTijd($row['begin_tijd']);
        $activity->setEindTijd($row['eind_tijd']);
        $activity->setGebruikerID($row['gebruiker_id']);
        $activity->setOrganisationID($row['vereniging_id']);
        $activity->setRolID(null);
        $activity->setPlannedID($row['Planning_ID']);

        $activities[] = $activity;
    }

    return $activities;
}



public static function getActivitiesByEventIdAndUserId(int $id, int $gebruiker_id)
{
    $mysql = Conn::getInstance();
    $db = $mysql->getPDO();

    $sql = "SELECT
                aet.id AS activiteit_event_tijd_id,
                aet.event_tijd_id,
                aet.activiteit_id,
                aet.begin_tijd AS activiteit_begin_tijd,
                aet.eind_tijd AS activiteit_eind_tijd,
                a.naam,
                p.activiteit_event_tijd_id AS planning_id,
                p.gebruiker_id,
                p.vereniging_id,
                p.begin_tijd AS planning_begin_tijd,
                p.eind_tijd AS planning_eind_tijd
            FROM activiteit_event_tijd AS aet
            INNER JOIN event_tijd AS et
                ON aet.event_tijd_id = et.id
            INNER JOIN activiteit AS a
                ON aet.activiteit_id = a.id
            LEFT JOIN planning AS p
                ON p.activiteit_event_tijd_id = aet.id
                AND p.gebruiker_id = :userid
            WHERE et.event_id = :eventid";

    $stmt = $db->prepare($sql);
    $stmt->execute([
        'eventid' => $id,
        'userid' => $gebruiker_id
    ]);

    $activities = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $beginTijd = $row['planning_begin_tijd'] ?? $row['activiteit_begin_tijd'];
        $eindTijd = $row['planning_eind_tijd'] ?? $row['activiteit_eind_tijd'];

        $activity = new ActivityModel(
            $row['naam'],
            $beginTijd,
            $eindTijd
        );

        $activity->setActiviteitEventTijdId((int) $row['activiteit_event_tijd_id']);
        $activity->setActiviteitId((int) $row['activiteit_id']);
        $activity->setEventTijdId((int) $row['event_tijd_id']);
        $activity->setGebruikerID(
            $row['gebruiker_id'] !== null ? (int) $row['gebruiker_id'] : null
        );
        $activity->setOrganisationID(
            $row['vereniging_id'] !== null ? (int) $row['vereniging_id'] : null
        );
        $activity->setRolID(null);
        $activity->setPlannedID(
            $row['planning_id'] !== null ? (int) $row['planning_id'] : null
        );

        $activities[] = $activity;
    }

    return $activities;
}


    
public static function getEventById(int $id)
{
    $mysql = Conn::getInstance();
    $db = $mysql->getPDO();

    $sql = "SELECT
                e.id AS eventID,
                e.naam AS eventName,
                e.beschrijving AS eventInfo,
                e.hoofd_event AS hoofdEventID,
                e.organisator_id AS organisator,
                et.datum AS eventDate,
                et.begin_tijd AS startTime,
                et.eind_tijd AS endTime,
                et.land AS Land,
                et.plaatsnaam AS Plaats,
                et.straatnaam AS Straatnaam,
                et.huisnummer AS Huisnummer,
                et.postcode AS Postcode
            FROM `event` AS e
            LEFT JOIN event_tijd AS et ON e.id = et.event_id
            WHERE e.id = :eventid
            LIMIT 1";

    $stmt = $db->prepare($sql);

    if (!$stmt->execute(['eventid' => $id])) {
        throw new \RuntimeException('Event kon niet worden opgehaald.');
    }

    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        return null;
    }

    $eventTimes = [];

    if ($row['eventDate'] !== null) {
        $eventTimes[] = [
            'date' => $row['eventDate'],
            'startTime' => $row['startTime'],
            'endTime' => $row['endTime']
        ];
    }

    $event = new EventModel(
        (int) ($row['organisator'] ?? 0),
        $row['eventName'] ?? '',
        $row['eventInfo'] ?? '',
        $row['Land'] ?? '',
        $row['Plaats'] ?? '',
        $row['Straatnaam'] ?? '',
        $row['Huisnummer'] ?? '',
        $row['Postcode'] ?? '',
        [],
        $eventTimes
    );

    $event->eventID = (int) $row['eventID'];
    $event->hoofdEventID = $row['hoofdEventID'];

    return $event;
}

}

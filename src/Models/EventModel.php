<?php

namespace App\Models;

use App\Conn;
use PDO;

class EventModel
{
    public int $eventID;
    public string $eventName;
    public string $eventInfo;
    public int $eventOrganizer;
    public $eventSector = [];
    public $eventTimes = [];   //[[dates, startTimes,endTimes],[dates, startTimes,endTimes]]
    public $eventSectorInfo = []; //[[sectorName,sectorStarttime,sectorEndTime,Vrijwilligers],[sectorName,sectorStarttime,sectorEndTime,Vrijwilligers]]
    public $images = [];  //[[imageName,imageDescription],[imageName,imageDescription]]
    public $hoofdEventID;
    public bool $isIngeschreven = false; // inschrijf voor gebruiker
    // Locatie (wordt per event_tijd opgeslagen)
    public $land;
    public $plaats;
    public $straatnaam;
    public $huisnummer;
    public $postcode;

    public function __construct(
        ?int $eventOrganizer = null,
        ?string $eventName = null,
        ?string $eventInfo = null,
        ?string $land = null,
        ?string $plaats = null,
        ?string $straatnaam = null,
        ?string $huisnummer = null,
        ?string $postcode = null,
        array $sector = [],
        array $eventTimes = []
    ) {
        // Zonder argumenten (bijv. in EventsModel) worden de setters gebruikt.
        if ($eventOrganizer !== null) { $this->eventOrganizer = $eventOrganizer; }
        if ($eventName !== null) { $this->eventName = $eventName; }
        if ($eventInfo !== null) { $this->eventInfo = $eventInfo; }
        $this->land = $land;
        $this->plaats = $plaats;
        $this->straatnaam = $straatnaam;
        $this->huisnummer = $huisnummer;
        $this->postcode = $postcode;
        $this->eventSector = array_map('intval', $sector);
        $this->eventTimes = $eventTimes;
    }

    ///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    // Setters
    ///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    public function setEventName(string $eventName){
        $this->eventName = $eventName;
    }
    public function setEventInfo(string $eventInfo){
        $this->eventInfo = $eventInfo;
    }
    public function setEventDescription(string $eventDescription){
        $this->eventDescription = $eventDescription;
    }
    public function setEventLocation(string $eventLocation){
        $this->eventLocation = $eventLocation;
    }
    public function setEventSector(?string $Sector){
        if ($Sector === null || $Sector === '') {
            $this->eventSector = [];
            return;
        }
        $this->eventSector[] =  array_map('intval', explode(',', $Sector));
    }
    public function setEventOrganizer(int $eventOrganizer){
        $this->eventOrganizer = $eventOrganizer;
    }
    public function setEventTimes(array $eventTimes) {
        $this->eventTimes = $eventTimes;
    }
    public function setHoofdEventID(int $hoofdEventID){
        $this->hoofdEventID = $hoofdEventID;
    }
    public function setEventID(string $eventID){
        $this->eventID = $eventID;
    }

    ///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    // Adders
    ///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    public function addEventTime(EventTijdModel $eventTijd){
        if (!empty($timeSlot) 
            && isset($timeSlot['dates'], $timeSlot['BeginTijd'], $timeSlot['EindTijd']) 
            && $timeSlot['dates'] !== '' && $timeSlot['BeginTijd'] !== '' && $timeSlot['EindTijd'] !== '') 
            {
            $this->eventTimes[] = $timeSlot;
        }
    }
    
    ///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    // Getters
    ///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    public function getEventID(){
        return $this->eventID;
    }
    public function getEventName(){
        return $this->eventName;
    }
    public function getEventInfo(){
        return $this->eventInfo;
    }
    public function getEventSector(){
        return $this->eventSector;
    }
    public function getEventSectorAsString(){
        return implode(',', array_map('intval', $this->eventSector));
    }
    public function getEventOrganizer(){
        return $this->eventOrganizer;
    }
    public function getEventTimes(){ 
        return $this->eventTimes;
    }
    /** Unieke datums (YYYY-MM-DD) van alle dagen van dit event, oplopend. */
    public function getEventDates(): array {
        $datums = [];
        foreach ($this->eventTimes as $tijd) {
            $datum = substr((string)($tijd['date'] ?? ''), 0, 10);
            if ($datum !== '') {
                $datums[$datum] = true;
            }
        }
        $datums = array_keys($datums);
        sort($datums);
        return $datums;
    }
    public function getHoofdEventID(){
        return $this->hoofdEventID;
    }
    public function getIngeschreven(){
        return $this->isIngeschreven;
    }

    ///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    // functions
    ///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    public static function hasRole(array $activities, RolModel $rol)
    {
        foreach($activities as $activity)
        {
            if ($activity->hasRole() && $rol->getID() == $activity->getRolID())
            {
                return true;
            }
        }
        
        return false;
    }

    public static function hasOrganisation(array $activities, OrganisationModel $organisation)
    {
        foreach($activities as $activity)
        {
            if ($activity->hasOrganisation() && $organisation->getID() == $activity->getOrganisationID())
            {
                return true;
            }
        }
        return false;
    }

    public function validateModel() {
        //event
        $title = $this->getEventName();
        $description = $this->getEventInfo();
        $dates = $this->getEventTimes(); 
        $location = "";

        // geen post gebruik eigenschappen van de class
        if (isset($_POST['title']) && isset($_POST['description']) && isset($_POST['date']) && isset($_POST['location'])) {
            // checks for invalid input for title
            if (preg_match("/[éèêüåäöçñØ,.\-\':;!?\/\\\[\]()&@*#+\-=£€\$¥|~]/u",$_POST['title'])) {
                $title = htmlspecialchars($_POST['title']);
            }
            // checks for invalid input for description
            if (preg_match("/[éèêüåäöçñØ,.\-\':;!?\/\\\[\]()&@*#+\-=£€\$¥|~]/u",$_POST['description'])) {
                $description = htmlspecialchars($_POST['description']);
            }
            // checks for invalid input for placename
            if (isset($_POST['Placename[]']) && preg_match("/[éèêüåäöçñØ,.\-\'&\s]/u",$_POST['Placename[]'])) {
                $location = htmlspecialchars($_POST['Placename']);
            }
            if (isset($_POST['date[]']) && isset($_POST['begin-time[]']) && isset($_POST['end-time[]'])) {
                
            }
            if (isset($_POST['Country']) && $_POST['Country'] == "Netherland") {
                if (isset($_POST['Address']) && !preg_match("/^\d{4}\s[A-Z]{2}$/", $_POST['Address'])) {
                    $errors[] = "De postcode moet bestaan uit 4 cijfers, een spatie, en 2 hoofdletters.";
                }
            } else if (isset($_POST['Country']) && $_POST['Country'] == "België"){
                if (isset($_POST['Address']) && !preg_match("/^\d{4}$/", $_POST['Address'])) {
                    $errors[] = "De postcode moet bestaan uit 4 cijfers";
                }
            } else if (isset($_POST['Country']) && $_POST['Country'] == "Duitsland"){
                if (isset($_POST['Address']) && !preg_match("/^\d{5}$/", $_POST['Address'])) {
                    $errors[] = "De postcode moet bestaan uit 5 cijfers";
                }
            } else if (isset($_POST['Country']) && $_POST['Country'] == "Luxemburg"){
                if (isset($_POST['Address']) && !preg_match("/^\d{4}$/", $_POST['Address'])) {
                    $errors[] = "De postcode moet bestaan uit 4 cijfers";
                }
            }
            if (!$title && !$description && !$location && !$date) {
                $event = new EventModel();
                $event->setEventName($title);
                $event->setEventDescription($description);
                $event->setEventLocation($location);
            }
        } 

        if (isset($_POST["activityName1"]) && isset($_POST["activityTime1"]) && isset($_POST["activityPeople1"])){
            if (preg_match("/[éèêüåäöçñØ,.\-\':;!?\/\\\[\]()&@*#+\-=£€\$¥|~]/u",$_POST['activityTitle'])) {
                $description = htmlspecialchars($_POST['activityTitle']);
            }
            if (isset($_POST['activityTime1[]'])) {
                 $date[] = $_POST['date[]'];    
            }
            if (isset($POST['activityPeople1'])){
                $activityPeople = htmlspecialchars($_POST['activityPeople1']);
            }
        } 
        if (!empty($errors)) {
            return $errors;
        }
        return [];
    }
    
    public static function sendEvent(EventModel $event)
    {
        $mysql = Conn::getInstance();
        $db = $mysql->getPDO();
        
        // SQL to insert event data into the `event` table, now including `hoofdEvent`
        $sqlEvent = "INSERT INTO event (naam, beschrijving, organisator_id) VALUES (:eventName, :eventInfo, :eventOrganisator)";

        // Prepare and execute the query for the `event` table
        $stmtEvent = $db->prepare($sqlEvent);
        $stmtEvent->bindParam(':eventName', $event->eventName);
        $stmtEvent->bindParam(':eventInfo', $event->eventInfo);
        $stmtEvent->bindParam(':eventOrganisator', $event->eventOrganizer);

        // Event, tijden en sectoren samen opslaan: lukt één deel niet, dan wordt niets opgeslagen.
        $db->beginTransaction();
        try {
            $stmtEvent->execute();
            // Retrieve the last inserted ID for the event
            $event->eventID = (int)$db->lastInsertId();

            // Insert each time slot into the `event_tijd` table
            $sqlEventTime = "INSERT INTO `event_tijd`
                             (event_id, land, plaatsnaam, straatnaam, huisnummer, postcode, datum, begin_tijd, eind_tijd)
                             VALUES (:eventID, :Land, :Plaats, :Straatnaam, :Huisnummer, :Postcode, :date, :BeginTijd, :EindTijd)";
            $stmtEventTime = $db->prepare($sqlEventTime);

            foreach ($event->getEventTimes() as $slot) {
                $stmtEventTime->execute([
                    ':eventID' => $event->eventID,
                    ':Land' => $event->land,
                    ':Plaats' => $event->plaats,
                    ':Straatnaam' => $event->straatnaam,
                    ':Huisnummer' => $event->huisnummer,
                    ':Postcode' => $event->postcode,
                    ':date' => $slot['date'],
                    ':BeginTijd' => $slot['BeginTime'],
                    ':EindTijd' => $slot['EndTime']
                ]);
            }

            $sqlSector = "INSERT INTO sector_event
                          (event_id, sector_id)
                          VALUES (:EventID, :SectorID)";
            $stmtSector = $db->prepare($sqlSector);

            foreach ($event->eventSector as $sectorId) {
                $stmtSector->execute([
                    ':EventID' => $event->eventID,
                    ':SectorID' => $sectorId
                ]);
            }

            $db->commit();
            return true;
        } catch (\PDOException $e) {
            $db->rollBack();
            error_log("Event insertion failed: " . $e->getMessage());
            return false;
        }
    }
}


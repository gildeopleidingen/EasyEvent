<?php

namespace App\Models;

use App\Conn;
use PDO;

class EventEditModel extends DBModel
{
    public $event;

    public static function getEventByID($eventID) {
        if (!is_numeric($eventID)) {
            die('Invalid event ID.');
        }
        
        $mysql = Conn::getInstance();
        $db = $mysql->getPDO();
            
        $query = "SELECT * FROM `event` WHERE `ID` = :eventID";
        $sqlstmt = $db->prepare($query);
        $sqlstmt->bindParam(':eventID', $eventID, PDO::PARAM_INT);

        if (!$sqlstmt->execute()) {
            die('Query failed: ' . implode(' ', $sqlstmt->errorInfo()));
        }
        
        return $sqlstmt->fetch(PDO::FETCH_ASSOC);
    }

    public static function updateEvent($eventID, $eventName, $eventInfo) {
        if (!is_numeric($eventID)) {
            return false;
        }

        $mysql = Conn::getInstance();
        $db = $mysql->getPDO();

        $query = 'UPDATE `event` SET `naam` = :eventName, `beschrijving` = :eventInfo WHERE `id` = :eventID';
        $sqlstmt = $db->prepare($query);
        $sqlstmt->bindParam(':eventName', $eventName);
        $sqlstmt->bindParam(':eventInfo', $eventInfo);
        $sqlstmt->bindValue(':eventID', (int)$eventID, PDO::PARAM_INT);

        return $sqlstmt->execute();
    }

    public static function getSectoren($eventID) {
        $db = Conn::getPDO();
        $stmt = $db->prepare("SELECT sector_id FROM sector_event WHERE event_id = ?");
        $stmt->execute([$eventID]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public static function getTijden($eventID) {
        $db = Conn::getPDO();
        $stmt = $db->prepare("SELECT * FROM event_tijd WHERE event_id = ? ORDER BY datum");
        $stmt->execute([$eventID]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function updateSectoren($eventID, $sectoren) {
        $db = Conn::getPDO();
        $db->prepare("DELETE FROM sector_event WHERE event_id = ?")->execute([$eventID]);

        $stmt = $db->prepare("INSERT INTO sector_event (event_id, sector_id) VALUES (?, ?)");
        foreach ($sectoren as $sectorID) {
            $stmt->execute([$eventID, $sectorID]);
        }
    }

    public static function updateTijden($eventID, $land, $plaats, $straat, $huisnummer, $postcode, $ids, $datums, $beginTijden, $eindTijden) {
        $db = Conn::getPDO();
        $update = $db->prepare("UPDATE event_tijd SET land = ?, plaatsnaam = ?, straatnaam = ?, huisnummer = ?, postcode = ?, datum = ?, begin_tijd = ?, eind_tijd = ? WHERE id = ? AND event_id = ?");
        $insert = $db->prepare("INSERT INTO event_tijd (land, plaatsnaam, straatnaam, huisnummer, postcode, datum, begin_tijd, eind_tijd, event_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

        foreach ($datums as $i => $datum) {
            $waardes = [$land, $plaats, $straat, $huisnummer, $postcode, $datum, $beginTijden[$i], $eindTijden[$i]];
            if (!empty($ids[$i])) {
                $update->execute([...$waardes, $ids[$i], $eventID]);
            } else {
                $insert->execute([...$waardes, $eventID]);
            }
        }
    }
}
<?php
namespace App\Models;

use App\Models\DBModel;

class InschrijfModel extends DBModel
{
    public function getEventTijden(int $eventId): array
    {
        $stmt = $this->db->prepare("
            SELECT id, datum, begin_tijd, eind_tijd
            FROM event_tijd
            WHERE event_id = :event_id
            ORDER BY datum
        ");
        $stmt->execute([':event_id' => $eventId]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    // Activiteiten van een evenement (alle dagen), geïndexeerd op activiteit_event_tijd.id.
    public function getActiviteiten(int $eventId): array
    {
        $stmt = $this->db->prepare("
            SELECT aet.id, aet.event_tijd_id, et.datum, a.naam, aet.begin_tijd, aet.eind_tijd
            FROM activiteit_event_tijd aet
            INNER JOIN activiteit a ON a.id = aet.activiteit_id
            INNER JOIN event_tijd et ON et.id = aet.event_tijd_id
            WHERE et.event_id = :event_id
            ORDER BY et.datum, aet.begin_tijd
        ");
        $stmt->execute([':event_id' => $eventId]);
        return array_column($stmt->fetchAll(\PDO::FETCH_ASSOC), null, 'id');
    }

    // Speler -> inschrijving, vrijwilliger -> planning (status 'in_afwachting').
    // Geeft een foutmelding terug, of null als het gelukt is.
    public function inschrijven(int $gebruikerId, int $eventId, array $keuzes): ?string
    {
        $activiteiten = $this->getActiviteiten($eventId);
        $stmtSpeler = $this->db->prepare("
            INSERT INTO inschrijving (gebruiker_id, event_tijd_id, activiteit_event_tijd_id)
            VALUES (:gebruiker_id, :event_tijd_id, :aet_id)
        ");
        $stmtVrijwilliger = $this->db->prepare("
            INSERT INTO planning (activiteit_event_tijd_id, gebruiker_id, begin_tijd, eind_tijd)
            VALUES (:aet_id, :gebruiker_id, :begin_tijd, :eind_tijd)
        ");

        $this->db->beginTransaction();
        try {
            $aantal = 0;
            foreach ($keuzes as $aetId => $keuze) {
                $rol = $keuze['rol'] ?? '';
                if ($rol === '') {
                    continue;
                }
                if (!isset($activiteiten[$aetId]) || !in_array($rol, ['speler', 'vrijwilliger'], true)) {
                    throw new \InvalidArgumentException('Ongeldige activiteit of rol gekozen.');
                }
                if ($rol === 'vrijwilliger') {
                    $begin = $keuze['begin_tijd'] ?? '';
                    $eind = $keuze['eind_tijd'] ?? '';
                    if (!preg_match('/^\d{2}:\d{2}$/', $begin) || !preg_match('/^\d{2}:\d{2}$/', $eind) || $begin >= $eind) {
                        throw new \InvalidArgumentException('Vul bij "' . $activiteiten[$aetId]['naam'] . '" een begintijd vóór de eindtijd in.');
                    }
                    $stmtVrijwilliger->execute([':aet_id' => $aetId, ':gebruiker_id' => $gebruikerId, ':begin_tijd' => $begin, ':eind_tijd' => $eind]);
                } else {
                    $stmtSpeler->execute([':gebruiker_id' => $gebruikerId, ':event_tijd_id' => $activiteiten[$aetId]['event_tijd_id'], ':aet_id' => $aetId]);
                }
                $aantal++;
            }
            if ($aantal === 0) {
                throw new \InvalidArgumentException('Kies bij minstens één activiteit een rol.');
            }
            $this->db->commit();
            return null;
        } catch (\InvalidArgumentException $e) {
            $this->db->rollBack();
            return $e->getMessage();
        } catch (\PDOException $e) {
            $this->db->rollBack();
            return $e->getCode() === '23000' ? 'Je bent al ingeschreven voor een van deze activiteiten.' : 'Inschrijven is mislukt.';
        }
    }

    public function uitschrijven(int $gebruikerId, int $eventId): void
    {
        $stmt = $this->db->prepare("
            DELETE i
            FROM inschrijving i
            INNER JOIN event_tijd et ON et.id = i.event_tijd_id
            WHERE i.gebruiker_id = :gebruiker_id
            AND et.event_id = :event_id
        ");
        $stmt->execute([
            ':gebruiker_id' => $gebruikerId,
            ':event_id' => $eventId
        ]);

        $stmt = $this->db->prepare("
            DELETE p
            FROM planning p
            INNER JOIN activiteit_event_tijd aet ON aet.id = p.activiteit_event_tijd_id
            INNER JOIN event_tijd et ON et.id = aet.event_tijd_id
            WHERE p.gebruiker_id = :gebruiker_id
            AND et.event_id = :event_id
        ");
        $stmt->execute([
            ':gebruiker_id' => $gebruikerId,
            ':event_id' => $eventId
        ]);
    }

    public function isIngeschreven(int $gebruikerId, int $eventId): bool
    {
        $stmt = $this->db->prepare("
            SELECT 1
            FROM inschrijving i
            INNER JOIN event_tijd et ON et.id = i.event_tijd_id
            WHERE i.gebruiker_id = :gebruiker_id
            AND et.event_id = :event_id
            UNION
            SELECT 1
            FROM planning p
            INNER JOIN activiteit_event_tijd aet ON aet.id = p.activiteit_event_tijd_id
            INNER JOIN event_tijd et ON et.id = aet.event_tijd_id
            WHERE p.gebruiker_id = :gebruiker_id2
            AND et.event_id = :event_id2
            LIMIT 1
        ");
        $stmt->execute([
            ':gebruiker_id' => $gebruikerId,
            ':event_id' => $eventId,
            ':gebruiker_id2' => $gebruikerId,
            ':event_id2' => $eventId
        ]);
        return (bool)$stmt->fetchColumn();
    }

    public function markeerInschrijvingen(array $events, int $gebruikerId): array
    {
        foreach ($events as $event) {
            $event->isIngeschreven = $this->isIngeschreven($gebruikerId, $event->getEventID());
        }
        return $events;
    }

    // Eigen inschrijvingen per activiteit; status is null bij speler, anders de goedkeuringsstatus.
    public function getMijnInschrijvingen(int $gebruikerId, int $eventId): array
    {
        $stmt = $this->db->prepare("
            SELECT a.naam, et.datum, aet.begin_tijd, NULL AS status,
                   (SELECT COUNT(*) FROM inschrijving x WHERE x.activiteit_event_tijd_id = aet.id)
                 + (SELECT COUNT(*) FROM planning y WHERE y.activiteit_event_tijd_id = aet.id AND y.status <> 'afgekeurd') AS aantal_ingeschreven,
                   aet.aantal_personen
            FROM inschrijving i
            INNER JOIN activiteit_event_tijd aet ON aet.id = i.activiteit_event_tijd_id
            INNER JOIN activiteit a ON a.id = aet.activiteit_id
            INNER JOIN event_tijd et ON et.id = aet.event_tijd_id
            WHERE i.gebruiker_id = :gebruiker_id AND et.event_id = :event_id
            UNION ALL
            SELECT a.naam, et.datum, aet.begin_tijd, p.status,
                   (SELECT COUNT(*) FROM inschrijving x WHERE x.activiteit_event_tijd_id = aet.id)
                 + (SELECT COUNT(*) FROM planning y WHERE y.activiteit_event_tijd_id = aet.id AND y.status <> 'afgekeurd') AS aantal_ingeschreven,
                   aet.aantal_personen
            FROM planning p
            INNER JOIN activiteit_event_tijd aet ON aet.id = p.activiteit_event_tijd_id
            INNER JOIN activiteit a ON a.id = aet.activiteit_id
            INNER JOIN event_tijd et ON et.id = aet.event_tijd_id
            WHERE p.gebruiker_id = :gebruiker_id2 AND et.event_id = :event_id2
            ORDER BY datum, begin_tijd
        ");
        $stmt->execute([
            ':gebruiker_id' => $gebruikerId,
            ':event_id' => $eventId,
            ':gebruiker_id2' => $gebruikerId,
            ':event_id2' => $eventId
        ]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
}

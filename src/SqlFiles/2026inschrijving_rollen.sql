-- Inschrijven per activiteit als Speler of Vrijwilliger (meerdaagse events).
--
-- Spelers      -> tabel `inschrijving`, gekoppeld aan de activiteit (activiteit_event_tijd).
--                 event_tijd_id blijft gevuld, zodat uitschrijven / isIngeschreven blijven werken.
-- Vrijwilligers -> tabel `planning` (begin_tijd / eind_tijd = opgegeven beschikbaarheid)
--                 met een goedkeuringsstatus per activiteit.

-- 1. inschrijving: koppeling met de activiteit.
--    De oude sleutel (gebruiker_id, event_tijd_id) blokkeerde 2 activiteiten op dezelfde dag.
--    Kolom is NULL-baar zodat bestaande inschrijvingen (per dag) behouden blijven.
ALTER TABLE `inschrijving`
  ADD COLUMN `activiteit_event_tijd_id` INT NULL AFTER `event_tijd_id`,
  DROP INDEX `gebruiker_id`,
  ADD UNIQUE KEY `uq_inschrijving_gebruiker_aet` (`gebruiker_id`, `activiteit_event_tijd_id`),
  ADD KEY `idx_inschrijving_aet` (`activiteit_event_tijd_id`),
  ADD CONSTRAINT `fk_inschrijving_aet`
    FOREIGN KEY (`activiteit_event_tijd_id`) REFERENCES `activiteit_event_tijd` (`id`);

-- 2. planning: goedkeuringsstatus voor vrijwilligersaanvragen.
--    `goedgekeurd` (0/1) blijft bestaan en wordt gelijk gehouden met status = 'goedgekeurd'.
ALTER TABLE `planning`
  ADD COLUMN `status` ENUM('in_afwachting', 'goedgekeurd', 'afgekeurd')
    NOT NULL DEFAULT 'in_afwachting' AFTER `goedgekeurd`;

UPDATE `planning` SET `status` = 'goedgekeurd' WHERE `goedgekeurd` = 1;

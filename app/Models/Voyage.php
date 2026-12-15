<?php

final class Voyage
{
    private const STATUSES = ['programme', 'annule', 'termine'];

    public function __construct(private PDO $db)
    {
    }

    public function countFiltered(array $filters): int
    {
        [$where, $parameters] = $this->filterCondition($filters);
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM voyages v' . $where);
        $stmt->execute($parameters);

        return (int) $stmt->fetchColumn();
    }

    public function getFilteredPage(
        array $filters,
        string $sortKey,
        string $direction,
        int $limit,
        int $offset
    ): array {
        $sortColumns = [
            'date_depart' => 'v.date_depart',
            'heure_depart' => 'v.heure_depart',
            'statut' => 'v.statut',
            'prix' => 'v.prix',
        ];
        $sortColumn = $sortColumns[$sortKey] ?? 'v.date_depart';
        $sortDirection = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
        [$where, $parameters] = $this->filterCondition($filters);
        $stmt = $this->db->prepare(
            'SELECT v.id, v.date_depart, v.heure_depart, v.date_depart_effectif, v.prix, v.statut, '
            . 't.duree_estimee_min, depart.nom AS depart_nom, depart.ville AS depart_ville, '
            . 'arrivee.nom AS arrivee_nom, arrivee.ville AS arrivee_ville, '
            . 've.immatriculation, u.nom AS chauffeur_nom, '
            . 'COALESCE(stats.total_reservations, 0) AS total_reservations, '
            . 'COALESCE(stats.validees_payees, 0) AS validees_payees, '
            . 'COALESCE(stats.validees_impayees, 0) AS validees_impayees, '
            . 'COALESCE(stats.montant_encaisse, 0) AS montant_encaisse, '
            . 'COALESCE(stats.reste_a_encaisser, 0) AS reste_a_encaisser '
            . 'FROM voyages v '
            . 'JOIN trajets t ON t.id = v.id_trajet '
            . 'JOIN gares depart ON depart.id = t.gare_depart '
            . 'JOIN gares arrivee ON arrivee.id = t.gare_arrivee '
            . 'JOIN vehicules ve ON ve.id = v.id_vehicule '
            . 'JOIN chauffeurs ch ON ch.id = v.id_chauffeur '
            . 'JOIN utilisateurs u ON u.id = ch.id_utilisateur '
            . 'LEFT JOIN ('
            . 'SELECT r.id_voyage, COUNT(*) AS total_reservations, '
            . "SUM(CASE WHEN r.statut_validation = 'validee' AND r.statut_paiement = 'payee' THEN 1 ELSE 0 END) AS validees_payees, "
            . "SUM(CASE WHEN r.statut_validation = 'validee' AND r.statut_paiement = 'impayee' THEN 1 ELSE 0 END) AS validees_impayees, "
            . "SUM(CASE WHEN r.statut_paiement = 'payee' THEN COALESCE(p.montant_paye, 0) ELSE 0 END) AS montant_encaisse, "
            . "SUM(CASE WHEN r.statut_validation = 'validee' AND r.statut_paiement = 'impayee' "
            . 'THEN r.montant_total - COALESCE(p.montant_paye, 0) ELSE 0 END) AS reste_a_encaisser '
            . 'FROM reservations r '
            . 'LEFT JOIN (SELECT id_reservation, SUM(montant) AS montant_paye '
            . "FROM paiements WHERE statut = 'paye' GROUP BY id_reservation) p "
            . 'ON p.id_reservation = r.id '
            . 'GROUP BY r.id_voyage) stats ON stats.id_voyage = v.id'
            . $where
            . ' ORDER BY ' . $sortColumn . ' ' . $sortDirection . ', v.id DESC'
            . ' LIMIT :limit OFFSET :offset'
        );
        foreach ($parameters as $name => $value) {
            $stmt->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, id_trajet, id_vehicule, id_chauffeur, date_depart, heure_depart, '
            . 'date_depart_effectif, prix, statut '
            . 'FROM voyages WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $voyage = $stmt->fetch(PDO::FETCH_ASSOC);

        return $voyage ?: null;
    }

    public function getAvailableForBooking(): array
    {
        Reservation::expireStaleHolds($this->db);
        return $this->db->query(
            'SELECT vv.id, vv.date_depart, vv.heure_depart, vv.prix, vv.ville_depart, '
            . 'vv.gare_depart_nom, vv.ville_arrivee, vv.gare_arrivee_nom, vv.immatriculation, '
            . 'vv.capacite, vv.places_libres, t.duree_estimee_min '
            . 'FROM v_voyages vv JOIN trajets t ON t.id = vv.id_trajet '
            . "WHERE vv.statut = 'programme' AND vv.date_depart_effectif IS NULL AND vv.places_libres > 0 "
            . "AND datetime(vv.date_depart || ' ' || vv.heure_depart) > datetime('now', 'localtime') "
            . 'ORDER BY vv.date_depart, vv.heure_depart'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countPublic(array $filters): int
    {
        Reservation::expireStaleHolds($this->db);
        [$where, $parameters] = $this->publicCondition($filters);
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM v_voyages vv JOIN trajets t ON t.id = vv.id_trajet' . $where);
        $stmt->execute($parameters);
        return (int) $stmt->fetchColumn();
    }

    public function getPublicPage(array $filters, string $sort, string $direction, int $limit, int $offset): array
    {
        Reservation::expireStaleHolds($this->db);
        $columns = ['date' => 'vv.date_depart', 'prix' => 'vv.prix', 'places' => 'vv.places_libres'];
        $column = $columns[$sort] ?? $columns['date'];
        $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
        [$where, $parameters] = $this->publicCondition($filters);
        $stmt = $this->db->prepare(
            'SELECT vv.*, t.duree_estimee_min FROM v_voyages vv JOIN trajets t ON t.id = vv.id_trajet'
            . $where . ' ORDER BY ' . $column . ' ' . $direction . ', vv.heure_depart ASC, vv.id DESC'
            . ' LIMIT :limit OFFSET :offset'
        );
        foreach ($parameters as $name => $value) {
            $stmt->bindValue($name, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPublicById(int $id): ?array
    {
        Reservation::expireStaleHolds($this->db);
        $stmt = $this->db->prepare(
            'SELECT vv.*, t.duree_estimee_min, ve.marque, ve.modele FROM v_voyages vv '
            . 'JOIN trajets t ON t.id = vv.id_trajet JOIN vehicules ve ON ve.id = vv.id_vehicule '
            . "WHERE vv.id = :id AND vv.statut = 'programme' AND vv.date_depart_effectif IS NULL "
            . "AND datetime(vv.date_depart || ' ' || vv.heure_depart) > datetime('now', 'localtime')"
        );
        $stmt->execute(['id' => $id]);
        $voyage = $stmt->fetch(PDO::FETCH_ASSOC);
        return $voyage ?: null;
    }

    private function publicCondition(array $filters): array
    {
        $conditions = [
            "vv.statut = 'programme'",
            'vv.date_depart_effectif IS NULL',
            "datetime(vv.date_depart || ' ' || vv.heure_depart) > datetime('now', 'localtime')",
        ];
        $parameters = [];
        foreach (['depart' => 'vv.ville_depart', 'arrivee' => 'vv.ville_arrivee'] as $key => $column) {
            if (($filters[$key] ?? '') !== '') {
                $conditions[] = $column . ' = :' . $key;
                $parameters[$key] = $filters[$key];
            }
        }
        if (($filters['date'] ?? '') !== '') {
            $conditions[] = 'vv.date_depart = :date';
            $parameters['date'] = $filters['date'];
        }
        return [' WHERE ' . implode(' AND ', $conditions), $parameters];
    }

    public function create(array $values, int $createdBy): string
    {
        return $this->save($values, $createdBy, null);
    }

    public function update(int $id, array $values, int $updatedBy): string
    {
        return $this->save($values, $updatedBy, $id);
    }

    public function cancel(int $id): ?array
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'SELECT statut, date_depart, heure_depart, date_depart_effectif FROM voyages WHERE id = :id'
            );
            $stmt->execute(['id' => $id]);
            $voyage = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$voyage) {
                $this->db->rollBack();
                return 'not_found';
            }
            if ($voyage['statut'] !== 'programme') {
                $this->db->rollBack();
                return 'not_programmed';
            }
            if ($voyage['date_depart_effectif'] !== null) {
                $this->db->rollBack();
                return 'already_departed';
            }
            if (strtotime($voyage['date_depart'] . ' ' . $voyage['heure_depart']) > time()) {
                $this->db->rollBack();
                return 'not_ready';
            }

            $departedAt = date('Y-m-d H:i:s');
            $stmt = $this->db->prepare(
                'UPDATE voyages SET date_depart_effectif = :departed_at '
                . 'WHERE id = :id AND statut = \'programme\' AND date_depart_effectif IS NULL'
            );
            $stmt->execute(['id' => $id]);

            $stmt = $this->db->prepare(
                "UPDATE reservations SET statut = 'annulee', annulee_le = :cancelled_at "
                . "WHERE id_voyage = :id AND statut IN ('en_attente', 'confirmee')"
            );
            $stmt->execute([
                'cancelled_at' => date('Y-m-d H:i:s'),
                'id' => $id,
            ]);
            $reservationCount = $stmt->rowCount();
            $this->db->commit();

            return 'departed';
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    private function save(array $values, ?int $createdBy, ?int $id): string
    {
        $this->db->beginTransaction();
        try {
            $issue = $this->scheduleIssue($values, $id);
            if ($issue !== null) {
                $this->db->rollBack();
                return $issue;
            }

            if ($id === null) {
                $stmt = $this->db->prepare(
                    'INSERT INTO voyages '
                    . '(id_trajet, id_vehicule, id_chauffeur, date_depart, heure_depart, prix, cree_par) '
                    . 'VALUES (:trajet, :vehicule, :chauffeur, :date, :heure, :prix, :created_by)'
                );
                $stmt->execute([
                    'trajet' => $values['id_trajet'],
                    'vehicule' => $values['id_vehicule'],
                    'chauffeur' => $values['id_chauffeur'],
                    'date' => $values['date_depart'],
                    'heure' => $values['heure_depart'],
                    'prix' => $values['prix'],
                    'created_by' => $createdBy,
                ]);
                $this->logAction(
                    (int) $createdBy,
                    'voyage.programme',
                    (int) $this->db->lastInsertId(),
                    $values
                );
            } else {
                $stmt = $this->db->prepare('SELECT * FROM voyages WHERE id = :id');
                $stmt->execute(['id' => $id]);
                $existing = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$existing) {
                    $this->db->rollBack();
                    return 'not_found';
                }
                if ($existing['statut'] !== 'programme' || $existing['date_depart_effectif'] !== null) {
                    $this->db->rollBack();
                    return 'not_editable';
                }
                $stmt = $this->db->prepare(
                    'UPDATE voyages SET id_trajet = :trajet, id_vehicule = :vehicule, '
                    . 'id_chauffeur = :chauffeur, date_depart = :date, heure_depart = :heure, '
                    . 'prix = :prix WHERE id = :id'
                );
                $stmt->execute([
                    'trajet' => $values['id_trajet'],
                    'vehicule' => $values['id_vehicule'],
                    'chauffeur' => $values['id_chauffeur'],
                    'date' => $values['date_depart'],
                    'heure' => $values['heure_depart'],
                    'prix' => $values['prix'],
                    'id' => $id,
                ]);
                $changes = [];
                foreach (['id_trajet', 'id_vehicule', 'id_chauffeur', 'date_depart', 'heure_depart', 'prix'] as $field) {
                    $oldValue = (string) $existing[$field];
                    $newValue = (string) $values[$field];
                    if ($oldValue !== $newValue) {
                        $changes[$field] = ['ancien' => $oldValue, 'nouveau' => $newValue];
                    }
                }
                if ($changes !== []) {
                    $this->logAction((int) $createdBy, 'voyage.modifie', $id, $changes);
                }
            }
            $this->db->commit();

            return 'saved';
        } catch (PDOException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if (str_contains($exception->getMessage(), 'UNIQUE constraint failed: voyages.')) {
                return 'resource_busy';
            }
            throw $exception;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    private function scheduleIssue(array $values, ?int $exceptId): ?string
    {
        $stmt = $this->db->prepare(
            'SELECT t.duree_estimee_min, ve.statut AS vehicule_statut, u.actif AS chauffeur_actif '
            . 'FROM trajets t '
            . 'JOIN vehicules ve ON ve.id = :vehicule_id '
            . 'JOIN chauffeurs ch ON ch.id = :chauffeur_id '
            . 'JOIN utilisateurs u ON u.id = ch.id_utilisateur '
            . 'WHERE t.id = :trajet_id'
        );
        $stmt->execute([
            'vehicule_id' => $values['id_vehicule'],
            'chauffeur_id' => $values['id_chauffeur'],
            'trajet_id' => $values['id_trajet'],
        ]);
        $resources = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$resources) {
            return 'invalid_selection';
        }
        if ($resources['duree_estimee_min'] === null) {
            return 'duration_missing';
        }
        if ($resources['vehicule_statut'] !== 'disponible') {
            return 'vehicle_unavailable';
        }
        if ((int) $resources['chauffeur_actif'] !== 1) {
            return 'driver_unavailable';
        }

        $start = $values['date_depart'] . ' ' . $values['heure_depart'];
        $sql = 'SELECT 1 FROM voyages v '
            . 'JOIN trajets t ON t.id = v.id_trajet '
            . "WHERE v.statut = 'programme' "
            . 'AND (v.id_vehicule = :vehicule_id OR v.id_chauffeur = :chauffeur_id) '
            . "AND datetime(:candidate_start) < datetime(v.date_depart || ' ' || v.heure_depart, "
            . "'+' || t.duree_estimee_min || ' minutes') "
            . "AND datetime(v.date_depart || ' ' || v.heure_depart) < datetime(:candidate_start, "
            . "'+' || :duration || ' minutes')";
        $parameters = [
            'vehicule_id' => $values['id_vehicule'],
            'chauffeur_id' => $values['id_chauffeur'],
            'candidate_start' => $start,
            'duration' => (int) $resources['duree_estimee_min'],
        ];
        if ($exceptId !== null) {
            $sql .= ' AND v.id != :except_id';
            $parameters['except_id'] = $exceptId;
        }
        $stmt = $this->db->prepare($sql . ' LIMIT 1');
        $stmt->execute($parameters);

        return $stmt->fetchColumn() !== false ? 'resource_busy' : null;
    }

    private function filterCondition(array $filters): array
    {
        $conditions = [];
        $parameters = [];
        if (($filters['date'] ?? '') !== '') {
            $conditions[] = 'v.date_depart = :date';
            $parameters['date'] = $filters['date'];
        }
        if (in_array($filters['statut'] ?? '', self::STATUSES, true)) {
            $conditions[] = 'v.statut = :status';
            $parameters['status'] = $filters['statut'];
        }
        if ((int) ($filters['id_trajet'] ?? 0) > 0) {
            $conditions[] = 'v.id_trajet = :trajet_id';
            $parameters['trajet_id'] = (int) $filters['id_trajet'];
        }
        if (($filters['depart'] ?? '') === '1') {
            $conditions[] = "(v.date_depart_effectif IS NOT NULL OR v.statut = 'termine')";
        } elseif (($filters['depart'] ?? '') === '0') {
            $conditions[] = "v.statut = 'programme' AND v.date_depart_effectif IS NULL";
        }

        return [$conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions), $parameters];
    }

    private function logAction(int $userId, string $action, int $voyageId, array $details): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO journal_actions (id_utilisateur, action, entite, id_entite, details) '
            . "VALUES (:user_id, :action, 'voyage', :voyage_id, :details)"
        );
        $stmt->execute([
            'user_id' => $userId,
            'action' => $action,
            'voyage_id' => $voyageId,
            'details' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);
    }
}

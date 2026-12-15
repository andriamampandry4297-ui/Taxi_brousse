-- Rafraîchit la vue après l'ajout du statut de validation et du départ effectif.
DROP VIEW IF EXISTS v_voyages;
CREATE VIEW v_voyages AS
SELECT v.id, v.id_trajet, v.id_vehicule, v.id_chauffeur, v.date_depart, v.heure_depart,
       v.date_depart_effectif, v.prix, v.statut,
       g1.ville AS ville_depart, g1.nom AS gare_depart_nom,
       g2.ville AS ville_arrivee, g2.nom AS gare_arrivee_nom,
       ve.immatriculation, ve.capacite,
       COALESCE(r.places_prises, 0) AS places_prises,
       ve.capacite - COALESCE(r.places_prises, 0) AS places_libres
FROM voyages v
JOIN trajets t ON t.id = v.id_trajet
JOIN gares g1 ON g1.id = t.gare_depart
JOIN gares g2 ON g2.id = t.gare_arrivee
JOIN vehicules ve ON ve.id = v.id_vehicule
LEFT JOIN (
    SELECT id_voyage, SUM(nombre_places) AS places_prises
    FROM reservations
    WHERE statut_validation IN ('en_attente', 'validee')
    GROUP BY id_voyage
) r ON r.id_voyage = v.id;

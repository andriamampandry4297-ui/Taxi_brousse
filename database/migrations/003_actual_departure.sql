-- Enregistre le départ réel au lieu de l'inférer uniquement depuis l'horaire prévu.
ALTER TABLE voyages ADD COLUMN date_depart_effectif TEXT;

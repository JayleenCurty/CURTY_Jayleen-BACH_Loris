# Génère initdb/05-vols-generes.sql : des vols réguliers pour toute l'année 2027.
# Pour chaque destination et CHAQUE JOUR de 2027 : un aller-retour de chaque durée,
# de 1 à 18 nuits.
# Un voyage dure au maximum 14 nuits (Voyage::NUITS_MAX), et la page Propositions
# cherche les vols à ± 2 jours des dates choisies : partir 2 jours plus tôt et rentrer
# 2 jours plus tard donne 14 + 4 = 18 nuits. Il faut donc des vols jusqu'à 18 nuits.
# Ainsi, quelles que soient les dates choisies en 2027, il existe des vols.
# Données fictives : horaires, prix et places sont tirés au hasard, mais toujours
# les mêmes à chaque lancement (random.seed), pour que le fichier ne change pas.
import random
from datetime import date, datetime, timedelta

random.seed(2027)

# Durée maximale d'un aller-retour généré : 14 nuits + 2 jours de marge de chaque côté
NUITS_MAX = 18

# id destination : (compagnies, durée d'un trajet en minutes, prix de base CHF)
DESTINATIONS = {
    1:  (['easyJet', 'Swiss', 'Vueling'], 95, 190),        # Barcelone
    2:  (['easyJet', 'TAP'], 150, 220),                    # Lisbonne
    3:  (['easyJet', 'British Airways', 'Swiss'], 100, 180),  # Londres
    4:  (['easyJet', 'KLM'], 100, 190),                    # Amsterdam
    5:  (['easyJet', 'Edelweiss'], 175, 300),              # Héraklion
    6:  (['easyJet', 'Swiss'], 95, 200),                   # Palma
    7:  (['easyJet', 'Air Malta'], 130, 240),              # La Valette
    8:  (['Icelandair', 'easyJet'], 225, 450),             # Reykjavik
    9:  (['Austrian'], 70, 230),                           # Innsbruck
    10: (['Norwegian', 'SAS'], 165, 340),                  # Bergen
}

# Les compagnies classiques sont plus chères que les low-cost
FACTEUR_COMPAGNIE = {'easyJet': 0.85, 'Vueling': 0.85, 'Norwegian': 0.95}

# Haute saison (été, fêtes) plus chère, basse saison moins chère
FACTEUR_MOIS = {1: 0.85, 2: 0.9, 3: 0.9, 4: 1.0, 5: 1.0, 6: 1.15,
                7: 1.35, 8: 1.35, 9: 1.05, 10: 0.95, 11: 0.85, 12: 1.2}


def heure(debut, fin):
    """Une heure au hasard entre debut et fin, arrondie à 5 minutes."""
    minutes = random.randrange(debut * 60, fin * 60, 5)
    return minutes // 60, minutes % 60


def ligne(compagnie, depart, nuits, duree, prix_base, id_destination):
    h, m = heure(6, 14)
    aller = datetime(depart.year, depart.month, depart.day, h, m)
    retour_jour = depart + timedelta(days=nuits)
    h, m = heure(14, 22)
    retour = datetime(retour_jour.year, retour_jour.month, retour_jour.day, h, m)

    prix = prix_base * FACTEUR_COMPAGNIE.get(compagnie, 1.15) * FACTEUR_MOIS[depart.month]
    # Un séjour long coûte un peu plus cher (vol de retour en meilleure période, etc.)
    prix *= 1 + nuits * 0.01
    prix *= random.uniform(0.9, 1.1)
    prix = round(prix / 5) * 5  # prix arrondi à 5 CHF

    places = random.choice([20, 25, 30, 35, 40, 45, 50, 60])

    return (f"('{compagnie}', '{aller:%Y-%m-%d %H:%M:00}', '{retour:%Y-%m-%d %H:%M:00}', "
            f"{duree}, {prix:.2f}, {places}, {id_destination})")


lignes = []
jour = date(2027, 1, 1)
while jour.year == 2027:
    for id_destination, (compagnies, duree, prix_base) in DESTINATIONS.items():
        for nuits in range(1, NUITS_MAX + 1):
            lignes.append(ligne(random.choice(compagnies), jour, nuits, duree, prix_base, id_destination))
    jour += timedelta(days=1)

with open('05-vols-generes.sql', 'w', encoding='utf-8') as f:
    f.write("-- =====================================================================\n")
    f.write("-- GroupTrip - Vols générés pour toute l'année 2027\n")
    f.write("-- Fichier créé par generer-vols.py : ne pas modifier à la main.\n")
    f.write("-- Pour chaque destination et chaque jour : un aller-retour de 1 à 18 nuits.\n")
    f.write("-- Données fictives (horaires, prix et places inventés).\n")
    f.write("-- Prérequis : 02-catalogue.sql (les destinations 1 à 10)\n")
    f.write("-- =====================================================================\n\n")
    # Un INSERT tous les 500 vols : une seule requête géante serait refusée par phpMyAdmin
    for i in range(0, len(lignes), 500):
        f.write("INSERT INTO vol (compagnie, date_aller, date_retour, duree_vol, prix_personne, places_disponibles, id_destination) VALUES\n")
        f.write(",\n".join(lignes[i:i + 500]) + ";\n\n")

print(len(lignes), 'vols générés')

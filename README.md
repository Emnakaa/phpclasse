# Marketplace de Covoiturage (version sans authentification)

Interface unique (une seule page) permettant de publier des trajets, de consulter/filtrer les offres, d'ajouter au panier et de confirmer une réservation. Pas d'authentification : les trajets sont publics et les réservations se font depuis le panier en session.

## Installation

1. Créez la base de données `covoiturage` (ou ajustez `DB_NAME` dans `config.php`).
2. Importez le schéma SQL:
   - Fichier: `db_init.sql`
3. Placez le projet sous `htdocs/php/marketplace` (déjà créé par ce dépôt).
4. Accédez à: `http://localhost/php/marketplace/public/`

## Structure

- `config.php` — Configuration de l'app et de la base
- `includes/db.php` — Connexion MySQLi + helpers
- `includes/cart.php` — Panier en session (ajout/suppression/clear)
- `public/index.php` — Page unique (publication, liste+filtres, panier, confirmation)
- `assets/styles.css` — Styles de base + Bootstrap via CDN
- `db_init.sql` — Schéma minimal (rides, reservations)

## Notes

- Email: désactivé par défaut. Sous Windows, `mail()` nécessite une configuration SMTP. Vous pouvez brancher un service externe ultérieurement.
- Sécurité: Utilisation de `prepare/bind_param`, échappement HTML. Pour une version complète: limites de taux, CSRF tokens, validations serveur plus strictes.
- Évolution: Il est simple d'ajouter une authentification plus tard (table `users`, rôles, et un écran admin d'approbation des trajets).

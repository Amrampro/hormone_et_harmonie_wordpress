# Hormone & Harmonie — WordPress

Application WordPress/WooCommerce : thème et extension métier personnalisés.

## Ce qui est versionné

Le thème, l'extension Hormone & Harmonie, leurs ressources statiques et la chaîne CI/CD.
WordPress, les extensions tierces, `wp-config.php`, les médias téléversés, les exports SQL,
les commandes, clients, documents privés et secrets sont exclus du dépôt public.
L'installation initiale doit transférer séparément WordPress, ses extensions, sa base et
ses médias. Le dépôt seul ne constitue pas un site installé.

## Déploiement automatique

Chaque push sur `main` déclenche les contrôles PHP, JavaScript, scripts et fichiers suivis.
Après la première installation validée, définir la variable GitHub `LWS_DEPLOY_ENABLED=true`.
Définir `LWS_WP_PATH` avec le chemin absolu du WordPress installé.
Dans l'environnement GitHub `production`, configurer les secrets :

- `LWS_SSH_HOST`, `LWS_SSH_PORT`, `LWS_SSH_USER`
- `LWS_SSH_PRIVATE_KEY` : clé dédiée au déploiement
- `LWS_SSH_KNOWN_HOSTS` : clé du serveur vérifiée indépendamment

Le serveur doit disposer de Bash, WP-CLI, rsync et flock. Il faut autoriser l'accès SSH
depuis l'exécuteur CI ; si le pare-feu impose une IP fixe, prévoir un exécuteur dédié
ou un autre mécanisme de déploiement avant d'activer le CD.

Le script sauvegarde les deux dossiers applicatifs, active brièvement la maintenance,
déploie uniquement ces dossiers et vérifie le chargement WordPress/WooCommerce.
En cas d'erreur, il restaure leur code précédent. Les sauvegardes restent dans
`~/hh-backups` hors du dossier public ; leur rétention doit être configurée.
Les bases, médias, réglages Stripe et extensions tierces ne sont jamais écrasés par le CD.

Les modifications de code locales nécessitent un commit et un push. Les modifications
de contenus faites dans l'administration en ligne sont enregistrées dans la base en ligne.
Ne pas modifier le thème ou l'extension directement en production : un déploiement suivant
remplacerait ces changements.

## Première mise en ligne (à terminer sur LWS)

1. Sauvegarder la destination et confirmer le dossier du domaine avant transfert.
2. Créer une base et un utilisateur dédiés, transférer la base privée et les médias.
3. Installer les mêmes versions de WordPress et des extensions qu'en local.
4. Créer `wp-config.php` hors Git avec les identifiants distants. Conserver les clés
   nécessaires au déchiffrement des réglages SMTP pendant la migration.
5. Remplacer les URL locales avec `wp search-replace` en respectant les données
   sérialisées, puis régénérer les permaliens pour la racine du domaine.
6. Vérifier HTTPS, SMTP, facturation réelle, livraison, comptes et paiement invité.
7. Reconnecter Stripe depuis WooCommerce et vérifier le webhook public. L'ancien écran
   de configuration Stripe CLI est supprimé ; son secret est retiré une seule fois.
   Le point d'entrée officiel du plugin Stripe et celui des consultations sont conservés.
8. Configurer les sauvegardes et le cron ; activer l'indexation après recette publique.
9. Configurer les secrets CI, activer le CD et valider un déploiement réel.

État initial : code et CI/CD préparés ; installation distante et CD non activés tant
que les accès LWS et les essais de production ne sont pas validés.

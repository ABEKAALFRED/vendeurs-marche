# Vendeurs au marché

Application web de gestion des vendeurs d'un marché :

- enregistrement des vendeurs et attribution des étals ;
- perception des taxes journalières, en francs congolais (FC) ou en dollars ($), avec reçu ;
- suivi des paiements et des retards ;
- contrôles par les agents du marché (constat, amende, observation).

Le tableau de bord montre le plan du marché, chaque étal coloré selon la situation du vendeur : à jour, taxe du jour à percevoir, en retard, libre ou suspendu.

## Fichiers

| Fichier | Rôle |
|---|---|
| `index.html` | L'application (HTML, CSS, JavaScript) |
| `api.php` | API PHP qui lit et écrit dans MySQL |
| `install.sql` | Création de la base `marche_vendeurs`, des tables et des données d'exemple |

## Installation avec XAMPP

1. Copiez les trois fichiers dans un dossier `marche` de `htdocs` (par exemple `C:\xampp\htdocs\marche`).
2. Dans le panneau XAMPP, démarrez **Apache** et **MySQL**.
3. Ouvrez `http://localhost/marche/` dans le navigateur.

Au premier chargement, `api.php` crée la base `marche_vendeurs` à partir de `install.sql`. Vous pouvez aussi importer `install.sql` à la main dans phpMyAdmin.

Les paramètres de connexion sont en haut de `api.php` (par défaut ceux de XAMPP : utilisateur `root`, sans mot de passe).

## Connexion

Avec XAMPP, il faut se connecter pour voir et modifier les données. Le compte n'est pas dans ce dépôt. Pour le créer sur une nouvelle installation :

1. Calculez l'empreinte du mot de passe : `C:\xampp\php\php.exe -r "echo password_hash('votre-mot-de-passe', PASSWORD_DEFAULT);"`
2. À côté de `api.php`, créez `config.local.php` :

```php
<?php
return ['identifiant' => 'votre-nom', 'hash' => 'empreinte obtenue'];
```

Le compte est copié dans la table `utilisateurs` à la première connexion. Pour changer ensuite le mot de passe, modifiez `config.local.php`, puis videz la table `utilisateurs` dans phpMyAdmin.

## Autres façons de l'ouvrir

- **Fichier ouvert directement** (`file:///…`) : les données sont gardées dans le navigateur, sur cet ordinateur seulement.
- **Via XAMPP** (`http://localhost/marche/`) : les données sont dans MySQL et partagées par tous les agents du réseau.

## Réglages

Dans « Réglages du marché », en bas du tableau : nom du marché, taux du jour (1 $ = … FC), taxe journalière par défaut et jour de fermeture.

Les vendeurs, étals et paiements fournis au départ sont des exemples.

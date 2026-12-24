# AGENTS.md — Easy API Maker

Instructions pour les contributeurs et agents IA travaillant sur **citizen63000/easy-api-maker**.

## Documentation fonctionnelle

Le [README.md](README.md) est la référence pour l’installation, la configuration, les commandes `api:make:*`, les squelettes et le workflow de génération. Ne pas recopier cette documentation ici : maintenir le README à jour lorsqu’un comportement visible change et ajouter seulement dans ce fichier les consignes nécessaires au développement.

## Identité et structure

- Package Composer : `citizen63000/easy-api-maker`.
- Namespace principal : `EasyApiMaker\`, avec autoload PSR-4 à la racine du dépôt.
- Type : bundle Symfony de génération de code pour la famille `easy-api`.
- PHP : `>= 8.3` ; environnement Docker de développement en PHP 8.4.
- PHPUnit : `9.*`.

```text
easy-api-maker/
├── Command/                  # Commandes Console api:make:*
├── DependencyInjection/      # Configuration et extension du bundle
├── Framework/                # Générateurs et services communs
├── config/services.yml       # Déclaration des services
├── templates/skeleton/       # Squelettes Twig Doctrine et TI
├── tests/                    # Tests unitaires et fixtures de test
├── composer.json             # Dépendances, autoload-dev et scripts
├── phpunit.xml.dist          # Configuration PHPUnit et couverture
├── docker-compose.yml        # Service Docker app
├── Dockerfile                # PHP 8.4, Composer et Xdebug
├── Makefile                  # Commandes de développement
└── README.md                 # Documentation fonctionnelle
```

Les dépendances et les bundles associés sont décrits dans le README et `composer.json`. Vérifier les APIs réelles dans `vendor/` avant de créer une doublure ou d’utiliser une méthode Doctrine, Symfony, Twig ou `easy-api-core`.

## Distribution Composer

Le fichier `.gitattributes` marque avec `export-ignore` les tests, la configuration PHPUnit, Docker, le Makefile, le lockfile et les métadonnées réservés au développement. Ces fichiers restent dans le dépôt mais sont exclus des archives de distribution utilisées par Composer. Ces règles ne s’appliquent pas aux clones Git.

Ne pas retirer ces exclusions lors de l’ajout de fichiers de développement. Le code du bundle, `config/`, `templates/`, `composer.json` et `README.md` doivent rester dans l’archive. Après toute modification de `.gitattributes`, vérifier son contenu avec :

```bash
git archive --worktree-attributes --format=tar HEAD | tar -tf -
```

## Environnement de développement

Depuis la racine du dépôt, avec Docker et le plugin Compose :

```bash
docker compose up -d --build
docker compose exec -T app composer install
```

Le projet est monté dans `/app` dans le conteneur. Les commandes ci-dessous supposent que les dépendances sont installées.

## Tests unitaires

### État mesuré

- **11 fichiers de test**, **51 tests**, **248 assertions**, aucun test skippé.
- Dernier rapport `--coverage-text` avec la configuration actuelle :
  - classes : **21,43 %** (3/14) ;
  - méthodes : **69,14 %** (56/81) ;
  - lignes : **79,76 %** (591/741).

Mettre à jour ces chiffres lorsque la suite ou le périmètre de couverture change. La configuration utilise `processUncoveredFiles=true` et inclut `Command/`, `DependencyInjection/`, `Framework/` et `EasyApiMaker.php`.

### Exécuter les tests

```bash
# Commande recommandée
make test

# Équivalents directs
docker compose exec -T app ./vendor/bin/phpunit --configuration phpunit.xml.dist
docker compose exec -T app composer test

# Un seul fichier
docker compose exec -T app ./vendor/bin/phpunit --configuration phpunit.xml.dist tests/Framework/FormGeneratorTest.php

# Filtrer une méthode
make test-filter filter=testMethodName
```

### Couverture

Xdebug est installé dans le conteneur avec le mode `coverage` :

```bash
make test-coverage
make test-coverage-html
```

Le rapport HTML est écrit dans `coverage/index.html`, qui ne doit pas être suivi par Git.

### Écrire et faire évoluer les tests

1. Créer `tests/<Chemin>/<Classe>Test.php` et étendre `EasyApiMaker\Tests\TestCase`, ou `PHPUnit\Framework\TestCase` lorsque le test ne touche pas au système de fichiers.
2. Utiliser le namespace `EasyApiMaker\Tests\<Chemin>` ; l’autoload-dev est configuré dans `composer.json`.
3. Placer les factories et sous-classes réutilisables dans `tests/Fixtures/`.
4. Exécuter le nouveau fichier, puis `make test`.

Conventions :

- Un test vérifie un comportement précis avec des assertions explicites et reste indépendant des autres tests.
- Les tests unitaires ne nécessitent ni base de données, ni kernel Symfony complet, ni application hôte.
- Utiliser de vraies instances `EasyApiCore\Model\EntityConfiguration` et `EntityField` pour les générateurs. Remplacer uniquement leur chargement externe par une petite sous-classe de test.
- Utiliser les vrais composants Symfony et Twig lorsqu’ils simplifient le test ; mocker Doctrine, le router, les formulaires et les autres collaborateurs externes.
- Les générations écrivent des chemins relatifs : les tests qui écrivent sur disque doivent utiliser un répertoire temporaire, restaurer le répertoire courant et nettoyer leurs fichiers.
- `TiCrudGenerator` conserve du contenu dans des propriétés statiques : réinitialiser cet état entre les tests qui l’exercent.
- Ne pas dupliquer les tests des classes appartenant à `easy-api-core`.
- Ne pas transformer un défaut connu en contrat souhaité simplement pour obtenir un test vert.

### Limites du périmètre

La suite unitaire ne valide pas l’introspection d’une base réelle, l’intégration dans une application Symfony hôte, l’exécution de PHP-CS-Fixer ou l’exécution des tests fonctionnels générés. Ces vérifications relèvent d’une application hôte ou du package `easy-api-tests` présenté dans le README.

## Conventions du bundle

- Conserver le style du fichier modifié et typer explicitement les nouveaux paramètres nullable et les valeurs de retour.
- Limiter les changements au sujet et mettre à jour les tests dans le même changement pour toute nouvelle fonctionnalité ou correction.
- Les squelettes modifiés doivent être exercés par un test de rendu lorsqu’un test unitaire peut le faire sans application hôte.
- Il n’y a pas de configuration PHP-CS-Fixer propre à ce dépôt : ne pas présumer que `make clean-code` fonctionne.

## Contribution

- La branche principale constatée est `main`.
- Utiliser des messages de commit clairs et des changements limités au sujet.
- Exécuter `make test` et le lint PHP des fichiers modifiés avant de soumettre une modification.
- Ne pas publier de version, déployer ou modifier une configuration de production sans autorisation explicite.

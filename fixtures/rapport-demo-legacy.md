# Audit de migration Symfony — brouillon

*Généré le 02/12/2026 par symfony-audit.php — à relire et compléter avant livraison.*

## 1. Situation actuelle

| Élément | Valeur |
|---|---|
| Version Symfony | 5.1 |
| Fin de support Symfony 5.1 | à vérifier |
| PHP requis (composer.json) | ^7.2.9 |
| Paquets installés (composer.lock) | 110 |
| Fichiers scannés | 102 |

> Rappel contexte : PHP 8.2 : fin des correctifs de sécurité le 31 décembre 2026. Symfony 7.4 LTS est la cible recommandée (support sécurité jusqu'à nov. 2029 (LTS actuelle)).

## 2. Verdict

> ⚠️ **Symfony 5.1 est une branche standard (non LTS)** : cycle de support court (~8 mois). La cible doit être une branche .4 : **5.4** puis 7.4 LTS.

**Le projet est sur Symfony 5.1**.
Chemin recommandé : **5.1 → 6.4 → 7.4 LTS** (mettre à jour les dépréciations à chaque saut, pas de saut direct de 2 majeurs).

## 3. Points bloquants et majeurs détectés

### [BLOQUANT] SensioFrameworkExtraBundle (annotations @Template/@ParamConverter/@Security) — 4 occurrence(s)

**Remède :** Bundle retiré de Symfony 6+ : passer aux attributs #[Route], #[IsGranted], MapEntity, puis convertir annotations → attributs natifs.

- `src/Controller/BlogController.php:71` — `* See https://symfony.com/doc/current/bundles/SensioFrameworkExtraBundle/annotations/converters.html`
- `src/Controller/BlogController.php:92` — `* See https://symfony.com/doc/current/bundles/SensioFrameworkExtraBundle/annotations/converters.html#doctrine-conve`
- `config/bundles.php:7` — `Sensio\Bundle\FrameworkExtraBundle\SensioFrameworkExtraBundle::class => ['all' => true],`
- `composer.json` — `require: sensio/framework-extra-bundle`

### [MAJEUR] Routes en annotations @Route — 19 occurrence(s)

**Remède :** Convertir en attributs PHP #[Route(...)] (symfony/maker peut aider : annotations -> attributs).

- `src/Controller/Admin/BlogController.php:34` — `* @Route("/admin/post")`
- `src/Controller/Admin/BlogController.php:53` — `* @Route("/", methods="GET", name="admin_index")`
- `src/Controller/Admin/BlogController.php:54` — `* @Route("/", methods="GET", name="admin_post_index")`
- `src/Controller/Admin/BlogController.php:66` — `* @Route("/new", methods="GET|POST", name="admin_post_new")`
- `src/Controller/Admin/BlogController.php:114` — `* @Route("/{id<\d+>}", methods="GET", name="admin_post_show")`
- `src/Controller/Admin/BlogController.php:130` — `* @Route("/{id<\d+>}/edit", methods="GET|POST", name="admin_post_edit")`
- `src/Controller/Admin/BlogController.php:155` — `* @Route("/{id}/delete", methods="POST", name="admin_post_delete")`
- `src/Controller/BlogController.php:32` — `* @Route("/blog")`
- … et 11 autre(s)

### [MAJEUR] Annotations Doctrine/Security en commentaires PHPDoc — 57 occurrence(s)

**Remède :** Convertir en attributs natifs #[ORM\...], #[Assert\...], etc. (script maker:doctrine:convert-annotations).

- `src/Entity/Comment.php:19` — `* @ORM\Entity`
- `src/Entity/Comment.php:20` — `* @ORM\Table(name="symfony_demo_comment")`
- `src/Entity/Comment.php:36` — `* @ORM\Id`
- `src/Entity/Comment.php:37` — `* @ORM\GeneratedValue`
- `src/Entity/Comment.php:38` — `* @ORM\Column(type="integer")`
- `src/Entity/Comment.php:45` — `* @ORM\ManyToOne(targetEntity="Post", inversedBy="comments")`
- `src/Entity/Comment.php:46` — `* @ORM\JoinColumn(nullable=false)`
- `src/Entity/Comment.php:53` — `* @ORM\Column(type="text")`
- … et 49 autre(s)

### [MAJEUR] security.encoders (config YAML) — 1 occurrence(s)

**Remède :** Renommé password_hashers depuis Symfony 6.

- `config/packages/security.yaml:2` — `encoders:`

### [MINEUR] Chargement de routes "type: annotation" — 2 occurrence(s)

**Remède :** Utiliser attribute ou les fichiers de routes par bundle (S6+).

- `config/packages/doctrine.yaml:15` — `type: annotation`
- `config/routes/annotations.yaml:3` — `type: annotation`

## 4. Plan de migration proposé

1. Monter PHP d'abord si nécessaire (cible : PHP >= 8.2, idéalement 8.3).
2. Passer sur la dernière 5.1.x du projet actuel et purger les dépréciations (`bin/console` en mode debug, `phpunit`, var/logs).
3. Convertir annotations → attributs, retirer les bundles morts (Sensio, SwiftMailer, FOSUser si présents).
4. Saut vers 6.4 : mettre à jour recipes (composer recipes:update), corriger la config (encoders → password_hashers, etc.).
5. Saut vers 7.4 : retirer les dépréciations 6.4, monter les bundles, retester.
6. CI : lancer la suite de tests à chaque étape, rollback tagué.

## 5. Estimation indicative

**~5 jour(s) de travail** (base version : 2 j + taille projet : 1 j + points détectés : 2 j). Estimation automatique à affiner selon la couverture de tests et les dépendances tierces.

## 6. À vérifier manuellement (non couvert par le scanner)

- Dépréciations visibles seulement à l'exécution (lancer `bin/console` et la suite de tests avec logs).
- Bundles tiers sans version compatible 7.4 (checker : `composer outdated --direct`, symfony/check-composer-requirements).
- JavaScript/CSS (webpack encore / asset mapper) et intégrations externes (paiement, SSO).

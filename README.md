# symfony-rescue — Audit de migration Symfony à prix fixe

Vous êtes sur Symfony 5.4 / 6.4 ou PHP 8.2 ? Les échéances de sécurité sont là
(PHP 8.2 : fin des correctifs le 31/12/2026 — Symfony 6.4 : plus de bugs fixes depuis nov. 2026).

**L'offre :** un audit complet de votre projet Symfony à prix fixe (**99 €**), livré en 48 h :
état des lieux, chaque point bloquant (fichier, ligne, remède), plan de migration chiffré.

👉 **Commander : https://buy.stripe.com/9B6cMYf6m96Me5M6GNgA800**

## Le scanner est open source

L'outil qui génère le brouillon d'audit est dans [`tool/symfony-audit.php`](tool/symfony-audit.php).
Vous pouvez le lancer vous-même :

```bash
php tool/symfony-audit.php /chemin/vers/votre-projet --out rapport.html --format html
```

Il lit `composer.json`/`composer.lock`, scanne `src/`, `config/`, `templates/` à la recherche
des patterns bloquants (Sensio, SwiftMailer, FOSUser, annotations, `$this->get()`,
`encoders:`, `templating:`…), recommande le chemin de migration et estime l'effort.
Le rapport acheté, lui, est relu, complété et expliqué par un humain — avec 30 min d'échange.

## Démo

Un rapport généré sur le `symfony/demo` officiel de 2019 (Symfony 5.1, PHP 7.2) est
disponible : [`fixtures/rapport-demo-legacy.html`](fixtures/rapport-demo-legacy.html).

---
Développé par [Marc-Alban Millet](https://milletmarcalban.fr) — développeur PHP/Symfony.

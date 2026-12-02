# Emails prêts-à-envoyer + réponses Reddit — préparés le 02/12/2026

> Adresses trouvées sur des pages publiques (annuaires/sites des agences). Envoi depuis TA
> boîte mail, **5/jour maximum** (au-delà : risque de spam). Copier, adapter la première
> ligne si besoin, envoyer. Relance polie à J+4 si pas de réponse (modèle en bas).

## Liste d'envoi (7 adresses vérifiées)

| # | Adresse | Source publique | Angle |
|---|---|---|---|
| 1 | contact@digitalunicorn.fr | digitalunicorn.fr (publié) | Symfony + Laravel : « vos applis clients Symfony 5.4/6.4 à chiffrer » |
| 2 | contact@web-studios.fr | annuaire anaska.fr | générique agence |
| 3 | contact@digitalised.io | annuaire anaska.fr | générique agence |
| 4 | contact@wizz-you.com | annuaire anaska.fr | générique agence |
| 5 | contact@agencegalopins.com | annuaire anaska.fr | petite structure → sensibilité prix 99 € |
| 6 | contact@148.fr | annuaire anaska.fr | agence parisienne |
| 7 | contact@latelier-conceptionweb.com | annuaire anaska.fr | petite structure |

## L'email (copier-coller — objet + corps)

**Objet :** migration Symfony 5.4/6.4 — audit chiffré sous 48 h

Bonjour,

Vous avez peut-être des applis clients encore sur Symfony 5.4 ou 6.4 — PHP 8.2 perd son
support sécurité le 31 décembre, et Symfony 6.4 n'a plus de correctifs de bugs.

Je propose un audit de migration à prix fixe (99 €) : chaque point bloquant identifié
(fichier, ligne, remède), chemin de migration et estimation en jours-homme. Livré sous 48 h —
pratique pour chiffrer un chantier client proprement.

Exemple de rapport réel sur un projet Symfony 2019 :
https://milletmarcalban.fr/symfony-rescue/exemple-rapport.html

Si ça parle à un de vos projets, je vous montre un rapport type en 5 min.

Marc-Alban Millet — https://milletmarcalban.fr/symfony-rescue/

**Variante petite agence (5, 7)** : ajouter en 2e ligne : « À 99 € le rapport, c'est aussi
un outil de devis réutilisable pour vos prochains chiffrages legacy. »

## Relance J+4 (si silence)

**Objet :** Re: migration Symfony 5.4/6.4

Bonjour, je me permets une relance courte : l'audit reste à 99 € pour les premiers clients.
Si le sujet n'est pas d'actualité chez vous, un simple « non merci » me va très bien.
Marc-Alban

## Réponses Reddit (copier-coller — répondre d'abord utiles, mention ensuite)

### Thread 1 — r/symfony/comments/1h0fn6s « Using Rector to upgrade legacy Symfony 3.4 to 7 »

> The path you described is the right one: 3.4 → 4.4 → 5.4 → 6.4 → 7.x, fixing deprecations
> at each stop, and Rector + the maker-bundle annotation→attribute converter handle maybe 70 %
> of the mechanical work. The 20 % that hurts is always the same: dead bundles (Sensio,
> SwiftMailer, FOSUser), config renames (encoders → password_hashers, templating removal),
> and service-container access patterns.
>
> If it helps, I generated a free example audit on Symfony's own 2019 demo app (5.1, PHP 7.2)
> showing exactly what a blocking-issue report looks like: https://milletmarcalban.fr/symfony-rescue/exemple-rapport.html
> I also do fixed-price migration audits ($99) if you ever want a second pair of eyes on a
> client codebase.

### Thread 2 — r/PHP/comments/1khnh3s « How to Upgrade Symfony Apps with Confidence »

> +1 on the .4-stop strategy. The confidence part comes from tooling: run `bin/console` with
> debug logging on the current version and clear every deprecation BEFORE touching the next
> major, keep the test suite green at each step, and tag a rollback point before each jump.
> Rector covers most mechanical rewrites (annotations → attributes, config renames).
>
> I maintain a free example upgrade-audit report (blocking issues with file/line/fix, effort
> estimate) generated on a real 2019 Symfony app if you want a template:
> https://milletmarcalban.fr/symfony-rescue/exemple-rapport.html

*(Sur Reddit : publier les 2 réponses à 24-48 h d'intervalle, ne pas les poster le même jour.)*

## Journal

| Date | Action | Statut |
|---|---|---|
| 02/12 | 7 adresses vérifiées + email + relance + 2 réponses Reddit préparés | prêt à envoyer |
| | | |

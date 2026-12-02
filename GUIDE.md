# symfony-rescue — guide de lancement

## ÉTAT ACTUEL (mis à jour le 02/12/2026)

- ✅ Outil d'audit testé sur du vrai code legacy (symfony/demo 2019)
- ✅ **Produit Stripe live créé** : prod_Vjd25XAyVtCjjx, 99 €, encaissement ACTIF
- ✅ **Lien de paiement : https://buy.stripe.com/9B6cMYf6m96Me5M6GNgA800**
- ✅ **Landing EN LIGNE sur ton domaine : https://milletmarcalban.fr/symfony-rescue/**
  (déployée par FTP dans public_html/symfony-rescue/ — dossier séparé, aucun fichier
  du site principal touché ; exemple de rapport : /symfony-rescue/exemple-rapport.html)
- ✅ Leads + messages de lancement prêts (launch/) avec les bonnes URLs
- ✅ Suivi quotidien automatique (boucle Vibe à 9 h)
- ❌ En attente : publications Malt/Reddit/LinkedIn + mails (comptes = ton identité)

## Contenu

```
symfony-rescue/
├── index.html                  → landing page (à mettre en ligne)
├── tool/symfony-audit.php      → l'outil qui génère le rapport d'audit (PHP CLI)
├── fixtures/demo-project/      → projet Symfony factice pour tester l'outil
├── fixtures/rapport-test.md    → le rapport produit sur le fixture (= votre démo)
└── launch/
    ├── malt-profile.md         → texte de l'offre Malt
    └── messages-lancement.md   → post Reddit, post LinkedIn, mail froid, script prospects
```

## Utiliser l'outil d'audit

```powershell
# Markdown (par défaut)
& 'C:\xampp\php\php.exe' 'C:\xampp\htdocs\symfony-rescue\tool\symfony-audit.php' 'C:\chemin\vers\projet-client' --out rapport.md
# HTML imprimable en PDF (ouvrir → Ctrl+P → Enregistrer en PDF)
& 'C:\xampp\php\php.exe' 'C:\xampp\htdocs\symfony-rescue\tool\symfony-audit.php' 'C:\chemin\vers\projet-client' --out rapport.html --format html
```

**Vérifié sur du vrai code** : symfony/demo v1.6.0 (projet officiel de 2019) → détecté
Symfony 5.1, PHP ^7.2.9, 4 bloquants (SensioBundle), 77 majeurs, ~5 jours. Voir
`fixtures/rapport-demo-legacy.html` = second show-case à montrer aux prospects.

Le rapport est un **brouillon**. Routine avant chaque livraison :
1. le lancer sur le projet du client (sans le dossier vendor/) ;
2. relire, corriger l'estimation, ajouter 2-3 remarques manuelles (exécution `bin/console`, bundles tiers, intégrations) ;
3. convertir en PDF (Word/LibreOffice) ;
4. livrer + proposer 30 min d'échange (c'est là que se vend la migration).

## Test rapide (vérifié le 02/12/2026)

```
php tool\symfony-audit.php fixtures\demo-project --out fixtures\rapport-test.md
→ 2 bloquants, 7 majeurs, 3 mineurs, ~10 jours — OK
```

## Mettre la landing en ligne (0 €)

Option la plus simple : **Netlify Drop** — https://app.netlify.com/drop → glisser le dossier
(ou juste index.html renommé en zip). Compte gratuit requis. Autre option : Netlify/Vercel
via GitHub. Penser à remplacer les 3 occurrences de `STRIPE_LINK_AUDIT` dans index.html.

## Prix

- Audit : **99 € lancement** (5 premiers), puis 149 €.
- Migration (upsell) : à partir de 490 €, chiffrée par l'audit.

## Prospection — voir `launch/leads.md`

Sources de leads vérifiées (Indeed, Free-Work, Jooble, Meteojob, Reddit, agences) + journal
des contacts. Routine quotidienne : 10 mails froids + 2 réponses Reddit, journal à jour.

## Le seul verrou qui reste (techniquement impossible sans toi)

Un compte de paiement à TON nom + les publications sous TON identité :
1. Malt (offre packagée, texte dans launch/malt-profile.md) et/ou Stripe Payment Link 99 €
   (dashboard.stripe.com → Payment Links) → coller le lien dans index.html (3× STRIPE_LINK_AUDIT).
2. Statut micro-entreprise si besoin : formalites.entreprises.gouv.fr (gratuit, en ligne).
3. Poster les messages de launch/messages-lancement.md (ou donner l'autorisation à Vibe
   d'utiliser le navigateur pour publier avec tes comptes ouverts).

# ProxyGirl's · site web

Site vitrine de l'association ProxyGirl's : [www.proxygirls.fr](https://www.proxygirls.fr).
Construit avec [Astro](https://astro.build) et Tailwind CSS 4, généré en HTML statique et hébergé chez o2switch.

Site conçu et développé par EVie Dev.

## Démarrer

Node 22.23.4 ou plus (24 recommandé, voir `.nvmrc`).

```bash
npm install
npm run dev       # http://localhost:4321
npm run build     # vérification des types + génération dans dist/
npm run preview   # sert dist/ en local
```

## Modifier le contenu

| Quoi | Où |
| --- | --- |
| Textes généraux, liens, réseaux, HelloAsso, Espace bureau | `src/data/site.ts` |
| Les 4 axes et la feuille de route | `src/data/site.ts` (`AXES`, `ROADMAP`) |
| Catalogue des ateliers | `src/content/ateliers.json` |
| Portraits des pionnières | `src/content/pionnieres/*.md` |
| Sections de la page d'accueil | `src/components/*.astro` |
| Couleurs et typo de la charte | `src/styles/global.css` (`@theme`) |

Chaque pionnière a un champ `mois` (1 à 12) : c'est la « femme du mois » affichée sur l'accueil ce mois-là. Le site se reconstruit automatiquement le 1er de chaque mois pour la mettre à jour.

## Déploiement sur o2switch

Le déploiement se fait par FTPS depuis GitHub Actions (`.github/workflows/deploy.yml`).
Pour l'instant il ne se lance qu'à la main, depuis l'onglet Actions. Le déploiement à chaque push sur `main` et la reconstruction du 1er du mois (femme du mois) sont prêts mais commentés dans le workflow.

Secrets à créer dans GitHub (Settings > Secrets and variables > Actions) :

| Secret | Valeur |
| --- | --- |
| `FTP_HOST` | le serveur FTP o2switch (indiqué dans cPanel > Comptes FTP) |
| `FTP_USER` | un compte FTP limité au dossier du site |
| `FTP_PASSWORD` | son mot de passe |
| `FTP_REMOTE` | optionnel, dossier distant (`public_html` par défaut) |

Pour déployer depuis un poste : copier `.env.example` en `.env`, le remplir, puis `npm run build && npm run deploy`.

`public/.htaccess` force HTTPS et www, pose les en-têtes de sécurité et redirige les anciennes adresses (`/articles/*.html`, `/legal/mentions-legales.html`).

## Accessibilité

Lien d'évitement, navigation complète au clavier (onglets, filtres, menu mobile), focus visible, textes alternatifs, et animations coupées quand le système demande de réduire les mouvements.

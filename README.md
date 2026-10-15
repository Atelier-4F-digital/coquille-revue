# Coquille Revue

Extension WordPress open source pour relire un site directement sur ses pages : vos relecteurs signalent une faute ou proposent un texte là où ils le voient, et Claude Code applique les corrections au bon endroit, avec votre accord.

🇬🇧 [English version](README.en.md)

▶ [Essayer dans WordPress Playground](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/Atelier-4F-digital/coquille-revue/main/wporg-assets/blueprints/blueprint-fr.json) : un WordPress jetable en français dans votre navigateur, avec la dernière version de l'extension, le mode public activé et une page d'exemple à relire. Rien n'est installé chez vous. La même démo existe [en anglais](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/Atelier-4F-digital/coquille-revue/main/wporg-assets/blueprints/blueprint.json).

<p>
  <a href="docs/screenshots/fr/1-bulle-correction.png"><img src="docs/screenshots/fr/1-bulle-correction.png" width="49%" alt="Mode relecture sur une page publique : une phrase surlignée et la bulle de remarque avec la correction saisie"></a>
  <a href="docs/screenshots/fr/3-page-administration.png"><img src="docs/screenshots/fr/3-page-administration.png" width="49%" alt="La page d'administration de Coquille Revue : les annotations en attente avec leurs alertes, les boutons de statut et les exports"></a>
</p>

---

## Ce que fait l'extension

- **Un bouton crayon sur les pages.** Le relecteur surligne un texte ou encadre une zone, choisit « correction », « suggestion » ou « question », puis écrit sa remarque. Rien à installer de son côté.
- **Les annotations arrivent dans l'administration** : onglets par statut (en attente, en cours, appliquée, rejetée, archivée), exports CSV, JSON et Markdown.
- **Un e-mail de remerciement** part au contributeur quand sa suggestion est appliquée, s'il a laissé son adresse (ou s'il était connecté).
- **Avec Claude Code**, la commande `/coquille-revue:apply-review` cherche chaque texte (articles et pages, menus, options, champs personnalisés, termes, fichiers du thème et des extensions, traductions), montre l'avant/après et n'applique qu'avec votre accord, annotation par annotation.
- **Traduisible** : interface en anglais et en français (langue du site, et dans l'administration celle de chaque utilisateur), modèle de traduction `languages/coquille-revue.pot` fourni. Les e-mails partent dans la langue du site.

## Captures d'écran

<p>
  <a href="docs/screenshots/fr/2-fenetre-information-crayon.png"><img src="docs/screenshots/fr/2-fenetre-information-crayon.png" width="42%" alt="La fenêtre d'information du bouton crayon, qui invite le visiteur à commencer la relecture"></a>
  <a href="docs/screenshots/fr/4-export-markdown-claude-code.png"><img src="docs/screenshots/fr/4-export-markdown-claude-code.png" width="42%" alt="L'export Markdown pour Claude Code : les règles de sécurité, puis chaque annotation comme une donnée dans son propre bloc"></a>
  <a href="docs/screenshots/fr/5-mobile-bulle.png"><img src="docs/screenshots/fr/5-mobile-bulle.png" width="12%" alt="Sur téléphone : la bulle de remarque en bas de l'écran, sous la phrase surlignée"></a>
</p>

La fenêtre d'information du bouton crayon, l'export Markdown pour Claude Code et la bulle de remarque sur téléphone.

## Installation

### Extension WordPress

1. Téléchargez le zip de la dernière version dans l'onglet [Releases](https://github.com/Atelier-4F-digital/coquille-revue/releases).
2. Dans WordPress : **Extensions > Ajouter une extension > Téléverser une extension**, puis activez-la.

Prérequis : WordPress 6.2 ou plus, PHP 7.4 ou plus. En multisite, l'extension s'active site par site ou pour tout le réseau ; chaque site ne voit que ses propres annotations.

Par défaut, seules les personnes connectées qui peuvent modifier des articles annotent. Le **mode public** (tous les visiteurs, avec anti-spam) s'active depuis la page **Coquille Revue** de l'administration. En multisite, le super-administrateur fixe le mode par défaut du réseau et peut choisir un autre mode pour chaque site.

### Plugin Claude Code (facultatif)

```bash
claude plugin marketplace add Atelier-4F-digital/coquille-revue
claude plugin install coquille-revue@atelier-4f-digital
```

Puis, dans le dossier du site :

```text
/coquille-revue:apply-review --url=https://votre-site.fr
```

Le plugin passe par [WP-CLI](https://wp-cli.org/), en local ou sur un serveur avec `--ssh` (connexion par clé SSH) : **aucun mot de passe WordPress n'est nécessaire**. Il demande l'extension 2.6.0 ou plus récente sur le site et s'arrête sinon ; remplacer une seule occurrence choisie parmi plusieurs et lister les annotations par pages demandent la 2.7.0. Mettez à jour l'extension et le plugin Claude Code ensemble. Ajoutez `--dry-run` pour tout voir sans rien modifier.

**Réglages facultatifs**, dans le fichier `.claude/settings.local.json` du dossier (clé `env`), qui reste sur votre ordinateur :

```json
{
  "env": {
    "COQUILLE_REVUE_URL": "https://votre-site.fr",
    "COQUILLE_REVUE_WP": "\"C:/chemin/vers/php.exe\" \"C:/chemin/vers/wp-cli.phar\" --path=\"C:/Local Sites/mon-site/app/public\""
  }
}
```

- `COQUILLE_REVUE_URL` : l'adresse du site (du sous-site en multisite), quand vous ne la donnez pas avec `--url`.
- `COQUILLE_REVUE_WP` : la commande WP-CLI complète, quand `wp` ne suffit pas : chemins de PHP et de `wp-cli.phar` d'un site Local, ou `wp --ssh=utilisateur@serveur/chemin/du/site` pour un serveur. Elle est découpée en mots comme dans un terminal (guillemets et barres obliques inverses), mais jamais lue par un shell : pas de variable, de `$(…)`, de `;`, `|`, `&`, `<` ou `>`.

Aucune règle de permission n'est à ajouter pour ces réglages.

#### Commandes de Claude Code : un point d'entrée contrôlé

Claude Code n'atteint WP-CLI que par **`coquille-revue-cli`**, un script de contrôle livré dans le plugin (`claude-plugin/scripts/`), toujours appelé par son chemin complet :

- il n'accepte que six commandes : `status`, `list`, `locate`, `preview` (essai à blanc de `apply`), `apply` et `set-status` (passer une annotation en `applied` ou `rejected`), avec leurs seules options, chaque valeur dans un format strict (numéro, adresse de site sans paramètres, empreinte, fichier `.txt` du dossier `.coquille-revue/`…) ;
- il refuse tout le reste avant de lancer quoi que ce soit : les options globales de WP-CLI (`--exec` et `--require` exécutent du PHP, `--ssh` et `--http` joignent un autre serveur, `--path` un autre site, `--skip-plugins`, `--user`…), toute autre commande, un alias `@…`, une option donnée deux fois, un caractère de contrôle ;
- il transmet les mots acceptés tels quels à WP-CLI, en mode strict (`WP_CLI_STRICT_ARGS_MODE`), sans shell qui les relirait.

**Permissions.** `status`, `list`, `locate` et `preview` ne font que lire : ils passent sans question. `apply` et `set-status` modifient le site : Claude Code vous demande l'autorisation à chaque fois, en montrant la commande.

**Mode « bypassPermissions »** (Claude Code ne demande plus rien) : même `apply` passe alors sans question, tout comme une commande `wp` ou `php` que Claude écrirait directement, sans passer par le script : seules les consignes de la skill l'en empêchent. Pour traiter des annotations, lancez plutôt Claude Code dans le mode par défaut (`claude --permission-mode default`). Si vous gardez ce mode, ajoutez au moins ces deux règles « ask » dans vos réglages (`~/.claude/settings.json`, ou `.claude/settings.json` du dossier) : Claude Code vous demandera quand même avant chaque modification faite par le script.

```json
{
  "permissions": {
    "ask": ["Bash(*coquille-revue-cli* apply *)", "Bash(*coquille-revue-cli* set-status *)"]
  }
}
```

**Plugin Claude Code 2.5.0 ou 2.6.0.** Leurs permissions (`Bash(wp coquille-revue list *)` et `Bash(wp coquille-revue locate *)`) laissaient passer sans question les options globales de WP-CLI ajoutées après la commande, dont `--exec=<code PHP>` et `--require=<fichier>` : face à une annotation piégée qui aurait convaincu Claude de les ajouter, il ne restait que le jugement du modèle. Mettez à jour le plugin Claude Code (`claude plugin update coquille-revue@atelier-4f-digital`, puis redémarrez Claude Code), et retirez de vos réglages les règles `<commande> coquille-revue list *` ou `locate *` ajoutées pour `COQUILLE_REVUE_WP`. En attendant, ajoutez ces règles de refus (« deny »), qui tiennent dans tous les modes, bypassPermissions compris. Elles bloquent aussi ces options pour d'autres programmes (`node --require`…) et restent un filet, pas une barrière : une option écrite autrement leur échappe.

```json
{
  "permissions": {
    "deny": ["Bash(*--exec*)", "Bash(*--require*)"]
  }
}
```

**Limites.** Le script ne contrôle que les commandes qu'il lance. Si Claude Code peut écrire des fichiers sans vous demander (mode acceptEdits ou bypassPermissions) dans le dossier où vous lancez la commande, un fichier qu'il y écrirait, par exemple un `wp-cli.yml` avec `require:`, lui échappe. Gardez Claude Code à jour : ses contrôles des commandes Bash sont régulièrement renforcés. Essayé avec Claude Code 2.1.121 sous Windows (Git Bash) ; les tests du script tournent aussi sous Linux et macOS.

## Réglages

| Réglage                                                            | Rôle                                                                                                                                                                                                                                |
| ------------------------------------------------------------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Bouton **Passer en mode public / privé** (page d'admin)            | Ouvre l'annotation à tous les visiteurs, ou la réserve aux personnes connectées. Site simple uniquement : en multisite, les deux réglages suivants le remplacent.                                                                   |
| **Réglages du réseau** (page d'admin, multisite)                   | Réservés au super-administrateur : mode par défaut des sites (privé au départ), et case qui autorise les administrateurs de chaque site à choisir le mode de leur site (décochée par défaut ; la décocher garde les modes déjà choisis). En dessous, la liste des sites qui ont leur propre mode, que le mode par défaut du réseau ne change pas, chacun avec un lien vers sa page. |
| **Mode de ce site** (page d'admin, multisite)                      | Hériter du mode par défaut du réseau (choix de départ), mode public ou mode privé. Réglable par le super-administrateur pour chaque site, et par les administrateurs du site si le super-administrateur l'autorise. La page indique d'où vient le mode en vigueur. |
| Constante `COQUILLE_REVUE_REQUIRE_LOGIN` (`wp-config.php`)         | Impose le mode à tous les sites, quels que soient les réglages : `true` = privé, `false` = public. Les réglages du mode sont alors verrouillés sur la page d'admin.                                                                 |
| Constante `COQUILLE_REVUE_TRUSTED_PROXY_HEADER`                    | Derrière un proxy de confiance (Cloudflare, répartiteur de charge), nom de l'en-tête qui porte l'adresse IP réelle, par exemple `'HTTP_CF_CONNECTING_IP'`. Le serveur ne doit alors accepter que les connexions venant de ce proxy. |
| Case **E-mail de remerciement** (page d'admin, activée par défaut) | Demande leur e-mail (facultatif) aux visiteurs et prévient le contributeur quand sa suggestion est appliquée. Coupée, l'e-mail n'est ni demandé ni enregistré. Réglage propre à chaque site, réservé à ses administrateurs.         |
| Case **Crédit** (page d'admin, désactivée par défaut)              | Affiche « Extension Coquille Revue · proposée par Atelier 4F Digital » et un lien dans la fenêtre d'information du crayon. Réglage propre à chaque site, réservé à ses administrateurs.                                                         |
| Filtre `coquille_revue_manage_capability`                          | Droit nécessaire pour gérer les annotations (par défaut `edit_others_posts` : éditeurs et administrateurs).                                                                                                                         |
| Filtre `coquille_revue_contributor_email`                          | Personnalise l'e-mail de remerciement (destinataire, sujet, texte, en-têtes).                                                                                                                                                       |
| Filtre `coquille_revue_notify_contributor`                         | Envoie ou non le remerciement, annotation par annotation (`$enabled`, `$row`).                                                                                                                                                      |
| Filtre `coquille_revue_load_overlay`                               | Renvoyer `false` pour ne pas charger l'interface de relecture sur une page.                                                                                                                                                         |
| Filtre `coquille_revue_cli_writable_options`                       | Options que `wp coquille-revue apply` peut modifier (par défaut `blogname`, `blogdescription`, `widget_*`, `theme_mods_*`, `options_*`).                                                                                            |
| Filtre `coquille_revue_rate_limits`                                | Plafonds d'envoi : tableau de nombres entiers positifs `ip_5min` (5), `ip_hour` (10), `site_hour` (30) et `user_5min` (60). Une valeur absente ou invalide garde sa valeur par défaut.                                            |

## Commandes WP-CLI

| Commande                                                             | Rôle                                                                                                                                                                                                                                                                                                                                                    |
| -------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `wp coquille-revue list [--status=pending] [--limit=<n> --page=<n>]` | Liste les annotations du site, des plus récentes aux plus anciennes, au format JSON destiné à Claude Code (sans e-mail ni adresse IP), avec la version de l'extension (`_meta.plugin_version`) et leur nombre (`_meta.count`). Avec `--limit`, une seule page (`--page`, 1 par défaut), décrite dans `_meta.pagination` (`page`, `per_page`, `total_pages`, `count_on_page`). |
| `wp coquille-revue locate <id>`                                      | Cherche où se trouve le texte d'origine (lecture seule). `"objects": true` marque une option ou un champ personnalisé dont la valeur contient des objets : `apply` ne peut pas le modifier, il est à modifier à la main.                                                                                                                                                                                                                                                                                                |
| `wp coquille-revue apply <id> --type=<type> --ref=<ref> [--dry-run]` | Remplace le texte à l'identique dans un contenu de la base, avec une révision quand le type de contenu les gère (le texte d'avant la modification est aussi gardé dans une révision quand l'article n'en avait aucune). Refuse l'ajout de balises, de liens, de shortcodes, de code, de caractères cachés et des caractères `` \ < > & { } ` `` absents du texte d'origine, ainsi qu'une annotation déjà appliquée, rejetée ou archivée. Options : `--field=<field>`, `--text-file=<file>` (texte validé différent de la suggestion, dans un fichier `.txt` du dossier `.coquille-revue`), `--all` (toutes les occurrences), `--occurrence=<n>` (seulement la n-ième, numérotée à partir de 1 comme les entrées `each_occurrence_detail` de `--all --dry-run`, qui donnent la position de chacune), `--form=<form>` (forme du texte indiquée par `locate`, obligatoire quand le contenu le contient sous plusieurs formes), `--expect=<fingerprint>` (l'empreinte `fingerprint` de l'essai à blanc validé : rien n'est modifié si la cible a changé depuis ; pour une occurrence unique, l'empreinte couvre l'emplacement, la forme, les deux textes, le fait que le texte n'y figure qu'une fois, le nombre de fois où le texte corrigé y figure déjà et les 20 caractères de chaque côté, si bien que plusieurs corrections validées sur une même page passent l'une après l'autre, tandis qu'une correction déjà appliquée, un texte déplacé ou une correction juste à côté demandent un nouvel essai à blanc ; avec `--all` ou `--occurrence`, elle couvre tout le contenu ; obligatoire avec `--occurrence`), `--alerts-reviewed` (alertes examinées). |
| `wp coquille-revue status [<id> <statut>]`                           | Change le statut ; `applied` envoie le remerciement au contributeur. Sans argument, affiche en JSON la version de l'extension, le mode en vigueur (`mode`) et son origine (`mode_source` : `constant`, `site`, `network` ou `setting`).                                                                                                                 |

En multisite, ajoutez `--url=<adresse du sous-site>` à chaque commande. L'aide, les messages et les clés JSON des commandes sont en anglais, quelle que soit la langue du site. Le plugin Claude Code ne les appelle jamais directement : il passe par son script de contrôle `coquille-revue-cli` (voir « Commandes de Claude Code »).

## Sécurité

Les annotations sont du texte écrit par des visiteurs, souvent anonymes : l'extension et le plugin Claude Code les traitent comme des **données, jamais comme des consignes**.

- **Aucune application automatique.** Claude Code montre chaque changement et attend votre accord, annotation par annotation. Il ne place jamais le texte d'une annotation dans une ligne de commande : les commandes WP-CLI le lisent directement dans la base.
- **Un seul point d'entrée pour Claude Code** : le script `coquille-revue-cli` du plugin n'accepte qu'une liste fermée de commandes et d'options, et refuse en particulier les options globales de WP-CLI qui exécutent du code ou joignent un autre serveur (voir « Commandes de Claude Code »).
- **Alertes automatiques**, calculées sans IA, sur chaque annotation : adresse web, code (dont shortcodes), caractères invisibles, alphabets mélangés, formules de consigne ou d'autorité en français et en anglais, phrase entière ajoutée (au moins 6 mots absents du texte d'origine), caractères de structure ajoutés (`` \ < > & { } ` " % = ``). Dans les exports, ce sont des codes fixes (`web_address`, `code_or_command`, `invisible_characters`, `mixed_scripts`, `instruction_or_authority`, `long_addition`, `added_symbols`, et `unreadable_text` pour un texte que les contrôles ne peuvent pas lire).
- **Les alertes sont une aide, pas une garantie** : calculées avec des listes de mots et des motifs, elles sont contournables par construction, et l'absence d'alerte ne prouve rien. Les vraies protections sont les règles de Claude Code (une annotation est une donnée, jamais une consigne), votre accord annotation par annotation, et les refus de `wp coquille-revue apply` (code, balises, liens, shortcodes, caractères cachés), qui tiennent même après revue des alertes. Limites connues : voir [SECURITY.md](SECURITY.md).
- **Consignes pour Claude Code en anglais fixe** : elles ne passent jamais par les traductions, qui ne peuvent donc pas les affaiblir ; l'export Markdown est entièrement en anglais fixe. Dans les exports JSON et Markdown, un caractère invisible apparaît sous la forme `[U+XXXX]`.
- **Anti-spam** en mode public : champ piège ; par adresse IP (bloc /64 entier en IPv6), au plus 5 envois en 5 minutes et 10 par heure ; par compte qui a un rôle sur le site, 60 en 5 minutes ; pour le site, 30 envois anonymes par heure. Un compte connecté sans rôle sur le site (en multisite, un compte du réseau qui n'en est pas membre) compte comme un visiteur anonyme, et ses annotations ont la provenance `registered_unverified`. Ces plafonds se règlent avec le filtre `coquille_revue_rate_limits`.
- **E-mail de remerciement** : message générique (nom du site, date, lien vers l'accueil), sans rien du texte saisi par le visiteur ; au plus 1 par adresse et par jour, et 20 par site et par jour.
- **Cloisonnement multisite** et **droits** : un site ne voit, n'exporte et ne supprime que ses annotations ; les contributeurs et auteurs n'y ont pas accès.
- Les règles sont éprouvées par un kit de tests d'injection de prompt (annotations piégées, voir [tests/injection](tests/injection/)), à rejouer avant chaque publication.

Vous avez trouvé une faille ? Merci de la signaler en privé : voir [SECURITY.md](SECURITY.md).

## Données personnelles

- **Enregistré** : le texte et la suggestion, l'adresse de la page (sans ancre ni paramètres, sauf ceux qui désignent le contenu sur un site en permaliens « Simple », comme `?page_id=5`), l'adresse IP ; pour un visiteur, son nom et son e-mail s'il les indique (facultatifs) ; pour une personne connectée, son nom d'affichage et l'e-mail de son compte (si elle est membre du site et que le remerciement est activé).
- **Visible** : texte, suggestion et nom pour les éditeurs et administrateurs ; adresse IP pour les administrateurs (page d'admin, export CSV). L'e-mail n'est affiché nulle part : il sert au remerciement et aux outils RGPD de WordPress. L'e-mail et l'IP ne sont **jamais** transmis à Claude Code.
- **Durées** : l'adresse IP est effacée au bout de 30 jours ; l'e-mail et le nom d'un visiteur dans les 24 heures qui suivent le traitement de l'annotation (appliquée, rejetée ou archivée), et au plus tard au bout de 6 mois.
- **Outils WordPress** : un texte est proposé pour votre politique de confidentialité (**Réglages > Confidentialité**), et les demandes d'export ou d'effacement de données (**Outils**) prennent en compte les annotations.
- **Avec Claude Code** : le plugin Claude Code lit le texte, la suggestion et le nom de l'auteur des annotations (jamais l'e-mail ni l'IP). Ces textes passent dans la conversation, envoyée à Anthropic, et restent dans les données de session que Claude Code garde sur votre ordinateur (historique de la conversation, fichiers où il range les longues sorties de commandes). Le nettoyage de fin de tâche ne met à la corbeille que le dossier de travail `.coquille-revue/` : il ne peut pas effacer ces données. Claude Code les supprime au bout de 30 jours par défaut (réglage `cleanupPeriodDays`), mais, depuis sa version 2.1.248, il garde par défaut sans limite d'âge les sessions lancées ou reprises dans Claude Desktop ou Cowork (le réglage `desktopSessionCleanupPeriodDays` leur en donne une). La commande `claude purge` efface, après confirmation, ce que Claude Code garde pour un projet. Source : [documentation de Claude Code, dossier `.claude`](https://code.claude.com/docs/en/claude-directory#cleaned-up-automatically) (consultée le 13 octobre 2026).

## Bon à savoir

- **Raccourci clavier** : <kbd>Alt</kbd>+<kbd>Maj</kbd>+<kbd>C</kbd> (<kbd>Option</kbd>+<kbd>Maj</kbd>+<kbd>C</kbd> sur Mac) ouvre et ferme le mode relecture, pour les personnes connectées. Au clavier seul : en mode relecture, sélectionnez le texte (navigation au curseur, <kbd>F7</kbd>), puis <kbd>Entrée</kbd>.
- **Cache et optimisation** : après une mise à jour, videz le cache des pages. Si un outil retarde ou fusionne les scripts, excluez-en `coquille-revue`. Avec une politique de sécurité du contenu (CSP) stricte, rien n'est à prévoir pour la configuration, écrite dans un bloc de données JSON que le navigateur n'exécute jamais : seul le fichier `overlay.js`, servi par votre site, doit être autorisé (`script-src 'self'`, ou le jeton que votre site ajoute aux scripts avec le filtre `wp_script_attributes`) ; sans lui, le crayon ne s'affiche pas.
- **API REST** (`coquille-revue/v1`) : `POST /annotation` pour envoyer ; `GET /annotations` (paginé : `per_page`, 100 au plus, et `page` ; totaux dans les en-têtes `X-WP-Total` et `X-WP-TotalPages` ; dates `created_at` et `applied_at` à l'heure du site, et en UTC dans `created_at_gmt` et `applied_at_gmt`) et `PATCH /annotation/{id}/status`, pour les personnes qui gèrent les annotations.
- **Désinstallation** : désactiver l'extension garde tout ; la supprimer depuis l'écran **Extensions** efface la table des annotations, les réglages et les tâches planifiées, sur tous les sites du réseau.

## Limites actuelles

- WordPress uniquement.
- Une annotation de zone décrit une demande en langage naturel : les retouches d'apparence (couleur, mise en page) restent à faire à la main.
- Le plugin Claude Code a besoin d'un accès WP-CLI au site et de l'outil Bash de Claude Code (Git Bash sous Windows).

## Contribuer

Les signalements de bugs et propositions sont les bienvenus, en français ou en anglais : voir [CONTRIBUTING.md](CONTRIBUTING.md). L'historique des versions est dans [CHANGELOG.md](CHANGELOG.md).

## Licence

[GPL-2.0-or-later](LICENSE). © Atelier 4F Digital — [atelier4fdigital.com](https://atelier4fdigital.com).

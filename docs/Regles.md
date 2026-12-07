# Règles du projet

---

## Code

* **Fonctions** : action en anglais + entité (`getLivresById`, `updateAuteur`)
* **Variables** : pas d'abréviation (`utilisateurActif`, pas `usrAct`)
* **Structure** : découper en plusieurs petites fonctions (pas de gros blocs de code)
* **Commentaires** : obligatoires sur la logique métier complexe
* **Nom des pages** : reparer par les `-` et pas des `_` 

## Git

* **Développement** : 1 branche par développeur
* **Intégration** : merge des branches dev → `release`
* **Validation** : merge `release` → `main` (si fonctionnel)
* **Nettoyage** : suppression des branches dev, nouveau départ depuis `main`/`release`

## Implémentation

* **Documentation** : tracer les étapes suivies dans `docs/implementation/<fonctionnalite>-<dev>.md` (ex. `docs/implementation/filtre-role.md`)
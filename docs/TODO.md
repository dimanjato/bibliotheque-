# TO-DO LIST — TP Webservices REST avec versions

## Binôme 1 — Modèle partagé et API REST v1

### Partie 0 — Préparation
- [x] Créer la branche Git `etape-1-webservice`.
- [x] Créer le tag `v0`.
- [x] Vérifier le démarrage de l'application.
- [x] Tester les routes existantes avec curl ou Postman.

### Partie 1 — Isoler le modèle
- [x] Créer `models/CommandeModel.php`.
- [x] Implémenter `lister()` : récupérer toutes les commandes.
- [x] Implémenter `trouver($id)` : récupérer une commande par ID.
- [x] Implémenter `creer($data)` : ajouter une commande.
- [x] Implémenter `modifier($id, $data)` : modifier une commande.
- [x] Implémenter `supprimer($id)` : supprimer une commande.
- [ ] Modifier les routes web pour utiliser le modèle.
- [x] Vérifier qu'aucune requête SQL ne reste dans les routes ou les vues.

### Partie 2 — API v1 : lecture
- [x] Créer `api/routes.php`.
- [x] Ajouter les routes `/api/v1/commandes`.
- [x] Créer `api/v1/CommandeControllerV1.php`.
- [x] Implémenter `lister()` : retourner la liste en JSON.
- [x] Implémenter `lire($id)` : retourner une commande en JSON.
- [x] Tester les réponses avec curl ou Postman.

### Partie 3 — Codes HTTP et erreurs
- [x] Créer `api/Reponse.php`.
- [ ] Implémenter les réponses JSON de succès et d'erreur.
- [ ] Gérer les erreurs 404 pour les ressources inexistantes.
- [ ] Gérer les routes API inexistantes avec une réponse JSON.
- [ ] Vérifier les codes HTTP.

### Partie 4 — Opérations CRUD
- [ ] Implémenter POST : créer une commande (201).
- [ ] Implémenter PUT : modifier une commande (200).
- [ ] Implémenter DELETE : supprimer une commande (204).
- [ ] Vérifier le corps JSON des requêtes.
- [ ] Vérifier l'existence des commandes avant modification ou suppression.
- [ ] Tester les trois opérations avec Postman ou curl.
- [ ] Vérifier que les changements apparaissent également sur les pages web.

### Partie 5 — Validation
- [ ] Ajouter `valider($data)` dans le modèle.
- [ ] Vérifier le nom du client.
- [ ] Vérifier le montant.
- [ ] Vérifier le statut autorisé.
- [ ] Vérifier le format de la date.
- [ ] Utiliser la validation dans POST et PUT.
- [ ] Utiliser la même validation dans les formulaires web.
- [ ] Tester les données invalides.

---

## Binôme 2 — API REST v2, versionnement et documentation

### Partie 6 — Comprendre le versionnement
- [ ] Étudier les changements compatibles et cassants.
- [ ] Classer les six changements proposés.
- [ ] Justifier chaque réponse dans `Suivi-TP-Webservice.md`.
- [ ] Comprendre les stratégies de versionnement.

### Partie 7 — Créer l'API v2

**Modèle et présentateurs**
- [ ] Adapter `lister()` avec les paramètres facultatifs.
- [ ] Ajouter le filtrage par statut.
- [ ] Ajouter la pagination avec LIMIT et OFFSET.
- [ ] Ajouter `compter()` pour obtenir le nombre total de commandes.
- [ ] Créer `api/v1/CommandePresenterV1.php`.
- [ ] Créer `api/v2/CommandePresenterV2.php`.
- [ ] Vérifier que la v1 conserve son format initial.

**Contrôleur v2**
- [ ] Créer `api/v2/CommandeControllerV2.php`.
- [ ] Implémenter le format `{ data, meta }`.
- [ ] Renommer `date_cmd` en `date_commande`.
- [ ] Transformer `montant` en objet `{ valeur, devise }`.
- [ ] Implémenter la pagination `?page=1&limite=10`.
- [ ] Implémenter le filtre `?statut=payee`.
- [ ] Implémenter le nouveau format d'erreur détaillé.
- [ ] Ajouter les routes `/api/v2`.
- [ ] Tester toutes les fonctionnalités de la v2.

**Tests de non-régression**
- [ ] Créer `tests/v1.sh`.
- [ ] Ajouter au moins 6 appels curl pour tester la v1.
- [ ] Enregistrer les réponses de référence.
- [ ] Créer `tests/v2.sh`.
- [ ] Tester les fonctionnalités de la v2.
- [ ] Comparer les réponses de la v1 avant et après les modifications.

### Partie 8 — Dépréciation de la v1
- [ ] Créer `api/DeprecationMiddleware.php`.
- [ ] Ajouter l'en-tête `Deprecation`.
- [ ] Ajouter l'en-tête `Sunset`.
- [ ] Ajouter l'en-tête `Link`.
- [ ] Appliquer le middleware au groupe `/api/v1`.
- [ ] Vérifier les en-têtes avec curl.

### Partie 9 — Documentation
- [ ] Créer `docs/API.md`.
- [ ] Documenter toutes les routes de la v1.
- [ ] Documenter toutes les routes de la v2.
- [ ] Ajouter les codes HTTP possibles.
- [ ] Ajouter des exemples curl et leurs réponses.
- [ ] Présenter les différences entre v1 et v2.
- [ ] Documenter les dates de dépréciation et de retrait.
- [ ] Ajouter un guide de migration v1 vers v2 (5 lignes maximum).

### Partie 10 — Facultatif
- [ ] Ajouter une route GET `/api`.
- [ ] Ajouter l'en-tête `X-API-Version`.
- [ ] Ajouter la négociation par en-tête Accept.
- [ ] Ajouter des tests automatisés PHPUnit.
- [ ] Créer une documentation OpenAPI.

---

## Travail commun — Intégration et livraison

- [ ] Définir les interfaces du modèle entre les deux binômes.
- [ ] Intégrer les routes v1 et v2.
- [ ] Vérifier que les deux versions utilisent le même modèle.
- [ ] Vérifier que la v1 fonctionne toujours sans modification de son format.
- [ ] Tester les opérations CRUD.
- [ ] Tester les erreurs HTTP.
- [ ] Tester les en-têtes de dépréciation.
- [ ] Fusionner les travaux sur Git.
- [ ] Résoudre les conflits éventuels.
- [ ] Compléter `Suivi-TP-Webservice.md`.
- [ ] Vérifier tous les livrables.
- [ ] Créer le tag final `v1.0-api`.
# Clean Architecture — Analyse & Plan d'action

Analyse du package `event_booking` à la lumière du talk **« La clean architecture : pourquoi ? Comment ? Pour qui ? »** — Nicolas DE BOOSE, AFUP Day 2020 Lille ([vidéo](https://www.youtube.com/watch?v=LTxJFQ6xmzM)), qui reprend la Clean Architecture de Robert C. Martin.

## Rappel des règles du talk

1. **Dependency Rule** : les dépendances du code source ne pointent **que vers l'intérieur**. Une couche interne ne connaît jamais une couche externe.
2. **4 couches concentriques** : `Entities` (règles métier entreprise) → `Use Cases` (règles métier applicatives) → `Interface Adapters` (controllers, presenters, gateways/repositories) → `Frameworks & Drivers` (Laravel, Eloquent, HTTP, DB).
3. **Indépendance** : le métier est indépendant du framework, de la base de données, de l'UI et des agents externes.
4. **Détails** : le framework, l'ORM, la base, le web sont des *détails* branchés en périphérie via des **ports** (interfaces) définis à l'intérieur.
5. **Screaming architecture** : la structure crie le métier, pas le framework.

## Verdict

La séparation en dossiers (`Domain`, `Application`, `Infrastructure`, `Http`) donne l'apparence d'une clean architecture, **mais la Dependency Rule est violée dans les deux sens** : le Domaine dépend du framework, et l'Application dépend de l'Infrastructure. Le cœur métier n'est pas isolable ni testable sans Laravel/Eloquent. Ce n'est pas encore une clean architecture au sens du talk.

---

## Violations & corrections

### 1. Les Entities dépendent de l'ORM — CRITIQUE
**Constat** : `Domain/Entities/Event.php` et `Booking.php` étendent `Illuminate\Database\Eloquent\Model` et utilisent `HasStates` (Spatie). La couche la plus interne dépend du framework le plus externe → dépendance qui pointe vers l'extérieur.
**Correction** :
- Créer de vraies entités métier POPO (Plain Old PHP Objects) dans `Domain/Entities`, sans héritage ni trait framework, `final`, immuables, avec le comportement métier.
- Déplacer les modèles Eloquent dans `Infrastructure/Persistence/Eloquent/Models`.
- Introduire un **Mapper** (Entity ↔ Eloquent Model) dans l'Infrastructure.
**Pourquoi** : rend le métier testable sans base et indépendant de l'ORM (règle « la BDD est un détail »).

### 2. Le port du repository vit dans l'Infrastructure — CRITIQUE
**Constat** : `EventRepositoryInterface` / `EventBookingRepositoryInterface` sont dans `Infrastructure\Persistence\Eloquent\…` et importés par les Use Cases (`Application\UseCases\...\StoreAction`). L'Application dépend donc de l'Infrastructure.
**Correction** :
- Déplacer les **interfaces** (ports) vers `Domain` (ou `Application/Ports`).
- Ne laisser que les **implémentations** (`EventRepository`) dans `Infrastructure`.
- Le binding contrat→concret dans `EventBookingServiceProvider` reste inchangé.
**Pourquoi** : c'est l'inversion de dépendance (D de SOLID) qui matérialise la Dependency Rule.

### 3. Les DTO d'entrée dépendent d'un package framework + validation
**Constat** : `EventStoringInput`, `EventBookingStoringInput`, etc. étendent `Spatie\LaravelData\Data` et portent des attributs de validation (`#[Required]`, `#[Exists]`…). La validation est une préoccupation de **livraison** (adapter HTTP), pas de règle applicative.
**Correction** :
- Faire des DTO d'entrée des objets simples `final readonly` sans dépendance framework.
- Déplacer la validation dans la couche `Http` (FormRequest / adapter) qui construit ensuite le DTO pur.
**Pourquoi** : le Use Case ne doit pas savoir comment la requête est validée ni sérialisée.

### 4. Les règles métier fuient dans l'Infrastructure et les Listeners
**Constat** :
- Les transitions d'état sont exécutées dans `EventRepository::publish/close` (Infrastructure).
- `DecreaseEventSpot`, `DecreaseBookingRemaining`, `ApplyBookingState` manipulent directement des modèles Eloquent (`decrement`, `loadMissing`) — règles métier dans des listeners branchés sur l'ORM.
- Le repository consomme le DTO applicatif (`$input->only(...)`), couplant la persistance à la forme du DTO.
**Correction** :
- Remonter les règles (transition d'état, décrément des places/reste, activation de booking) **dans les entités du Domaine** et orchestrées par les **Use Cases**.
- Le repository reçoit une **entité** (ou des primitives), pas le DTO applicatif ; il ne fait que persister.
**Pourquoi** : évite le modèle anémique ; les règles entreprise vivent dans les Entities (couche la plus stable).

### 5. Les Domain Events sont couplés à Laravel
**Constat** : `Domain/Events/TargetedEvent` & `TargetedBooking` utilisent `Dispatchable`, `InteractsWithSockets`, `SerializesModels`.
**Correction** : événements de domaine = objets purs immuables portant une entité/valeur du Domaine. Le mécanisme de dispatch (bus, listeners Laravel) reste dans l'Application/Infrastructure.
**Pourquoi** : un événement métier ne doit rien savoir du broadcasting ni de la queue.

### 6. Les States dépendent de Spatie\ModelStates
**Constat** : `Domain/States/**` étend `Spatie\ModelStates\State`, couplant le Domaine à un package et à Eloquent.
**Correction** : modéliser le pattern State en PHP pur dans le Domaine (interface + classes d'état, méthodes `canTransitionTo`). Le package Spatie devient un détail d'implémentation de persistance si conservé.
**Pourquoi** : la machine à états est une règle métier ; elle doit tenir sans framework.

---

## Cible d'arborescence

```
src/
  Domain/                      # aucune dépendance framework
    Entities/                  # POPO: Event, Booking, User (comportement métier)
    States/                    # State pattern PHP pur
    Events/                    # domain events purs
    Ports/                     # EventRepositoryInterface, EventBookingRepositoryInterface
  Application/
    UseCases/                  # orchestration, dépend de Domain/Ports uniquement
    DTO/                       # inputs final readonly, sans validation ni Spatie\Data
  Infrastructure/
    Persistence/Eloquent/
      Models/                  # modèles Eloquent (ex-"Entities")
      Repositories/            # implémentations des Ports
      Mappers/                 # Entity <-> Model
  Http/                        # Controllers, FormRequests (validation), Resources (presenters)
```

## Ordre d'exécution recommandé

1. Déplacer les interfaces de repository vers `Domain/Ports` (correction #2 — rapide, débloque la Dependency Rule).
2. Rendre les DTO d'entrée purs + déplacer la validation en `Http` (#3).
3. Découpler les Domain Events et les States du framework (#5, #6).
4. Extraire les vraies entités POPO + Mappers, migrer les modèles Eloquent en Infrastructure (#1).
5. Remonter les règles métier dans les entités/Use Cases (#4).

## Point de nuance

Le talk assume que **100 % de découplage a un coût**. Sur un package Laravel, garder Eloquent comme détail de persistance est légitime ; l'important est que **le Domaine et les Use Cases ne le voient jamais**. Les corrections #1, #2 et #4 sont les plus structurantes ; #3, #5, #6 renforcent l'isolement.

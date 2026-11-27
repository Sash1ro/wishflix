# Réponses — WishFlix

## Séance 3 — Sous le capot

Les chemins sont relatifs à `vendor/laravel/framework/src/`.

### C1 — Comment `Game` devine sa table

**Question 1 — Le `??` de `getTable`**

Chemin suivi : `Illuminate/Database/Eloquent/Model.php` → méthode `getTable`

```php
return $this->table ?? Str::snake(Str::pluralStudly(class_basename($this)));
```

Si le modèle définit une propriété `$table`, c'est elle qui est utilisée. Sinon (`$table` vaut `null`, ce qui est le cas de `Game`), Laravel calcule le nom de la table à partir du nom de la classe.

**Question 2 — Les trois étapes du calcul**

Chemin suivi : `Illuminate/Database/Eloquent/Model.php` → `getTable`, puis vérification dans Tinker

| Étape | Instruction | Résultat |
|---|---|---|
| 1 | `class_basename(App\Models\Game::class)` | `"Game"` (le nom de la classe sans son namespace) |
| 2 | `Str::pluralStudly('Game')` | `"Games"` (mis au pluriel) |
| 3 | `Str::snake('Games')` | `"games"` (en snake_case, donc en minuscules) |
| Complet | `(new App\Models\Game)->getTable()` | `"games"` |

**Question 3 — Prédiction sur papier**

Prédiction : `GameReview` → `GameReviews` → `game_reviews`.

Vérifié dans Tinker : `class_basename` donne `"GameReview"`, `Str::pluralStudly` donne `"GameReviews"`, `Str::snake` donne `"game_reviews"`. La prédiction est juste : `snake` insère un `_` devant chaque majuscule intérieure.

**Question 4 — Forcer un autre nom**

Il suffit de définir la propriété `$table` dans le modèle : comme elle n'est plus `null`, le `??` la renvoie directement.

```php
protected $table = 'mon_nom_de_table';
```

### C2 — Comment `belongsToMany` devine la table pivot

**Question 5 — Où le nom est choisi**

Chemin suivi : `Illuminate/Database/Eloquent/Concerns/HasRelationships.php` → méthode `belongsToMany`

```php
if (is_null($table)) {
    $table = $this->joiningTable($related, $instance);
}
```

Quand on ne donne pas de nom de table (le paramètre `$table` vaut `null` par défaut), Laravel le devine en appelant la méthode `joiningTable`.

**Question 6 — Les segments**

Chemin suivi : `Illuminate/Database/Eloquent/Concerns/HasRelationships.php` → méthodes `joiningTable` et `joiningTableSegment`

Le commentaire du framework dit que le nom de la table pivot est « simplement les noms des modèles en snake_case, triés par ordre alphabétique et reliés par un underscore ».

Pour `Game::platforms()`, les deux segments empilés dans `$segments` sont :
1. `'platform'` : le segment du modèle lié (`$instance->joiningTableSegment()`, avec `$instance` = une instance de `Platform`) ;
2. `'game'` : le segment du modèle courant (`$this->joiningTableSegment()`, avec `$this` = le `Game`).

`joiningTableSegment` fait `Str::snake(class_basename($this))`, donc `Platform` → `platform` et `Game` → `game`.

**Question 7 — Le tri et l'assemblage**

Chemin suivi : `Illuminate/Database/Eloquent/Concerns/HasRelationships.php` → `joiningTable`

- `sort($segments)` trie les deux segments par ordre alphabétique : `['platform', 'game']` devient `['game', 'platform']`.
- `strtolower(implode('_', $segments))` les colle avec un `_` entre eux (`implode`), puis met le tout en minuscules (`strtolower`) : `'game_platform'`.

**Question 8 — L'autre côté de la relation**

Pour `Platform::games()`, le modèle courant est `Platform` et le modèle lié est `Game` :
- avant le `sort` : `['game', 'platform']` (le modèle lié d'abord, puis le modèle courant) ;
- après le `sort` : `['game', 'platform']`.

Sans le tri, `Game::platforms()` chercherait `platform_game` et `Platform::games()` chercherait `game_platform` : deux noms différents pour la même relation. Le tri alphabétique garantit que, quel que soit le côté d'où l'on part, les deux modèles trouvent la même table, `game_platform`.

**Question 9 — Vérifier dans Tinker**

```php
(new App\Models\Game)->joiningTable(App\Models\Platform::class)
```

Résultat : `"game_platform"`. Depuis l'autre côté, `(new App\Models\Platform)->joiningTable(App\Models\Game::class)` renvoie aussi `"game_platform"`.

**Question 10 — La pivot de la wishlist**

Calcul à la main, comme `joiningTable` :
- segments : `User` → `user`, `Game` → `game`, soit `['user', 'game']` ;
- après le tri : `['game', 'user']` ;
- assemblage : `game_user`.

La convention attendra une table pivot nommée `game_user`. Vérifié dans Tinker avec `(new App\Models\User)->joiningTable(App\Models\Game::class)`, qui renvoie `"game_user"`.

### C3 — `$game->title` et `$game->category` : deux lectures, deux chemins

**Question 11 — La méthode magique**

Chemin suivi : `Illuminate/Database/Eloquent/Model.php` → méthode `__get`

```php
public function __get($key)
{
    return $this->getAttribute($key);
}
```

`Game` n'a pas besoin d'un `public $title` : comme la propriété `title` n'existe pas dans l'objet, PHP appelle automatiquement la méthode magique `__get('title')`, héritée de `Model`. Celle-ci redirige la lecture vers `getAttribute($key)`.

**Question 12 — Le tri colonne / relation**

Chemin suivi : `Illuminate/Database/Eloquent/Concerns/HasAttributes.php` → méthode `getAttribute`

- Le test qui trie les deux cas : `if ($this->hasAttribute($key))`. Il vérifie si la clé est une colonne (ou un cast/accesseur).
- Cas « colonne » : `getAttributeValue($key)` est appelée.
- Cas « relation » : si `isRelation($key)` ou `relationLoaded($key)` est vrai, `getRelationValue($key)` est appelée.
- Les valeurs des colonnes sont stockées dans la propriété tableau `$attributes` du modèle (déclarée dans `HasAttributes.php` : `protected $attributes = [];`).

**Question 13 — À vous d'appliquer**

- `$game->title` : `title` est une colonne de la table `games`, donc elle est dans `$attributes`. `hasAttribute('title')` est vrai, et `getAttribute` renvoie `getAttributeValue('title')`. Aucune requête SQL : la valeur est déjà en mémoire.
- `$game->category` : `category` n'est pas une colonne (la colonne s'appelle `category_id`), donc `hasAttribute('category')` est faux. En revanche `isRelation('category')` est vrai, car `Game` a une méthode `category()` qui renvoie une relation. `getAttribute` prend donc le chemin relation et appelle `getRelationValue('category')`.

**Question 14 — Votre méthode, appelée par le framework**

Chemin suivi : `Illuminate/Database/Eloquent/Concerns/HasAttributes.php` → `getRelationValue`, puis `getRelationshipFromMethod`

Dans ma version de Laravel, la ligne est enveloppée dans un appel supplémentaire, mais c'est bien elle :

```php
$relation = Relation::withConstraintsForNestedRelation(fn () => $this->$method());
```

Ici `$method` vaut `'category'`, donc `$this->$method()` appelle la méthode `category()` de mon modèle `Game`, celle qui fait `return $this->belongsTo(Category::class);`.

**Question 15 — Le garde-fou**

Chemin suivi : `Illuminate/Database/Eloquent/Concerns/HasAttributes.php` → `getRelationshipFromMethod`

Si la méthode ne renvoie pas un objet `Relation`, une `LogicException` est levée. Si elle renvoie `null`, le message est :

```
%s::%s must return a relationship instance, but "null" was returned. Was the "return" keyword used?
```

Par exemple : `App\Models\Game::category must return a relationship instance, but "null" was returned. Was the "return" keyword used?`

Le message suggère qu'on a probablement oublié le mot-clé `return` devant `$this->belongsTo(...)` dans la méthode de relation. Si elle renvoie autre chose que `null`, le message est plus court : `... must return a relationship instance.`

**Question 16 — La mise en mémoire**

Chemin suivi : `Illuminate/Database/Eloquent/Concerns/HasAttributes.php` → `getRelationshipFromMethod` ; `Illuminate/Database/Eloquent/Concerns/HasRelationships.php` → `relationLoaded`

Dans Tinker :
- avant la lecture : `$g->relationLoaded('category')` renvoie `false` ;
- après `$g->category` : `$g->relationLoaded('category')` renvoie `true`.

La catégorie a été chargée puis rangée dans le tableau `$relations` du modèle (`relationLoaded` vérifie simplement `array_key_exists($key, $this->relations)`). La ligne responsable est à la fin de `getRelationshipFromMethod` :

```php
return tap($relation->getResults(), function ($results) use ($method) {
    $this->setRelation($method, $results);
});
```

`getResults()` exécute la requête, et `setRelation('category', $results)` garde le résultat en mémoire.

**Question 17 — Comptez les requêtes SQL**

Dans Tinker, le compteur donne **2 requêtes** :
1. `Game::first()` : `select * from games limit 1` ;
2. la première lecture de `$g->category` : `select * from categories where categories.id = ? limit 1`.

La deuxième lecture de `category` n'ajoute aucune requête : la relation est déjà dans `$relations`, donc `getRelationValue` passe par `if ($this->relationLoaded($key)) { return $this->relations[$key]; }` et la renvoie directement depuis la mémoire.

**Question 18 — Le coût de l'accueil**

Avec 20 jeux : **21 requêtes**, soit 1 requête pour `Game::all()` + 1 requête par jeu pour charger sa catégorie (20). C'est le problème du N+1 (1 + N requêtes). Vérifié dans Tinker avec les 20 jeux de la factory : 21 requêtes.

Chaque jeu est un objet différent, donc la mise en mémoire de la question 17 ne sert à rien d'un jeu à l'autre : chacun charge sa propre catégorie.

**Question 19 — Pour finir, reformulez**

Quand la vue lit `$game->category`, PHP ne trouve pas de propriété `category` dans l'objet et appelle la méthode magique `__get('category')` de `Model.php`, qui redirige vers `getAttribute('category')` dans `HasAttributes.php`. Comme `category` n'est pas une colonne (`hasAttribute` est faux) mais une relation (`isRelation` est vrai), `getAttribute` appelle `getRelationValue`, qui regarde d'abord dans `$relations` si la catégorie est déjà chargée. Si ce n'est pas le cas, `getRelationshipFromMethod` appelle ma méthode `category()`, qui renvoie une relation `BelongsTo`, puis `getResults()` exécute la requête `select * from categories where categories.id = ? limit 1` avec le `category_id` du jeu. Enfin, `setRelation` range la catégorie obtenue dans `$relations`, pour que les lectures suivantes ne refassent pas de requête, et la vue peut afficher `->name`.

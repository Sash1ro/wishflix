# Réponses — WishFlix

## Séance 2 — Sous le capot

Les chemins sont relatifs à `vendor/laravel/framework/src/`, sauf `storage/` et `routes/` qui sont à la racine du projet.

Depuis la S3, les jeux viennent de la base : dans les vues, `$game['title']` est devenu `$game->title`. Les expériences ont été refaites sur le code actuel, le principe est identique.

### C1 — Ce que devient votre `{{ ... }}`

**Question 1 — Retrouver la vue compilée**

Chemin suivi : `storage/framework/views/41f25ebff72585d7ac3bd1f66d8e6fb6.php`, reconnu grâce au commentaire de fin de fichier `<?php /**PATH /var/www/html/resources/views/home.blade.php ENDPATH**/ ?>` (`/var/www/html` est le chemin du projet dans le conteneur Sail).

Ma ligne `{{ $game['title'] }}` est devenue :

```php
<?php echo e($game['title']); ?>
```

Par exemple dans la carte : `<article class="card movie-card game-card" aria-label="Jeu <?php echo e($game['title']); ?>">`. Avec le code actuel de la S3, c'est `<?php echo e($game->title); ?>`.

**Question 2 — Blade ou PHP ?**

Chemin suivi : le même fichier compilé, recherche de `foreach`

Le fichier compilé est du **PHP pur** : il n'y a plus aucune directive Blade. Mon `@forelse ($games as $game)` est devenu une boucle `foreach` PHP, avec une variable `$__empty_1` qui retient si la liste était vide :

```php
<?php $__empty_1 = true; $__currentLoopData = $games; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $game): ... $__empty_1 = false; ?>
<?php endforeach; ... if ($__empty_1): ?>
    <p>Aucun jeu pour le moment.</p>
<?php endif; ?>
```

Le `@empty` est devenu un `if ($__empty_1)` placé après la boucle.

**Question 3 — La fonction `e(...)`**

Chemin suivi : `Illuminate/Support/helpers.php` → fonction `e`

```php
return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', $doubleEncode);
```

La fonction native de PHP est **`htmlspecialchars`**. Elle transforme les caractères spéciaux HTML (`<`, `>`, `"`, `'`, `&`) en entités (`&lt;`, `&gt;`, `&quot;`…), pour qu'ils s'affichent comme du texte au lieu d'être interprétés par le navigateur.

Côté compilation : `Illuminate/View/Compilers/Concerns/CompilesEchos.php` → `compileRegularEchos` entoure l'expression avec le format `e(%s)`, qui est la constante `DEFAULT_ECHO_FORMAT` de `Illuminate/View/Compilers/BladeCompiler.php`.

**Question 4 — Expérience : `{{ }}` contre `{!! !!}`**

Chemin suivi : `Illuminate/View/Compilers/Concerns/CompilesEchos.php` → `compileRegularEchos` et `compileRawEchos`

J'ai mis `<script>alert("XSS")</script>` comme titre d'un jeu, puis tout remis comme avant.

- Avec `{{ $game->title }}` : le titre s'affiche **comme du texte** sur la page, aucune alerte ne s'ouvre. Dans le code source HTML, on lit `&lt;script&gt;alert(&quot;XSS&quot;)&lt;/script&gt;` : les caractères ont été échappés par `e()`.
- Avec `{!! $game->title !!}` : le code source contient la vraie balise `<script>alert("XSS")</script>`, le navigateur l'**exécute** et une fenêtre d'alerte s'ouvre.

La différence : `{{ }}` passe la valeur dans `e()`, donc dans `htmlspecialchars` (compilé en `<?php echo e(...); ?>`). `{!! !!}` affiche la valeur **brute**, sans `e()` (compilé en `<?php echo ...; ?>`). Il ne faut utiliser `{!! !!}` que pour du HTML dont on est sûr, jamais pour une donnée saisie par un utilisateur, sinon on ouvre la porte à une attaque XSS.

**Question 5 — Quand Laravel compile-t-il ?**

Chemin suivi : commande `./vendor/bin/sail artisan view:clear`, puis observation de `storage/framework/views/`

- Après `view:clear` : le dossier est **vide** (0 fichier compilé, il ne reste que `.gitignore`).
- Après le rechargement de l'accueil : **2 fichiers** sont apparus, `41f25e….php` (la vue `home.blade.php`) et `8af96f….php` (le layout `layouts/app.blade.php`).

Laravel compile une vue **au moment où elle est affichée pour la première fois**, pas à l'avance. Ensuite, il réutilise le fichier compilé, tant que le fichier `.blade.php` n'a pas été modifié.

### C2 — Qui répond à `->whereNumber('id')`

**Question 6 — Un fichier qui n'est pas une classe**

Chemin suivi : `Illuminate/Routing/CreatesRegularExpressionRouteConstraints.php` → méthode `whereNumber`

- Le mot-clé est **`trait`** : `trait CreatesRegularExpressionRouteConstraints`.
- La regex associée à `whereNumber` est **`[0-9]+`** : un ou plusieurs chiffres de 0 à 9.

```php
public function whereNumber($parameters)
{
    return $this->assignExpressionToParameters($parameters, '[0-9]+');
}
```

**Question 7 — La délégation**

Chemin suivi : `Illuminate/Routing/CreatesRegularExpressionRouteConstraints.php` → méthode `assignExpressionToParameters`

```php
return $this->where(Collection::wrap($parameters)
    ->mapWithKeys(fn ($parameter) => [$parameter => $expression])
    ->all());
```

Elle appelle en fin de compte la méthode **`where`** de la route. Elle lui passe un tableau qui associe le paramètre `id` à la regex `[0-9]+`, soit `where(['id' => '[0-9]+'])`.

**Question 8 — Le branchement du trait**

Chemin suivi : `Illuminate/Routing/Route.php` → recherche de `CreatesRegularExpressionRouteConstraints`

Il apparaît à la ligne 37, dans la classe **`Route`** (déclarée ligne 35) :

```php
use Conditionable, CreatesRegularExpressionRouteConstraints, FiltersControllerMiddleware, Macroable, ResolvesRouteDependencies;
```

Grâce à ce `use`, `whereNumber` devient une méthode de `Route`.

**Question 9 — Le rangement de la contrainte**

Chemin suivi : `Illuminate/Routing/Route.php` → méthode `where`

```php
foreach ($this->parseWhere($name, $expression) as $name => $expression) {
    $this->wheres[$name] = $expression;
}
```

La contrainte est rangée dans la propriété **`$wheres`** de la route (`public $wheres = [];`). Pour ma route, `$wheres` vaut `['id' => '[0-9]+']`.

**Question 10 — Les voisines de `whereNumber`**

Chemin suivi : `Illuminate/Routing/CreatesRegularExpressionRouteConstraints.php` → `whereAlpha`, `whereAlphaNumeric`, `whereUuid`, `whereIn`

| Méthode | Regex | Exemple accepté par `/game/{id}` |
|---|---|---|
| `whereAlpha` | `[a-zA-Z]+` (uniquement des lettres) | `/game/zelda` |
| `whereAlphaNumeric` | `[a-zA-Z0-9]+` (lettres et chiffres) | `/game/zelda2` |

Ce que je remarque chez les voisines : elles fonctionnent toutes de la même façon, en appelant `assignExpressionToParameters` avec une regex.
- `whereUuid` utilise une regex beaucoup plus longue, qui décrit le format d'un UUID (des groupes de caractères hexadécimaux séparés par des tirets) ;
- `whereIn` ne reçoit pas une regex fixe : elle la construit à partir d'une liste de valeurs, qu'elle relie avec `|` (« ou »). Par exemple `whereIn('id', ['1', '2'])` donne `1|2`.

**Question 11 — Expérience : la regex à la main**

Chemin suivi : `routes/web.php`, puis comparaison avec `whereNumber` dans le trait

J'ai remplacé `->whereNumber('id')` par `->where('id', '[0-9]+')`, puis remis `whereNumber` :
- `/game/1` répond toujours **200** ;
- `/game/abc` donne toujours une **404**.

Conclusion : `whereNumber('id')` n'est qu'un **raccourci** pour `where('id', '[0-9]+')`. Il ne fait rien de plus, il évite juste d'écrire la regex soi-même.

### C3 — De `abort(404)` à votre page 404

**Question 12 — La fonction globale `abort`**

Chemin suivi : `Illuminate/Foundation/helpers.php` → fonction `abort`

```php
app()->abort($code, $message, $headers);
```

Pour un code comme `404`, elle appelle la méthode **`abort`** sur l'objet renvoyé par **`app()`**, c'est-à-dire l'**application Laravel** (une instance de `Illuminate\Foundation\Application`). Les deux `if` du début ne concernent que le cas où `$code` est un objet réponse.

**Question 13 — Ce qui est lancé**

Chemin suivi : `Illuminate/Foundation/Application.php` → méthode `abort`

```php
if ($code == 404) {
    throw new NotFoundHttpException($message, null, 0, $headers);
}

throw new HttpException($code, $message, null, $headers);
```

- Quand le code vaut 404 : elle lance une **`NotFoundHttpException`**.
- Pour tout autre code : elle lance une **`HttpException`** avec ce code (par exemple 403 ou 500).

**Question 14 — Le gestionnaire d'erreurs**

Chemin suivi : `Illuminate/Foundation/Exceptions/Handler.php` → `renderHttpException`, puis `getHttpExceptionView`

Les deux actions faites avant de produire la réponse :
1. `$this->registerErrorViewPaths();` : enregistrer les dossiers dans lesquels chercher les vues `errors::` ;
2. `$this->getHttpExceptionView($e)` : trouver la vue d'erreur qui correspond au code.

Si une vue est trouvée, la réponse est produite avec `response()->view($view, [...], $e->getStatusCode(), ...)`.

Le nom de vue construit pour un 404 est **`errors::404`** :

```php
$view = 'errors::'.$e->getStatusCode();
```

**Question 15 — Le plan B**

Chemin suivi : `Illuminate/Foundation/Exceptions/Handler.php` → `getHttpExceptionView`

```php
$view = substr($view, 0, -2).'xx';
```

Si `errors::404` n'existe pas, cette ligne enlève les deux derniers caractères et ajoute `xx` : la vue de secours essayée est **`errors::4xx`** (une page commune à toutes les erreurs 4xx).

Si celle-là n'existe pas non plus, la méthode renvoie `null`, et `renderHttpException` produit la page d'erreur par défaut avec `convertExceptionToResponse($e)`.

**Question 16 — Les dossiers `errors::`**

Chemin suivi : `Illuminate/Foundation/Exceptions/RegisterErrorViewPaths.php` → méthode `__invoke`

```php
View::replaceNamespace('errors', (new Collection(config('view.paths')))
    ->map(fn ($path) => "{$path}/errors")
    ->push(__DIR__.'/views')
    ->all()
);
```

Le préfixe `errors::` pointe vers, dans cet ordre :
1. **`resources/views/errors`** : chaque dossier de `config('view.paths')` (chez moi, uniquement `resources/views`), suivi de `/errors` ;
2. **`Illuminate/Foundation/Exceptions/views`** : les vues d'erreur livrées avec Laravel (`401`, `403`, `404`, `500`…), ajoutées à la fin par `push`.

Mon `resources/views/errors/404.blade.php` l'emporte parce que Laravel cherche `errors::404` dans les dossiers **dans l'ordre** et s'arrête au premier fichier trouvé. Mon dossier est en premier, donc ma vue est trouvée avant celle du framework.

**Question 17 — L'URL sans route**

Chemin suivi : recherche de `could not be found` dans `Illuminate/Routing/` → `Illuminate/Routing/AbstractRouteCollection.php` → méthode `handleMatchedRoute`

```php
throw new NotFoundHttpException(sprintf(
    'The route %s could not be found.',
    $request->path()
));
```

C'est la méthode **`handleMatchedRoute`** du fichier **`AbstractRouteCollection.php`** qui lance la `NotFoundHttpException` quand aucune route ne correspond à l'URL (et qu'aucune route ne répond à cette URL avec une autre méthode HTTP). C'est la même exception qu'`abort(404)`, donc elle suit le même chemin dans `Handler.php` et affiche la même page 404 WishFlix.

**Question 18 — Expérience : un autre code d'erreur**

J'ai remplacé temporairement le 404 par un 403 dans `show`, rechargé `/game/999`, puis tout remis comme avant.

La page affichée est la page **« 403 Forbidden » de Laravel** (titre « Forbidden », code HTTP 403), et non la page WishFlix.

Pourquoi : `Application::abort(403)` lance une `HttpException` de code 403 (question 13), et `getHttpExceptionView` cherche donc la vue `errors::403` (question 14). Dans l'ordre des dossiers (question 16), Laravel regarde d'abord `resources/views/errors/`, qui ne contient que `404.blade.php`, donc rien. Il passe au dossier du framework, `Illuminate/Foundation/Exceptions/views/`, qui contient `403.blade.php` : c'est elle qui s'affiche.

**Question 19 — Pour finir, reformulez**

Quand mon contrôleur appelle `abort(404)`, la fonction globale `abort` de `Illuminate/Foundation/helpers.php` délègue à `app()->abort()`, et la méthode `abort` de `Illuminate/Foundation/Application.php` lance une `NotFoundHttpException`. Pour une URL sans route, c'est la méthode `handleMatchedRoute` de `Illuminate/Routing/AbstractRouteCollection.php` qui lance cette même exception. L'exception remonte jusqu'au gestionnaire d'erreurs `Illuminate/Foundation/Exceptions/Handler.php` : sa méthode `renderHttpException` enregistre d'abord les dossiers `errors::` grâce à `RegisterErrorViewPaths::__invoke` (mon dossier `resources/views/errors` en premier, puis celui du framework). Ensuite, `getHttpExceptionView` construit le nom `errors::404` et le trouve d'abord dans mon dossier. `renderHttpException` renvoie alors ma vue `404.blade.php` avec le code HTTP 404, et la page 404 WishFlix s'affiche.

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


## Séance 4 — N+1

Mesures faites avec la Debugbar, onglet **Queries**, sur la page d'accueil (`/`), avant la pagination : 20 jeux dans le catalogue, 6 dans « Mieux notés » et 1 jeu à la une, soit 27 cartes ou encarts qui affichent une catégorie et des plateformes.

Les 3 requêtes sur la table `sessions` sont faites par Laravel pour la session du visiteur. Elles ne dépendent pas de mon code, donc je donne les chiffres avec et sans elles.

### Avant (A3.3)

1. **Nombre de requêtes** : **61** (58 sans les requêtes de session).
2. **La requête qui se répète** : la catégorie de chaque jeu, chargée au moment où la vue lit `$game->category->name` (lazy loading), soit **27 fois** :

   ```sql
   select * from `categories` where `categories`.`id` = 4 limit 1
   ```

   Seul l'`id` change d'une requête à l'autre (1, 2, 3 ou 4), et la même catégorie est souvent rechargée plusieurs fois.

   La Debugbar montre aussi un second N+1 : les plateformes affichées sur chaque carte, chargées **27 fois** elles aussi :

   ```sql
   select `platforms`.*, `game_platform`.`game_id` as `pivot_game_id`, `game_platform`.`platform_id` as `pivot_platform_id` from `platforms` inner join `game_platform` on `platforms`.`id` = `game_platform`.`platform_id` where `game_platform`.`game_id` = ?
   ```

### Après (A4.3)

1. **Nombre de requêtes après `with('category')`** : **37** (34 sans les sessions).
   **Gain** : 24 requêtes en moins, les 27 requêtes `categories` sont remplacées par 3.
2. Comme la Debugbar montrait encore le N+1 des plateformes, j'ai aussi chargé `platforms` d'avance avec `with(['category', 'platforms'])` (étape A4.2). **Nombre de requêtes** : **13** (10 sans les sessions).
   **Gain total** : 48 requêtes en moins, soit une page qui fait environ 5 fois moins de requêtes.
3. **Ce que `with('category')` a changé dans le SQL** : au lieu d'une requête `where id = ?` par jeu, exécutée pendant la boucle de la vue, Eloquent fait **une seule requête par liste de jeux**, avant la boucle, avec tous les identifiants à la fois :

   ```sql
   select * from `categories` where `categories`.`id` in (1, 2, 3, 4)
   ```

   Il range ensuite chaque catégorie sur le bon jeu : le nombre de requêtes ne dépend plus du nombre de jeux.

## Séance 4 — Sous le capot

Les chemins sont relatifs à `vendor/laravel/framework/src/`.

### C1 — D'où vient `when()`

**Question 1 — La filière du trait**

Chemin suivi : `Illuminate/Database/Eloquent/Builder.php` → ligne `use` en haut de la classe → `Illuminate/Database/Concerns/BuildsQueries.php` → ligne `use` → `Illuminate/Conditionable/Traits/Conditionable.php` → méthode `when`

- `Illuminate/Database/Eloquent/Builder.php` ne contient pas de méthode `when`. En haut de la classe, la ligne `use BuildsQueries, ForwardsCalls, QueriesRelationships` branche le trait `BuildsQueries`.
- `Illuminate/Database/Concerns/BuildsQueries.php` (`trait BuildsQueries`) contient lui-même `use Conditionable;`.
- `when` (et `unless`) vivent enfin dans **`Illuminate/Conditionable/Traits/Conditionable.php`** (`trait Conditionable`).

La chaîne complète : **`Eloquent\Builder` → `use BuildsQueries` → `use Conditionable` → `Conditionable::when`**.

**Question 2 — Le cœur de `when`**

Chemin suivi : `Illuminate/Conditionable/Traits/Conditionable.php` → méthode `when`

```php
if ($value) {
    return $callback($this, $value) ?? $this;
} elseif ($default) {
    return $default($this, $value) ?? $this;
}

return $this;
```

Quand la valeur est « falsy » (`null`, chaîne vide, `0`, `false`) et qu'il n'y a pas de `$default`, `when` ne fait rien et **renvoie `$this`**, c'est-à-dire la requête elle-même, inchangée.

C'est pour ça que `->when(null, …)->orderByDesc(…)` continue sans erreur : `when` renvoie toujours un objet requête (`Builder`), donc on peut enchaîner la méthode suivante dessus, exactement comme si le `when` n'était pas là.

**Question 3 — Le `??` du callback**

Chemin suivi : `Illuminate/Conditionable/Traits/Conditionable.php` → méthode `when`, ligne `return $callback($this, $value) ?? $this;`

Ma closure `fn ($query, $id) => …` reçoit **deux arguments** :
1. `$this` → **la requête en cours** (le `Builder`), qui arrive dans `$query` ;
2. `$value` → **la valeur testée**, ici `$request->query('category')`, qui arrive dans `$id`.

Si la closure ne renvoie rien (une fonction classique sans `return` renvoie `null`), le `?? $this` prend le relais : `when` renvoie quand même la requête. Comme `where()` modifie la requête directement, le filtre ajouté dans la closure est bien conservé, et la chaîne continue.

**Question 4 — À vous d'appliquer**

Prédiction : la valeur est `null`, donc `when` ne fait rien et le `where('rating', '>', 9)` n'est **pas** ajouté. Il ne reste que le premier `where` :

```sql
select * from `games` where `featured` = ?
```

Le `toSql()` réel dans Tinker :

```sql
select * from `games` where `featured` = ?
```

La prédiction est juste. Pour comparer, avec `when(true, …)` à la place de `when(null, …)`, Tinker donne `select * from games where featured = ? and rating > ?`.

### C2 — Comment `paginate()` fabrique les pages

**Question 5 — La méthode**

Chemin suivi : `Illuminate/Database/Eloquent/Builder.php` → méthode `paginate` (ligne 1177 dans ma version)

```php
$page = $page ?: Paginator::resolveCurrentPage($pageName);
$total = value($total) ?? $this->toBase()->getCountForPagination();
...
$results = $total
    ? $this->forPage($page, $perPage)->get($columns)
    : $this->model->newCollection();
```

- **`Paginator::resolveCurrentPage($pageName)`** : trouve le **numéro de la page demandée**, en lisant le paramètre `?page=` de l'URL (1 par défaut, ou si la valeur n'est pas un entier valide). La lecture se fait dans `Illuminate/Pagination/PaginationState.php`, avec `$app['request']->input($pageName)`.
- **`getCountForPagination()`** : exécute un `select count(*)` pour connaître le **nombre total de jeux** qui correspondent à la requête, ce qui permet de calculer le nombre de pages.
- **`forPage($page, $perPage)`** : ajoute à la requête les clauses `limit` et `offset` pour ne récupérer **que les jeux de la page demandée**.

**Question 6 — Le comptage**

Dans Tinker, `Game::paginate(5)` puis `count(DB::getQueryLog())` donne **2 requêtes** :

```sql
select count(*) as `aggregate` from `games`
select * from `games` limit 5 offset 0
```

Sur l'accueil, la Debugbar montre les mêmes deux requêtes, avec les filtres. Par exemple, pour `/?category=4&page=2` :

```sql
select count(*) as `aggregate` from `games` where `category_id` = '4'
select * from `games` where `category_id` = '4' limit 9 offset 9
```

**Question 7 — `forPage`, la clause qui borne**

Chemin suivi : `Illuminate/Database/Query/Builder.php` → méthode `forPage`

```php
public function forPage($page, $perPage = 15)
{
    return $this->offset(($page - 1) * $perPage)->limit($perPage);
}
```

Elle produit une clause **`limit`** (le nombre de lignes à prendre) et une clause **`offset`** (le nombre de lignes à sauter).

Pour `?page=3` avec 5 jeux par page :
- `limit` = `$perPage` = **5** ;
- `offset` = `(3 - 1) × 5` = **10** (on saute les 10 jeux des pages 1 et 2).

Vérifié dans Tinker : `Game::query()->forPage(3, 5)->toSql()` donne `select * from games limit 5 offset 10`.

**Question 8 — L'objet paginé**

Dans Tinker, avec `$p = App\Models\Game::paginate(5)` :

| Méthode | Valeur sur ma base |
|---|---|
| `$p->total()` | **20** (le nombre total de jeux) |
| `$p->currentPage()` | **1** (pas de `?page=` dans Tinker, donc la page par défaut) |
| `$p->lastPage()` | **4** (20 jeux ÷ 5 par page) |
| `$p->perPage()` | **5** |

La classe de `$p` (`get_class($p)`) est **`Illuminate\Pagination\LengthAwarePaginator`**. Elle est créée par la méthode `paginator` de `Illuminate/Database/Concerns/BuildsQueries.php`. « LengthAware » veut dire qu'elle connaît le nombre total d'éléments, grâce au `count(*)`.

**Question 9 — Pour finir, reformulez**

Quand le navigateur demande `/?page=2`, la route appelle `GameController::index`, qui construit la requête et appelle `paginate(5)` dans `Illuminate/Database/Eloquent/Builder.php`. `Paginator::resolveCurrentPage` lit `?page=2` dans la requête HTTP et renvoie 2, puis `getCountForPagination` exécute `select count(*)` pour connaître le total de jeux. Ensuite `forPage(2, 5)`, dans `Illuminate/Database/Query/Builder.php`, ajoute `limit 5 offset 5`, et `get()` exécute la requête qui ne ramène que les 5 jeux de la page 2. `paginate` range ces 5 jeux, le total, le nombre par page et la page courante dans un objet `LengthAwarePaginator`, que la vue parcourt avec `@forelse` comme une Collection. Enfin, `{{ $games->links() }}` utilise le total et la page courante pour générer les liens numérotés vers les autres pages.

## Séance 5 — Sous le capot

**C1 — Qui refuse la requête sans jeton ?**

Chemin suivi : `Illuminate/Foundation/Http/Middleware/ValidateCsrfToken.php` → classe parente `PreventRequestForgery.php` → `handle()`, `isReading()`, `hasValidOrigin()`, `tokensMatch()`, `getTokenFromRequest()`.

Dans Laravel 13, `ValidateCsrfToken` (et `VerifyCsrfToken`) sont vides et héritent de `PreventRequestForgery`, qui contient tout le code. `handle()` laisse passer la requête si **une seule** de ces conditions est vraie :

1. `isReading()` : la méthode est `GET`, `HEAD` ou `OPTIONS` ;
2. `runningUnitTests()` : on est dans les tests automatiques ;
3. `inExceptArray()` : l'URL fait partie des exceptions déclarées ;
4. `hasValidOrigin()` : le navigateur envoie l'en-tête `Sec-Fetch-Site: same-origin`, donc le formulaire vient du même site ;
5. `tokensMatch()` : le jeton envoyé est égal à celui de la session.

Sinon, elle lance une `TokenMismatchException`, que `Illuminate/Foundation/Exceptions/Handler.php` transforme en `HttpException(419)` : c'est l'erreur 419.

**Pourquoi un GET n'est jamais vérifié ?** Un GET sert à lire, il ne doit rien modifier. Une attaque CSRF cherche à faire exécuter une action (créer, modifier, supprimer) à la place de l'utilisateur, ce qui passe par un POST, un PUT ou un DELETE. Lire une page ne présente pas ce risque, donc `isReading()` laisse passer les GET sans contrôle.

**D'où vient le jeton comparé à `_token` ?** `getTokenFromRequest()` lit le jeton envoyé : le champ `_token` du formulaire (écrit par `@csrf`), sinon l'en-tête `X-CSRF-TOKEN`, sinon l'en-tête `X-XSRF-TOKEN`. `tokensMatch()` le compare avec `hash_equals()` à `$request->session()->token()`, c'est-à-dire la valeur `_token` stockée dans la session de l'utilisateur. Cette valeur est créée par `regenerateToken()` dans `Illuminate/Session/Store.php` (`Str::random(40)`). `@csrf` affiche ce même jeton dans un champ caché, en passant par `csrf_field()` puis `csrf_token()`.

Vérifié avec curl : un POST sans jeton donne **419**. Avec l'en-tête `Sec-Fetch-Site: same-origin`, il passe (**302**), et avec `Sec-Fetch-Site: cross-site`, il redonne **419**.

**C2 — Comment `_method=PUT` devient un PUT ?**

Chemin suivi : `vendor/symfony/http-foundation/Request.php` → `getMethod()` et `enableHttpMethodParameterOverride()`. Laravel l'active dans `Illuminate/Http/Request.php` (`capture()`) et dans `Illuminate/Foundation/Http/Kernel.php` (`handle()`).

Le navigateur ne sait envoyer que des GET et des POST depuis un formulaire. `@method('PUT')` ajoute donc un champ caché `_method` avec la valeur `PUT`. Ensuite, `getMethod()` procède ainsi :

1. Elle lit la vraie méthode HTTP (`REQUEST_METHOD`). **Si ce n'est pas un POST, elle la renvoie telle quelle et s'arrête.**
2. Pour un POST, elle regarde l'en-tête `X-HTTP-METHOD-OVERRIDE`, puis, si `$httpMethodParameterOverride` est activé, le champ `_method`.
3. Elle met la valeur en majuscules. Si c'est `GET`, `HEAD`, `CONNECT` ou `TRACE`, elle l'ignore et garde `POST`.
4. Sinon, la méthode devient `PUT` (ou `DELETE`), et c'est elle que le routeur utilise pour choisir la route.

**À quelle condition `_method` est-il pris en compte ?** Il faut que la requête soit un **POST** et que l'option `httpMethodParameterOverride` soit activée. Par défaut elle vaut `false` dans Symfony, mais Laravel appelle `enableHttpMethodParameterOverride()` au démarrage de chaque requête.

**Et un GET avec `_method=DELETE` ?** Il reste un GET : `getMethod()` s'arrête à l'étape 1. Vérifié : `GET /games/1?_method=DELETE` renvoie **405 Method Not Allowed**, parce que l'URL `games/{game}` n'accepte que PUT, PATCH et DELETE. Heureusement : sinon, un simple lien `<a href="/games/1?_method=DELETE">` ou une image suffirait à supprimer un jeu, et en plus sans contrôle CSRF, puisque les GET ne sont pas vérifiés.

**C3 — Comment `{game}` devient un `Game` ?**

Chemin suivi : middleware `SubstituteBindings` → `Illuminate/Routing/Router.php` (`substituteImplicitBindings()`) → `Illuminate/Routing/ImplicitRouteBinding.php` (`resolveForRoute()`) → `Illuminate/Database/Eloquent/Model.php` (`resolveRouteBinding()`, `resolveRouteBindingQuery()`) → `Illuminate/Foundation/Exceptions/Handler.php` (`prepareException()`).

**Comment Laravel sait-il que le paramètre est un modèle ?** `resolveForRoute()` parcourt les paramètres de la méthode du contrôleur avec `$route->signatureParameters(['subClass' => UrlRoutable::class])`. Il ne garde que ceux dont le type implémente l'interface `UrlRoutable`, ce que fait `Model`, donc `Game`. Puis `getParameterName()` cherche dans l'URI un paramètre **du même nom** : `{game}` pour `$game`. Si les noms ne correspondent pas, il passe au suivant (`continue`), et Laravel injecte un `Game` vide.

**Quelle méthode charge l'enregistrement ?** `resolveForRoute()` crée un `Game` vide avec le conteneur, puis appelle `$instance->resolveRouteBinding($valeur)`. Dans `Model.php`, `resolveRouteBinding()` appelle `resolveRouteBindingQuery()`, qui fait `where(getRouteKeyName(), $valeur)`. `getRouteKeyName()` renvoie la clé primaire `id`. Enfin, `->first()` exécute la requête. Au final, c'est `Game::where('id', 5)->first()`. Ensuite, `$route->setParameter('game', $model)` remplace la chaîne `"5"` par l'objet `Game`.

**Quelle exception produit la 404 ?** Si `first()` renvoie `null`, `resolveForRoute()` lance une `ModelNotFoundException`. Dans `Handler.php`, la méthode `prepareException()` la transforme en `NotFoundHttpException`, qui donne la page 404. C'est exactement ce que faisait `findOrFail()`. Vérifié : `/games/999/edit` renvoie **404**.

## Séance 6 — Sous le capot

**C1 — Qui vous renvoie vers `/login` ?**

Chemin suivi : `Illuminate/Auth/Middleware/Authenticate.php` → `handle()` → `authenticate()` → `unauthenticated()`, puis `Illuminate/Foundation/Exceptions/Handler.php` → `unauthenticated()`, et `Illuminate/Foundation/Configuration/ApplicationBuilder.php` pour la route `login`.

`handle()` appelle `authenticate()`, qui demande à chaque guard si un utilisateur est connecté (`$this->auth->guard($guard)->check()`). Si oui, la requête continue vers le contrôleur. Sinon, `unauthenticated()` est appelée.

**Quelle exception le middleware lance-t-il ?** `unauthenticated()` lance une **`AuthenticationException`**. Pour une requête normale, elle contient l'URL de redirection (`redirectTo()`) ; pour une requête qui attend du JSON, cette URL vaut `null`.

**Où est-elle transformée en redirection ?** Dans `Handler.php`, `render()` reconnaît une `AuthenticationException` et appelle `unauthenticated()`, qui renvoie `redirect()->guest($redirectTo)`. `guest()` mémorise en session l'URL demandée au départ : c'est elle que `redirect()->intended()` réutilise après la connexion (étape A2.1).

**Pourquoi la route de connexion doit-elle s'appeler `login` ?** Dans `ApplicationBuilder.php`, Laravel configure par défaut la redirection des invités avec `redirectGuestsTo(fn () => route('login'))`. Il cherche la route **par son nom** : si elle s'appelait autrement, `route('login')` lancerait une erreur « Route [login] not defined ».

**Que reçoit une requête qui attend du JSON ?** `Handler::unauthenticated()` teste `shouldReturnJson()` et renvoie `response()->json(['message' => 'Unauthenticated.'], 401)`, sans redirection. Vérifié avec curl et l'en-tête `Accept: application/json` : `/games/create` renvoie **401**.

**C2 — Comment `Auth::attempt()` vérifie le mot de passe ?**

Chemin suivi : `app/Http/Requests/Auth/LoginRequest.php` (`authenticate()` → `Auth::attempt()`) → `Illuminate/Auth/SessionGuard.php` (`attempt()`, `hasValidCredentials()`) → `Illuminate/Auth/EloquentUserProvider.php` (`retrieveByCredentials()`, `validateCredentials()`).

**Dans quel ordre ?**

1. **L'utilisateur est cherché d'abord.** `attempt()` appelle `$this->provider->retrieveByCredentials($credentials)`. Cette méthode **retire du tableau** toutes les clés qui contiennent `password`, puis ajoute un `where()` par identifiant restant et exécute `first()`. Concrètement : `User::where('email', 'demo@wishflix.com')->first()`. Le mot de passe ne peut pas servir à chercher, puisqu'il est stocké haché.
2. **Le mot de passe est vérifié ensuite.** `hasValidCredentials()` renvoie `false` si aucun utilisateur n'a été trouvé, sinon elle appelle `$this->provider->validateCredentials($user, $credentials)`.

**Quelle méthode compare la saisie à l'empreinte ?** `validateCredentials()` récupère l'empreinte avec `$user->getAuthPassword()`, puis appelle **`$this->hasher->check($plain, $hashed)`**, c'est-à-dire `Hash::check()` (étape A3.1). Elle hache la saisie avec le même sel et compare les deux empreintes.

**Que fait `attempt()` quand les identifiants sont bons ?** Elle appelle `rehashPasswordIfRequired()` (pour refaire l'empreinte si l'algorithme ou son coût a changé), puis **`$this->login($user, $remember)`**, qui enregistre l'id de l'utilisateur dans la session et, si « Se souvenir de moi » est coché, crée le cookie `remember_token`. Elle renvoie ensuite `true`.

Tout le code est enveloppé dans `$this->timebox->call(...)` : la réponse prend toujours le même temps minimum, que l'email existe ou non. Un attaquant ne peut donc pas deviner quels emails sont inscrits en mesurant le temps de réponse.

**C3 — Où la valeur liée quitte-t-elle le SQL ?**

Chemin suivi : `Illuminate/Database/Connection.php` → `select()` → `prepare()` → `bindValues()` → `execute()`.

`select()` travaille en trois temps sur la variable `$statement` :

1. `$this->getPdoForSelect($useReadPdo)->prepare($query)` envoie à la base **uniquement le texte SQL avec ses `?`** : `SELECT id, title, rating FROM games WHERE title LIKE ?`. La base analyse la requête et fige sa structure.
2. `$this->bindValues($statement, $this->prepareBindings($bindings))` parcourt les valeurs et appelle, pour chacune, `$statement->bindValue(position, valeur, type)`, avec le type `PDO::PARAM_INT` pour un entier et `PDO::PARAM_STR` sinon.
3. `$statement->execute()` lance la requête, puis `fetchAll()` récupère les lignes.

**À quel moment le texte SQL est-il envoyé, et à quel moment les valeurs ?** Le texte SQL part au `prepare()`, **avant** les valeurs. Les valeurs sont transmises **à part**, par `bindValue()`, puis utilisées à l'`execute()`.

**Quelle classe PHP fait le travail ?** **`PDOStatement`**, de l'extension PDO de PHP (pas Laravel) : c'est elle qui fournit `bindValue()` et `execute()`. `prepare()` est une méthode de la classe `PDO`.

**Pourquoi une apostrophe ne peut-elle plus fermer la chaîne SQL ?** La structure de la requête a déjà été analysée au `prepare()`, avant que la valeur n'arrive. La valeur ne fait jamais partie du texte SQL : la base la traite toujours comme une donnée. Avec `zzz' UNION SELECT id, email, password FROM users -- x`, toute la chaîne, apostrophe comprise, devient le texte cherché dans `title` ; aucun jeu ne s'appelle ainsi, d'où `[]`. Dans la version vulnérable, au contraire, `$q` était collé dans le texte SQL **avant** l'envoi, donc l'apostrophe fermait la chaîne et le `UNION` devenait du code.

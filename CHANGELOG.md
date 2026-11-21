# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0]

Initial release of `crustum/scrutator` (`Crustum\Scrutator`).

CakePHP 5 introspection library: walk app and plugin code, collect typed components, and fire per-item / per-collection callbacks.

### Added

- `Scrutator` engine with per-item (`onRoute()`, `onControllerAction()`, `onEntity()`, `onEnum()`, `onBroadcastEvent()`, `onBroadcastChannel()`, `onEnvironmentVariable()`, `onInertiaSharedData()`) and per-collection (`onRoutes()`, `onControllerActions()`, `onEntities()`, `onEnums()`, `onBroadcastEvents()`, `onBroadcastChannels()`, `onEnvironmentVariables()`, `onFormValidators()`) hooks, executed with `walk()`; resolved from the Cake container with `setAppPaths()` / `setBasePaths()` discovery roots
- Typed components (`src/Component/`): `Route`, `ControllerAction`, `Entity`, `Enum`, `BroadcastEvent`, `BroadcastChannel`, `EnvironmentVariable`, `InertiaSharedData`, `Validator`, plus `JsonResponse`, `JsonApiResponse`, `ResourceResponse`, and `InertiaResponse` shapes
- Collectors (`src/Collector/`): Route (Cake router ground truth, declared defaults only), ControllerAction, Entity (entity-first discovery, table associations behind the entity), Enum, BroadcastEvent (via `BroadcastableInterface`), BroadcastChannel (via Broadcasting engine registry), EnvironmentVariable (first `.env` across base paths), InertiaSharedData, and Form (`Cake\Form::rules()`, collection-only)
- Lazy enum meta (`Component\Enum::meta()`): no-argument method results keyed by case name then method name, resolved only on demand
- Ignore markers via Investigator `Markers`: marked entities, enums, events, channels, forms, controller classes/actions (and their routes) are skipped; conditions resolve as Cake `Configure` keys or `[class, method]` callables
- Parser-based `Support\Inventory` scan with disk cache, plus `Support\Config`, `Support\Verb`, `Support\EnumMeta`, `Support\RouteParameter`, `Support\RouteBindingResolver`, `Support\AnalyzesRoutesTrait`, and `Trait\HasFilePathTrait`
- Validation rules (`Validation\Rule`, `Validation\EnumRule`) on Cake validation
- Plugin bootstrap, config (`config/scrutator.php`), and `ScrutatorPlugin::services()` sharing the Investigator graph and wiring all collectors, with `BroadcasterInterface` bound to the ambient default broadcaster
- Standalone `Manifest\ScrutatorManifest` provider: plugin manifest without a hard `crustum/plugin-manifest` dependency
- Public docs: `docs/index.md`, `docs/Versions.md`

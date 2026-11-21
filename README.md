# CakePHP Scrutator Plugin

The **Scrutator** plugin is a powerful introspection library for CakePHP applications. It walks through your codebase and collects detailed information about your application's components, including routes, controller actions, entities, enums, broadcast events, broadcast channels, environment variables, form validators, and Inertia.js shared data.

With Scrutator, you register callbacks that fire as each component is discovered. Each callback receives a detailed data transfer object (DTO) that you can decide what to do with. Discovery covers the host app and loaded plugins, and collectors are built on the sibling Investigator and Broadcasting packages.

## Requirements

* PHP 8.4+

See [Versions.md](docs/Versions.md) for the supported CakePHP versions.

## Documentation

For documentation, as well as tutorials, see the [docs](docs/index.md) directory of this repository.

## License

Licensed under the [MIT](http://www.opensource.org/licenses/mit-license.php) License. Redistributions of the source code included in this repository must retain the copyright notice found in each file.

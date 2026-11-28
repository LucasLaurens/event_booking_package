# Event Booking

Event publishing and booking for Laravel applications: owners publish events, participants book a spot, pay a deposit, cancel within clear rules, and every refund due is handed back through the host's payment provider.

The package holds the rules, payments included; your application keeps its users, routes, controllers and the adapter to its payment provider.

The package is installed from GitHub, not Packagist:

```bash
composer config repositories.event-booking vcs https://github.com/LucasLaurens/event_booking_package
composer require lucaslaurens/event_booking_package:^1.1
php artisan vendor:publish --tag=event-booking-config --tag=event-booking-migrations
php artisan migrate
```

Then schedule `event-booking:sweep` hourly (see [Installation](docs/installation.md)).

## Documentation

- [Introduction](docs/introduction.md): the domain in a few lines
- [Installation](docs/installation.md): requirements, publishing, scheduling
- [Configuration](docs/configuration.md): every setting
- [Get started](docs/get_started.md): create, publish, book, pay, cancel
- [Transitions](docs/transitions.md): the event and booking state machines
- [Actions](docs/actions.md): every action, who may call it, what it returns, what it refuses
- [Payments](docs/payments.md): starting payments, reporting their outcome, writing a payment provider adapter
- [Events](docs/events.md): the domain events to listen to
- [Authorization](docs/authorization.md): actors and policies
- [Querying](docs/querying.md): reading events, responses and resources
- [Storage](docs/storage.md): the tables, their columns and indexes

Vocabulary: [GLOSSARY.md](GLOSSARY.md). Architecture decisions: [docs/adr](docs/adr).

## Contributing and security

See [CONTRIBUTING.md](CONTRIBUTING.md) and [SECURITY.md](SECURITY.md).

## License

MIT, see [LICENSE](LICENSE).

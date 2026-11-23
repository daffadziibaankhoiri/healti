# Graph Report - healti  (2026-11-19)

## Corpus Check
- Corpus is ~9,898 words - fits in a single context window. You may not need a graph.

## Summary
- 206 nodes · 222 edges · 27 communities (10 shown, 17 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 4 edges (avg confidence: 0.8)
- Token cost: 51,374 input · 0 output

## Community Hubs (Navigation)
- Composer Package Manifest
- NPM Frontend Dependencies
- Database Migrations
- User Model & Seeding
- Docker App Service
- Laravel Boost & Docs
- MariaDB Container
- User Factory & DB Config
- App Bootstrap & Entry
- Composer Scripts
- PHP Dev Dependencies
- Composer Plugin Config
- Service Provider
- Feature Tests
- Unit Tests
- Base Controller

## God Nodes (most connected - your core abstractions)
1. `scripts` - 9 edges
2. `User` - 8 edges
3. `require-dev` - 8 edges
4. `app` - 6 edges
5. `db` - 6 edges
6. `Laravel Framework` - 6 edges
7. `AppServiceProvider` - 5 edges
8. `environment` - 5 edges
9. `config` - 5 edges
10. `UserFactory` - 5 edges

## Surprising Connections (you probably didn't know these)
- `robots.txt: allow all crawlers` --conceptually_related_to--> `Laravel Framework`  [INFERRED]
  public/robots.txt → README.md
- `Laravel Boost Guidelines (CLAUDE.md)` --semantically_similar_to--> `Laravel Boost Guidelines (AGENTS.md)`  [INFERRED] [semantically similar]
  CLAUDE.md → AGENTS.md
- `Agentic Development with Laravel Boost` --semantically_similar_to--> `Agent Setup: Install Laravel Boost`  [INFERRED] [semantically similar]
  README.md → AGENTS.md
- `Laravel Boost Guidelines (AGENTS.md)` --conceptually_related_to--> `Laravel Framework`  [INFERRED]
  AGENTS.md → README.md
- `ExampleTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Feature/ExampleTest.php → tests/TestCase.php

## Import Cycles
- None detected.

## Hyperedges (group relationships)
- **Laravel Boost agent bootstrap flow** — agents_laravel_boost_guidelines, claude_laravel_boost_guidelines, agents_agent_setup, agents_laravel_boost, readme_agentic_development [INFERRED 0.85]

## Communities (27 total, 17 thin omitted)

### Community 0 - "Composer Package Manifest"
Cohesion: 0.08
Nodes (23): autoload, autoload-dev, psr-4, psr-4, description, extra, laravel, keywords (+15 more)

### Community 1 - "NPM Frontend Dependencies"
Cohesion: 0.13
Nodes (20): devDependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0, vite@^8.0.0, optionalDependencies, @laravel/multiplex@^0.4.1 (+12 more)

### Community 2 - "Database Migrations"
Cohesion: 0.16
Nodes (8): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 4 - "Docker App Service"
Cohesion: 0.14
Nodes (13): build, depends_on, environment, ports, volumes, condition, db, PHP_CLI_SERVER_WORKERS (+5 more)

### Community 5 - "Laravel Boost & Docs"
Cohesion: 0.18
Nodes (12): Laravel Boost (laravel/boost), Laravel Boost Guidelines (AGENTS.md), php.new Installer (PHP 8.5), Prerequisites: PHP and Composer, Laravel Boost Guidelines (CLAUDE.md), robots.txt: allow all crawlers, Agentic Development with Laravel Boost, Contributing, Code of Conduct and Security Policy (+4 more)

### Community 6 - "MariaDB Container"
Cohesion: 0.15
Nodes (13): environment, healthcheck, image, ports, volumes, MARIADB_DATABASE, MARIADB_PASSWORD, MARIADB_ROOT_PASSWORD (+5 more)

### Community 8 - "App Bootstrap & Entry"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 9 - "Composer Scripts"
Cohesion: 0.22
Nodes (9): scripts, dev, post-autoload-dump, post-create-project-cmd, post-root-package-install, post-update-cmd, pre-package-uninstall, setup (+1 more)

### Community 10 - "PHP Dev Dependencies"
Cohesion: 0.25
Nodes (8): require-dev, fakerphp/faker, laravel/pail, laravel/pao, laravel/pint, mockery/mockery, nunomaduro/collision, phpunit/phpunit

### Community 11 - "Composer Plugin Config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

## Knowledge Gaps
- **6 isolated node(s):** `php.new Installer (PHP 8.5)`, `Laravel Core Features (routing, DI container, session/cache, Eloquent ORM, migrations, queues, broadcasting)`, `Learning Resources (Laravel Docs, Laracasts, Laravel Learn)`, `MIT License`, `Contributing, Code of Conduct and Security Policy` (+1 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 105 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **17 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `scripts` connect `Composer Scripts` to `Composer Package Manifest`?**
  _High betweenness centrality (0.016) - this node is a cross-community bridge._
- **What connects `php.new Installer (PHP 8.5)`, `Laravel Core Features (routing, DI container, session/cache, Eloquent ORM, migrations, queues, broadcasting)`, `Learning Resources (Laravel Docs, Laracasts, Laravel Learn)` to the rest of the system?**
  _6 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Composer Package Manifest` be split into smaller, more focused modules?**
  _Cohesion score 0.08333333333333333 - nodes in this community are weakly interconnected._
- **Why does `require-dev` connect `PHP Dev Dependencies` to `Composer Package Manifest`?**
  _High betweenness centrality (0.014) - this node is a cross-community bridge._
- **Should `NPM Frontend Dependencies` be split into smaller, more focused modules?**
  _Cohesion score 0.12554112554112554 - nodes in this community are weakly interconnected._
- **Why does `config` connect `Composer Plugin Config` to `Composer Package Manifest`?**
  _High betweenness centrality (0.012) - this node is a cross-community bridge._
- **Should `Docker App Service` be split into smaller, more focused modules?**
  _Cohesion score 0.14285714285714285 - nodes in this community are weakly interconnected._
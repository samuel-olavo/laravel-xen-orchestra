# Changelog

## 1.4.0 � Unreleased

Laravel Xen Orchestra 1.4.0 targets [XO 6.12.0](https://github.com/vatesfr/xen-orchestra/commit/e1d28b043aad08bc32f95ecd3073a515fe5b5fab) and REST API 0.45.1.

- Manage passwords, OTP and individual authentication tokens.
- Check backup health, delete archives in batches and browse or restore XO configuration backups.
- Run pool prechecks, recover individual items, and edit, upgrade or delete proxies.
- Convert VMs to templates, eject CDs, manage VLAN trunks, change MAC addresses and remove or forget PIFs.
- Read audit records with the optional audit plugin. Compare local Swagger exports with the new PHP tool.

XO 6.12 rejects passwords in user PATCH requests. Use `changePassword()` instead. Changing a MAC creates a new VIF ID. Use the replacement ID returned by XO. For disk uploads use format=raw, vhd or qcow2 instead of the deprecated raw flag.

The supplied export contains 336 active operations. Tests use a fake transport. No live appliance was used.

## 1.3.0 — 2026-12-07

Targets Xen Orchestra 6.11.0 / REST API 0.43.1, revision `ed86fbec1730ed7a1668e695f9649f117b6aa9e0`.

### Added

- Backup file/partition browsing and streamed ZIP/TGZ file downloads with encoded IDs and repeated path parameters.
- Creation, updates and deletion of backup jobs and schedules.
- V2V status/inventory helpers and VMware VM imports into pools.
- Rolling pool update resumption, host management IP moves and ISO import from URL.
- Proxy health and updater state reads.
- Browser media collection, ejection and insertion of existing ISO sessions.
- SDN global private network creation across pools.
- Pinned inventory of 303 non-deprecated controller routes plus eight plugin-specific routes.

### Compatibility and validation

Existing PHP method signatures are unchanged. XO 6.11 now attempts to restore pending state when finalizing rolling updates by default; `force: true` skips restoration. Proxy URLs no longer contain connection information. Review the [1.3 migration guide](docs/usage-1.3.md) before upgrading automation.

Tests use PHP 8.4.26 and a fake HTTP transport. No live-appliance integration tests were performed. See [coverage](docs/rest-api-0.43.md) and [release notes](docs/releases/v1.3.0.md).

Upstream: [XO 6.11 announcement](https://xen-orchestra.com/blog/xen-orchestra-6-11/). Thank you to the Vates and Xen Orchestra team and the community for their continued work and feedback.

## 1.2.0 — 2026-10-30

Targets Xen Orchestra 6.10.0 / REST API 0.41.1, revision `b477167b41f2ac401e7d8c852c139566b9fe756e`.

### Added

- Plugin collection/model: list, inspect, update autoload, replace/clear configuration, load, unload and test.
- Eight host storage probe helpers for NFS, ZFS, HBA and iSCSI, preserving synchronous results and asynchronous tasks.
- Route inventory for all 280 non-deprecated controller routes.
- Regression coverage and examples for VMDK exports, new SSE collections, migration CPU-check options, insecure NBD, role privileges and template disk removal.

### Compatibility and validation

Existing calls remain compatible. New capabilities require server support. Tests use PHP 8.4.26 and a fake HTTP transport; no live-appliance integration test was performed. See [usage](docs/usage-1.2.md), [coverage](docs/rest-api-0.41.md) and [release notes](docs/releases/v1.2.0.md).

Upstream: [XO 6.10 announcement](https://xen-orchestra.com/blog/xen-orchestra-6-10/). Thank you to the Vates and Xen Orchestra team and the community for their continued work, recognition and feedback.

## 1.1.0 — 2026-10-01

Targets Xen Orchestra 6.9.0 / REST API 0.40.2, revision `a2bd181d3528a61a45bbd4fe99686875fe8eebf8`.

### Added

- Backup archive live disk mount/unmount helpers, preserving mount results and encoding composite IDs.
- Backup repository space reclamation with optional `vmUuid`, `merge` and `remove` fields.
- Rolling pool update recovery inspection and finalization.
- Optional `bypassBackupCheck` for rolling updates/reboots and `acceptCurrentStateAsBaseline` for rolling updates; existing positional arguments remain compatible.
- REST API 0.40.2 route inventory: 264 non-deprecated controller routes, plus 12 deprecated aliases.
- Regression coverage for QCOW2 exports, download size headers and nine additional SSE collection types through the existing helpers.

### Compatibility and validation

Existing 1.0 calls remain compatible. New routes/options require server support. Tested using PHP 8.4.26 and a fake HTTP transport; no live-appliance integration test was performed. See [usage](docs/usage-1.1.md) and [coverage](docs/rest-api-0.40.md).

### Community

Thank you to the Vates and Xen Orchestra team for featuring this project in the [XO 6.9 announcement](https://xen-orchestra.com/blog/xen-orchestra-6-9/). This package was created to help PHP and Laravel developers and contribute to the community. We appreciate the recognition and everyone's feedback and contributions.

## 1.0.0 — 2026-09-10

Targets Xen Orchestra 6.8.0 / REST API 0.39.0, revision `faf6745471d7b2a00d774d98428873455e9539dc`.

### Added

- Fluent resources for all 32 current controller collections, including backup repositories, schedules, servers, hardware, VIFs, VBDs and ACL privileges.
- Host lifecycle and maintenance actions, including `scanPifs()`, and the IPMI plugin endpoint.
- Backup repository creation, updates, health checks, benchmarks and removal; schedule execution and backup/restore log reads.
- User/group and ACL role/privilege administration, membership management and authentication token operations.
- VDI/VBD/VIF creation and removal, disk migration, PBD plug/unplug and SR maintenance.
- SDN traffic rule creation, deletion and partial updates on networks and VIFs.
- Binary VM/VDI imports and exports, host log downloads and `Response::saveTo()` without overwriting existing files.
- SSE connections, event parsing, subscriptions and explicit unsubscribe/close operations.
- OpenAPI, GUI route and MCP status helpers; Markdown collection output.
- A pinned route inventory and regression tests accounting for every current controller operation.

### Fixed / migration from 0.x

- Empty JSON payloads are encoded as `{}` for XO object schemas.
- `Task::abort()` now returns the cancellation operation's Task; it no longer returns the original task. `abort(sync: true)` returns a completed cancellation Task.
- Snapshot/template/controller queries hydrate dedicated models and retain the correct collection path. These models do not expose unsupported VM power/update operations.
- IDs used to construct model paths are URL-encoded. Updates/deletes without an identity fail before sending a request.
- Binary uploads retain the caller's selected stream offset even when the transport rewinds the body.
- Synchronous action results, including newly created IDs, remain accessible through `Task::result()`.

### Validation and boundaries

Tested locally with PHP 8.4 / Laravel 13 and a fake transport. The CI matrix covers PHP 8.2–8.4 and Laravel 12/13; PHP 8.2 was not run locally. No live Xen Orchestra appliance was modified or used for integration testing.

The supported surface is the non-deprecated management REST API plus the documented IPMI/SDN plugin routes. Deprecated route aliases remain accessible through generic HTTP methods. This is not a JSON-RPC or MCP protocol client, and it does not implement server/UI features. See [the coverage table](docs/rest-api-0.39.md).

Composer obtains the published version from the Git tag `v1.0.0`; no `version` field is required in `composer.json`.

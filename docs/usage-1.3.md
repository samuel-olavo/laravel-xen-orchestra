# XO 6.11 / REST API 0.43.1

Version 1.3.0 targets revision `ed86fbec1730ed7a1668e695f9649f117b6aa9e0`. Existing method signatures remain compatible; new endpoints require XO server support. XO validates permissions and payload schemas.

## Restore files from backups

```php
$archive = Xo::backupArchives()->find($archiveId);
$partitions = $archive->partitions($diskId);
$files = $archive->files($diskId, path: '/etc', partitionId: $partitionId);
$archive->downloadFiles(
    $diskId,
    ['/etc/hosts', '/etc/hostname'],
    format: 'zip',
    partitionId: $partitionId,
)->saveTo('/backups/config.zip');
```

Omit `partitionId` for a bare filesystem disk. `files()` returns the server's array of names, file flags and sizes. Downloads support `zip` and `tgz`, return a streamed `Response`, and require at least one path. `saveTo()` does not overwrite existing files.

Archive, disk and partition IDs are encoded independently, including embedded slashes. File paths are repeated query parameters, preserving commas and Unicode in names. The server refuses traversal through symbolic links and skips symbolic links encountered during folder restoration.

## Manage backup jobs and schedules

```php
// Attributes follow the VM, metadata or mirror job schema in XO's OpenAPI document.
$job = Xo::backupJobs()->create($jobAttributes);
$job->update(['name' => 'Nightly backup']);

$schedule = Xo::schedules()->create([
    'jobId' => $job->id(),
    'cron' => '0 2 * * *',
    'timezone' => 'Europe/Lisbon',
    'enabled' => false,
]);
$schedule->update(['enabled' => true]);
$schedule->run()->wait();
```

Creation, updates and deletion require an XO administrator. `create()` returns a partial model containing the new ID. `update()` returns the same model without refreshing it; use `fetch()` when you need current attributes. Both models support `delete()`, returning no task because these endpoints respond with HTTP 204.

Job creation also accepts nested `schedules` keyed by temporary IDs. Those keys may be referenced in `settings`; XO replaces them with the created schedule IDs. The client passes the payload unchanged and does not synthesize defaults. Use an object (`(object) []`) where the server schema requires an empty JSON object rather than an array.

## Resume and finalize rolling pool updates

```php
$pool = Xo::pools()->find($poolId);
$recovery = $pool->rollingUpdateRecovery();
$pool->resumeRollingUpdate([
    'acceptOperatorChanges' => false,
    'bypassBackupCheck' => false,
])->wait();
```

`acceptOperatorChanges` accepts the operator's changes since the interrupted update. Backup checks are performed again on each resume; an earlier bypass is not remembered.

**Changed server behavior:** on XO 6.11, `finalizeRollingUpdate(force: false)` first tries to restore disabled hosts, displaced/stopped VMs and affected pool settings. It can therefore change the pool state. `force: true` skips restoration and abandons the outstanding items. This differs from XO 6.9/6.10. The PHP signature is unchanged; review existing automation before invoking it after a server upgrade.

## Host management, ISO import and proxies

```php
Xo::hosts()->find($hostId)->moveManagementIp($targetPifId)->wait();

$result = Xo::srs()->find($isoSrId)->importVdiFromUrl([
    'url' => 'https://example.org/installer.iso',
    'name_label' => 'installer.iso',
], sync: true)->result(); // ['id' => $vdiId]

$proxy = Xo::proxies()->find($proxyId);
$health = $proxy->health(); // ['success' => true], or an exception
$state = $proxy->applianceUpdaterState(); // level, message, state
```

Moving the management IP is different from the existing `managementReconfigure()` operation: XO moves the configuration to the target PIF, which must belong to that host.

URL import currently supports ISO SRs. XO fetches the URL from its own network, so applications should control which URLs users can submit. The required privilege is `sr: import:vdi:url`; upload uses `import:vdi:upload`. Existing `import:vdi` privileges cover both.

The proxy updater endpoint selects the expected updater channel before reading its state. XO caches successful results for 60 seconds. `Proxy.url` no longer contains a usable URL: XO removed it to prevent disclosure of authentication material.

## VMware migration

```php
$status = Xo::v2v()->status();
$connection = [
    'host' => $sourceHost,
    'username' => $sourceUsername,
    'password' => $sourcePassword,
    'skipSslCheck' => false,
];
$inventory = Xo::v2v()->inventory([
    'platform' => 'vmware',
    'connection' => $connection,
]);
$task = Xo::pools()->find($poolId)->importVmsFromVmware([
    'connection' => $connection,
    'defaults' => ['sr' => $srId, 'network' => $networkId, 'template' => $templateId],
    'vms' => [['id' => $sourceVmId]],
    'concurrency' => 1,
    'stopOnError' => false,
]);
$mapping = $task->wait()->result(); // VMware VM ID => XCP-ng VM UUID
```

Credentials are supplied with each inventory/import request. The resource does not retain them. Do not log request payloads containing credentials.

Optional `stopSource`, `docking` and `startVm` can be set in `defaults` or per VM. Concurrency is 1-8. Docking requires the docking ISO in the pool and a complete import. A docking or first-boot failure can be reported as a task warning even when the import succeeds; inspect the task and VM state rather than treating task success as proof the VM is running.

## Existing browser media sessions

```php
$media = Xo::browserMedia()->fields(['id'])->get();
Xo::vm($vmId)->insertBrowserIso($browserMediaId)->wait();
Xo::browserMedia()->find($browserMediaId)->eject()->wait();
```

These helpers manage existing sessions. They do not create the browser connection or implement the transport that serves the ISO contents. The browser/session must remain available as required by XO. Session visibility and permissions are enforced by the server.

## Global private networks

```php
$result = Xo::pools()->createPrivateNetwork([
    'poolIds' => [$poolA, $poolB],
    'pifIds' => [$pifA, $pifB],
    'name' => 'Private network',
    'description' => 'Application traffic',
    'encapsulation' => 'vxlan',
    'encrypted' => false,
], sync: true)->result(); // ['networkIds' => [...]]
```

Requires the SDN controller plugin and an administrator. The route is a collection action spanning pools, not an action on a single pool. Creation is sequential: networks created in earlier pools remain if a later pool fails. Optional fields include `mtu` and `preferredCenterId`; `encapsulation` accepts `gre` or `vxlan`.

## Other compatibility changes

- Standard server-to-server requests retain token-cookie authentication without adding browser `Origin` or `Sec-Fetch-Site` headers. XO's CSRF rejection is propagated as an HTTP error; the client does not retry around it or disable protection.
- Adding a new SDN rule with priority `0` is rejected. Existing rules with that priority may still be deleted or updated to a valid priority. The client forwards rule payloads unchanged.
- Roles cannot be attached to administrator users, and their ACL privilege listing is empty. The server's result/error is preserved.
- Cancelling a non-abortable backup task can return HTTP 403 rather than 404. Waiting for backup/restore tasks benefits from the server's corrected completion behavior.
- New disk creation no longer requires the SR import privilege, only the VDI creation privilege.

Tests use a fake transport. No live appliance was used for integration testing.

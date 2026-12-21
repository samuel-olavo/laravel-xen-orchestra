# XO 6.12 migration and examples

## Compare Swagger exports locally

Download /rest/v0/docs/swagger.json from your authenticated XO session. Keep exports outside the repository. From the repository root, run either command.

~~~powershell
php tools/swagger.php "$env:USERPROFILE\Downloads\swagger.json"
php tools/swagger.php old.json new.json
~~~

One argument compares against the bundled 0.45.1 snapshot. Two arguments compare exports directly. The command reads local files only. A plus or minus indicates an added or missing operation. A tilde lists changed sections (parameters, requestBody, responses, security or deprecated). Exit codes are 0 for no changes, 1 for differences and 2 for errors. Check installed plugins before interpreting missing routes as removals.

The snapshot stores route names and hashes, excluding examples and prose. The tool follows local component schema references, not external references. It flags structural differences for review, not semantic compatibility. It cannot detect behavior changes described only in prose. After reviewing a new release, generate a separate snapshot and update the default path and coverage tests together.

~~~sh
php tools/swagger.php --snapshot new.json > new-snapshot.json
~~~

## Accounts

XO 6.12 no longer accepts password in user updates. Use the dedicated action. Your own password requires the old value. An authorized reset of a different account omits it. XO revokes tokens except the current cookie token for a self-change. Basic authentication preserves none. Password changes and token edits are immediate. Keep credentials and OTP secrets out of logs.

~~~php
$user->changePassword($newPassword, $oldPassword);
$user->enableOtp($otp, $secret)->wait();
$user->disableOtp($otp)->wait();
$user->updateAuthenticationToken($tokenId, null); // Clear description
$user->deleteAuthenticationToken($tokenId);
~~~

## Backups and maintenance

~~~php
$archive->healthCheck($srId)->wait();
$configs = Xo::xoConfigBackupArchives()->get();
$precheck = $pool->rollingUpdatePrecheck();
$pool->restoreRollingUpdateItem(['type' => $itemType, 'id' => $itemId])->wait();
$proxy->upgrade(['ignoreRunningJobs' => false, 'force' => false])->wait();
~~~

Health checks temporarily restore a VM. Use an item from the recovery record. Proxy update and delete are immediate. To restore XO configuration, use Xo::xoConfigBackupArchives()->find($id)->restore()->wait() only after verifying the selected archive. Xo::backupArchives()->deleteMany($ids, immediate: false) deletes archives. The immediate flag controls disk merging, not whether deletion occurs.

## VMs, networking and disks

~~~php
$vm->ejectCd([$vbdId])->wait();
$vm->convertToTemplate()->wait();
$vif->addTrunk(42);
$vif->removeTrunk(42);
$vif->update(['networkId' => $networkId]);
$result = $vif->changeMac($mac, sync: true)->result();
$replacement = Xo::vifs()->find($result['id']);
$disk = $sr->importVdi($stream, ['format' => 'qcow2']);
~~~

A network move clears allowed IPs and resets locking to the network default unless supplied together. A MAC change recreates the VIF. Stop using the old model and check the replacement ID even on rollback. Use delete() for virtual PIFs and forget()->wait() for physical PIFs. Management interfaces are protected. Uploads accept vhd (default), raw and qcow2 through the existing query argument. The raw boolean is deprecated. Uploads still return a VirtualDisk.

## Audit plugin

~~~php
$records = Xo::auditRecords()->limit(50)->get();
$page = Xo::auditRecords()->from($cursor)->limit(50)->get();
$record = Xo::auditRecords()->find($id);
~~~

The optional plugin accepts an opaque record cursor, fields, limit and filter. Pass the original cursor without URL encoding. See the [complete operation table](rest-api-0.45.md).

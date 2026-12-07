<?php

declare(strict_types=1);

namespace SamuelOlavo\XenOrchestra\Tests\Feature;

use SamuelOlavo\XenOrchestra\Exceptions\RequestException;
use SamuelOlavo\XenOrchestra\Models\BackupArchive;
use SamuelOlavo\XenOrchestra\Models\BackupJob;
use SamuelOlavo\XenOrchestra\Models\BrowserMedia;
use SamuelOlavo\XenOrchestra\Models\Host;
use SamuelOlavo\XenOrchestra\Models\ModelResolver;
use SamuelOlavo\XenOrchestra\Models\Pool;
use SamuelOlavo\XenOrchestra\Models\Proxy;
use SamuelOlavo\XenOrchestra\Models\Schedule;
use SamuelOlavo\XenOrchestra\Models\StorageRepository;
use SamuelOlavo\XenOrchestra\Models\VirtualMachine;
use SamuelOlavo\XenOrchestra\Tests\TestCase;

class RestApi043Test extends TestCase
{
    public function test_archive_paths_and_downloads_preserve_commas_and_encoded_identifiers(): void
    {
        $archive = new BackupArchive(['id' => 'repo/archive.json'], $this->client());
        $base = 'backup-archives/repo%2Farchive.json/disks/disk%2Fone/partitions/part%2F1';
        $this->fake->stub($base.'/files', [['name' => 'a,b.txt', 'isFile' => true]]);
        $this->assertSame('a,b.txt', $archive->files('disk/one', '/folder with spaces', 'part/1')[0]['name']);
        $this->fake->assertQuery('path', '/folder with spaces');
        $this->fake->stubRaw($base.'/files.zip', "PK\0bytes");
        $paths = ['/a,b.txt', '/diretório/a & b.txt'];
        $response = $archive->downloadFiles('disk/one', $paths, 'zip', 'part/1');
        $this->assertSame("PK\0bytes", $response->body());
        $this->assertSame('paths='.rawurlencode($paths[0]).'&paths='.rawurlencode($paths[1]), $this->fake->lastRequest()->getUri()->getQuery());
    }

    public function test_archive_rejects_unsupported_format_before_network_io(): void
    {
        $archive = new BackupArchive(['id' => 'archive'], $this->client());
        try {
            $archive->downloadFiles('disk', ['/file'], '../raw');
            $this->fail('Expected an unsupported format to be rejected.');
        } catch (\InvalidArgumentException) {
            $this->fake->assertNothingSent();
        }
    }

    public function test_backup_jobs_and_schedules_use_partial_models_and_empty_mutation_responses(): void
    {
        $client = $this->client();
        $this->fake->stub('backup-jobs', ['id' => 'job'], 201);
        $body = ['type' => 'vm', 'name' => 'Backup', 'schedules' => ['night' => ['cron' => '0 1 * * *', 'enabled' => false]], 'settings' => ['night' => ['retention' => 3]]];
        $job = $client->backupJobs()->create($body);
        $this->assertInstanceOf(BackupJob::class, $job);
        $this->assertSame('job', $job->id());
        $this->assertSame($body, $this->body());
        $this->assertSame(1, $this->fake->requestCount());
        $this->fake->stubRaw('backup-jobs/job', '', 204);
        $this->assertSame($job, $job->update(['name' => 'Renamed']));
        $job->delete();
        $this->fake->assertSent('backup-jobs/job', 'DELETE');

        $this->fake->stub('schedules', ['id' => 'schedule'], 201);
        $schedule = $client->schedules()->create(['jobId' => 'job', 'cron' => '0 1 * * *', 'enabled' => false]);
        $this->assertInstanceOf(Schedule::class, $schedule);
        $this->assertFalse($this->body()['enabled']);
        $this->fake->stubRaw('schedules/schedule', '', 204);
        $schedule->update(['enabled' => true]);
        $schedule->delete();
        $this->fake->assertSent('schedules/schedule', 'DELETE');
    }

    public function test_new_actions_preserve_payloads_and_synchronous_results(): void
    {
        $client = $this->client();
        $this->fake->stubRaw('hosts/host/actions/move_management_ip', '', 204);
        $this->assertTrue((new Host(['id' => 'host'], $client))->moveManagementIp('pif', sync: true)->successful());
        $this->assertSame(['pifId' => 'pif'], $this->body());
        $this->fake->stubRaw('pools/pool/actions/resume_rolling_update', '', 204);
        (new Pool(['id' => 'pool'], $client))->resumeRollingUpdate(['acceptOperatorChanges' => false, 'bypassBackupCheck' => false], sync: true);
        $this->assertSame(['acceptOperatorChanges' => false, 'bypassBackupCheck' => false], $this->body());
        $this->fake->stub('srs/sr/actions/import_vdi_from_url', ['id' => 'vdi'], 201);
        $task = (new StorageRepository(['id' => 'sr'], $client))->importVdiFromUrl(['url' => 'https://example.org/image.iso'], sync: true);
        $this->assertSame(['id' => 'vdi'], $task->result());
        $this->fake->assertQuery('sync', 'true');
    }

    public function test_v2v_forwards_credentials_and_options_without_implicit_requests(): void
    {
        $client = $this->client();
        $connection = ['host' => 'vmware.example.org', 'username' => 'example', 'password' => 'test-only', 'skipSslCheck' => false];
        $this->fake->stub('v2v/inventory', ['vms' => [['id' => 'vm-1']]]);
        $this->assertSame(['vms' => [['id' => 'vm-1']]], $client->v2v()->inventory(['platform' => 'vmware', 'connection' => $connection]));
        $this->assertSame($connection, $this->body()['connection']);
        $this->assertSame(1, $this->fake->requestCount());
        $this->fake->stub('pools/pool/actions/import_vms_from_vmware', ['vm-1' => 'uuid']);
        $body = ['connection' => $connection, 'defaults' => ['sr' => 'sr', 'network' => 'net', 'template' => 'template', 'docking' => true], 'vms' => [['id' => 'vm-1']], 'stopOnError' => false];
        $task = (new Pool(['id' => 'pool'], $client))->importVmsFromVmware($body, sync: true);
        $this->assertSame($body, $this->body());
        $this->assertSame(['vm-1' => 'uuid'], $task->result());
    }

    public function test_browser_media_hydrates_and_inserts_existing_session(): void
    {
        $client = $this->client();
        $this->fake->stub('browser-media/media%2Fid', ['id' => 'media/id']);
        $media = $client->browserMedia()->find('media/id');
        $this->assertInstanceOf(BrowserMedia::class, $media);
        $this->assertSame(BrowserMedia::class, ModelResolver::forHref('/rest/v0/browser-media/media'));
        $this->fake->stub('vms/vm/actions/insert_browser_iso', ['vdiId' => 'vdi'], 201);
        $task = (new VirtualMachine(['id' => 'vm'], $client))->insertBrowserIso('media/id', sync: true);
        $this->assertSame(['browserMediaId' => 'media/id'], $this->body());
        $this->assertSame(['vdiId' => 'vdi'], $task->result());
        $this->fake->stubRaw('browser-media/media%2Fid/actions/eject', '', 204);
        $this->assertTrue($media->eject(sync: true)->successful());
    }

    public function test_proxy_reports_and_private_network_result_are_not_coerced(): void
    {
        $client = $this->client();
        $proxy = new Proxy(['id' => 'proxy'], $client);
        $this->fake->stub('proxies/proxy/health', ['success' => true]);
        $this->assertSame(['success' => true], $proxy->health());
        $state = ['level' => 'info', 'message' => 'All up to date', 'state' => 'xoa-up-to-date'];
        $this->fake->stub('proxies/proxy/appliance_updater_state', $state);
        $this->assertSame($state, $proxy->applianceUpdaterState());
        $this->fake->stub('plugins/sdn-controller/pools/actions/create_private_network', ['networkIds' => ['net-1', 'net-2']], 201);
        $body = ['poolIds' => ['p1', 'p2'], 'pifIds' => ['pif1', 'pif2'], 'name' => 'private', 'description' => '', 'encapsulation' => 'vxlan', 'encrypted' => false];
        $task = $client->pools()->createPrivateNetwork($body, sync: true);
        $this->assertSame(['networkIds' => ['net-1', 'net-2']], $task->result());
        $this->assertSame($body, $this->body());
    }

    public function test_standard_mutations_do_not_add_browser_origin_headers(): void
    {
        $this->fake->stubRaw('pools/pool/actions/finalize_rolling_update', '', 204);
        (new Pool(['id' => 'pool'], $this->client()))->finalizeRollingUpdate(force: false);
        $this->assertSame(['force' => false], $this->body());
        $request = $this->fake->lastRequest();
        $this->assertFalse($request->hasHeader('Origin'));
        $this->assertFalse($request->hasHeader('Sec-Fetch-Site'));
        $this->assertSame('authenticationToken=secret-token', $request->getHeaderLine('Cookie'));
    }

    public function test_new_operations_propagate_forbidden_errors(): void
    {
        $this->fake->stub('backup-jobs', ['message' => 'forbidden operation'], 403);
        $this->expectException(RequestException::class);
        $this->client()->backupJobs()->create(['name' => 'example']);
    }

    public function test_private_network_async_response_remains_a_pending_task(): void
    {
        $this->fake->stub('plugins/sdn-controller/pools/actions/create_private_network', '/rest/v0/tasks/network-task', 202);
        $task = $this->client()->pools()->createPrivateNetwork(['poolIds' => ['pool']]);
        $this->assertSame('network-task', $task->id());
        $this->assertFalse($task->successful());
        $this->assertSame('', $this->fake->lastRequest()->getUri()->getQuery());
        $this->assertSame(1, $this->fake->requestCount());
    }

    public function test_empty_or_invalid_file_paths_are_rejected_without_requests(): void
    {
        $archive = new BackupArchive(['id' => 'archive'], $this->client());
        foreach ([[], [''], [null], [42]] as $paths) {
            try {
                $archive->downloadFiles('disk', $paths);
                $this->fail('Expected file path validation.');
            } catch (\InvalidArgumentException) {
                $this->fake->assertNothingSent();
            }
        }
    }

    public function test_new_model_operations_require_identity(): void
    {
        $client = $this->client();
        foreach ([
            fn () => (new BackupArchive([], $client))->partitions('disk'),
            fn () => (new BackupJob([], $client))->delete(),
            fn () => (new Schedule([], $client))->update(['enabled' => false]),
            fn () => (new BrowserMedia([], $client))->eject(),
        ] as $call) {
            try {
                $call();
                $this->fail('Expected an identity check.');
            } catch (\LogicException) {
                $this->fake->assertNothingSent();
            }
        }
    }

    private function body(): array
    {
        return json_decode((string) $this->fake->lastRequest()->getBody(), true, flags: JSON_THROW_ON_ERROR);
    }
}

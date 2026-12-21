<?php

declare(strict_types=1);

namespace SamuelOlavo\XenOrchestra\Tests\Feature;

use GuzzleHttp\Psr7\Utils;
use SamuelOlavo\XenOrchestra\Models\AuditRecord;
use SamuelOlavo\XenOrchestra\Models\StorageRepository;
use SamuelOlavo\XenOrchestra\Models\User;
use SamuelOlavo\XenOrchestra\Models\VirtualInterface;
use SamuelOlavo\XenOrchestra\Models\XoConfigBackupArchive;
use SamuelOlavo\XenOrchestra\Tests\TestCase;

class RestApi045Test extends TestCase
{
    private function body(): array
    {
        return json_decode((string) $this->fake->lastRequest()->getBody(), true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_account_operations_keep_otp_digits_and_omit_absent_password(): void
    {
        $user = new User(['id' => 'me'], $this->client());
        $path = 'users/me/actions/';
        $this->fake->stubRaw($path.'change_password', '', 204);
        $user->changePassword('new', 'old');
        $this->assertSame(['newPassword' => 'new', 'oldPassword' => 'old'], $this->body());
        $this->fake->stubRaw($path.'change_password', '', 204);
        $user->changePassword('reset');
        $this->assertSame(['newPassword' => 'reset'], $this->body());
        $this->fake->stubRaw($path.'enable_otp', '', 204);
        $this->assertTrue($user->enableOtp('001234', 'example', sync: true)->successful());
        $this->assertSame(['otp' => '001234', 'secret' => 'example'], $this->body());
        $this->fake->stubRaw('users/me/authentication_tokens/a%2Fb%3D', '', 204);
        $user->updateAuthenticationToken('a/b=', null);
        $this->assertSame(['description' => null], $this->body());
    }

    public function test_audit_cursor_is_opaque_and_does_not_mutate_the_resource(): void
    {
        $records = $this->client()->auditRecords();
        $this->fake->stub('plugins/audit/records', [['id' => 'event']]);
        $this->assertInstanceOf(AuditRecord::class, $records->from('a/b+=')->limit(1)->get()->first());
        $this->fake->assertQuery('from', 'a/b+=');
        $this->assertArrayNotHasKey('from', $records->query());
    }

    public function test_restore_and_batch_delete_keep_archive_identifiers_intact(): void
    {
        $client = $this->client();
        $archive = new XoConfigBackupArchive(['id' => 'repo/config/1'], $client);
        $this->fake->stubRaw('xo-config-backup-archives/repo%2Fconfig%2F1/actions/restore', '', 204);
        $this->assertTrue($archive->restore(sync: true)->successful());
        $this->fake->stub('backup-archives/actions/delete', '/rest/v0/tasks/abc', 202);
        $this->assertSame('abc', $client->backupArchives()->deleteMany(['repo/1'])->id());
        $this->assertSame(['ids' => ['repo/1'], 'immediate' => false], $this->body());
        $this->expectException(\InvalidArgumentException::class);
        $client->backupArchives()->deleteMany([]);
    }

    public function test_mac_change_returns_the_replacement_and_qcow2_upload_preserves_bytes(): void
    {
        $client = $this->client();
        $vif = new VirtualInterface(['id' => 'old'], $client);
        $this->fake->stub('vifs/old/actions/change_mac', ['id' => 'replacement']);
        $this->assertSame(['id' => 'replacement'], $vif->changeMac('02:00:00:00:00:01', true)->result());
        $this->assertSame(['MAC' => '02:00:00:00:00:01'], $this->body());
        $sr = new StorageRepository(['id' => 'sr'], $client);
        $this->fake->stub('srs/sr/vdis', ['id' => 'disk'], 201);
        $this->assertSame('disk', $sr->importVdi(Utils::streamFor("a\0b"), ['format' => 'qcow2'])->id());
        $this->fake->assertQuery('format', 'qcow2');
        $this->assertSame("a\0b", (string) $this->fake->lastRequest()->getBody());
    }
}

<?php

namespace Tests\Unit;

use App\Models\Complaint;
use App\Models\User;
use App\Policies\ComplaintPolicy;
use PHPUnit\Framework\TestCase;

class ComplaintPolicyTest extends TestCase
{
    private ComplaintPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();

        $this->policy = new ComplaintPolicy;
    }

    public function test_pelapor_boleh_membuat_pengaduan(): void
    {
        $user = new User;
        $user->role = 'pelapor';

        $this->assertTrue($this->policy->create($user));
    }

    public function test_petugas_sarpras_tidak_boleh_membuat_pengaduan(): void
    {
        $user = new User;
        $user->role = 'petugas_sarpras';

        $this->assertFalse($this->policy->create($user));
    }

    public function test_petugas_sarpras_boleh_melihat_semua_pengaduan(): void
    {
        $user = new User;
        $user->role = 'petugas_sarpras';

        $this->assertTrue($this->policy->viewAny($user));
    }

    public function test_kabag_sarpras_boleh_melihat_semua_pengaduan(): void
    {
        $user = new User;
        $user->role = 'kabag_sarpras';

        $this->assertTrue($this->policy->viewAny($user));
    }

    public function test_pelapor_boleh_melihat_pengaduan_miliknya_sendiri(): void
    {
        $user = new User;
        $user->id = 1;
        $user->role = 'pelapor';

        $complaint = new Complaint;
        $complaint->user_id = 1;

        $this->assertTrue($this->policy->view($user, $complaint));
    }

    public function test_pelapor_tidak_boleh_melihat_pengaduan_milik_orang_lain(): void
    {
        $user = new User;
        $user->id = 1;
        $user->role = 'pelapor';

        $complaint = new Complaint;
        $complaint->user_id = 2;
        $this->assertFalse($this->policy->view($user, $complaint));
    }

    public function test_petugas_sarpras_boleh_melihat_pengaduan_milik_orang_lain(): void
    {
        $user = new User;
        $user->id = 1;
        $user->role = 'petugas_sarpras';

        $complaint = new Complaint;
        $complaint->user_id = 2;

        $this->assertTrue($this->policy->view($user, $complaint));
    }

    public function test_petugas_sarpras_boleh_memperbarui_status_pengaduan(): void
    {
        $user = new User;
        $user->role = 'petugas_sarpras';

        $complaint = new Complaint;

        $this->assertTrue($this->policy->updateStatus($user, $complaint));
    }

    public function test_kabag_sarpras_tidak_boleh_memperbarui_status_pengaduan(): void
    {
        $user = new User;
        $user->role = 'kabag_sarpras';

        $complaint = new Complaint;

        $this->assertFalse($this->policy->updateStatus($user, $complaint));
    }

    public function test_pelapor_tidak_boleh_melihat_semua_pengaduan(): void
    {
        $user = new User;
        $user->role = 'pelapor';

        $this->assertFalse($this->policy->viewAny($user));
    }

    public function test_kabag_sarpras_tidak_boleh_membuat_pengaduan(): void
    {
        $user = new User;
        $user->role = 'kabag_sarpras';

        $this->assertFalse($this->policy->create($user));
    }

    public function test_kabag_sarpras_boleh_melihat_pengaduan_milik_orang_lain(): void
    {
        $user = new User;
        $user->id = 1;
        $user->role = 'kabag_sarpras';

        $complaint = new Complaint;
        $complaint->user_id = 2;

        $this->assertTrue($this->policy->view($user, $complaint));
    }

    public function test_pelapor_tidak_boleh_memperbarui_status_pengaduan(): void
    {
        $user = new User;
        $user->role = 'pelapor';

        $complaint = new Complaint;

        $this->assertFalse($this->policy->updateStatus($user, $complaint));
    }
}

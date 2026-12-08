<?php

namespace Tests\Unit;

use App\Models\Announcement;
use App\Models\Document;
use App\Models\User;
use App\Policies\AnnouncementPolicy;
use App\Policies\DocumentPolicy;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the access-control policies (Member 5). No database needed.
 */
class AccessControlTest extends TestCase
{
    private function user(int $id, string $role = 'employee'): User
    {
        return (new User)->forceFill(['id' => $id, 'role' => $role]);
    }

    public function test_announcement_owner_can_update_and_delete(): void
    {
        $policy = new AnnouncementPolicy;
        $notice = (new Announcement)->forceFill(['user_id' => 1]);

        $this->assertTrue($policy->update($this->user(1), $notice));
        $this->assertTrue($policy->delete($this->user(1), $notice));
    }

    public function test_other_employee_cannot_update_or_delete_announcement(): void
    {
        $policy = new AnnouncementPolicy;
        $notice = (new Announcement)->forceFill(['user_id' => 1]);

        $this->assertFalse($policy->update($this->user(2), $notice));
        $this->assertFalse($policy->delete($this->user(2), $notice));
    }

    public function test_admin_can_update_delete_and_pin_any_announcement(): void
    {
        $policy = new AnnouncementPolicy;
        $notice = (new Announcement)->forceFill(['user_id' => 1]);
        $admin = $this->user(9, 'admin');

        $this->assertTrue($policy->update($admin, $notice));
        $this->assertTrue($policy->delete($admin, $notice));
        $this->assertTrue($policy->pin($admin, $notice));
    }

    public function test_only_admins_can_pin(): void
    {
        $notice = (new Announcement)->forceFill(['user_id' => 1]);

        $this->assertFalse((new AnnouncementPolicy)->pin($this->user(1), $notice));
    }

    public function test_document_delete_rules(): void
    {
        $policy = new DocumentPolicy;
        $document = (new Document)->forceFill(['user_id' => 1]);

        $this->assertTrue($policy->delete($this->user(1), $document));
        $this->assertFalse($policy->delete($this->user(2), $document));
        $this->assertTrue($policy->delete($this->user(3, 'admin'), $document));
    }

    public function test_is_admin_helper(): void
    {
        $this->assertTrue($this->user(1, 'admin')->isAdmin());
        $this->assertFalse($this->user(2)->isAdmin());
    }
}

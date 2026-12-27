<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;

class RegistrationTest extends TestCase
{
    public function test_direct_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
        $this->assertGuest();
    }

    public function test_unsigned_receipts_are_denied(): void
    {
        $this->get('/receipt/RCP-123')->assertForbidden();
    }
}

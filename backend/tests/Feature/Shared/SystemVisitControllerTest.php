<?php

namespace Tests\Feature\Shared;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SystemVisitControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_records_a_session_once_even_when_the_visit_request_is_repeated(): void
    {
        $sessionId = '11111111-1111-4111-8111-111111111111';

        $this->postJson('/api/system-visits', ['session_id' => $sessionId])
            ->assertAccepted()
            ->assertJsonPath('status', 'success');

        $this->postJson('/api/system-visits', ['session_id' => $sessionId])
            ->assertAccepted();

        $this->assertDatabaseCount('system_visits', 1);
        $this->assertDatabaseHas('system_visits', ['session_id' => $sessionId]);
    }

    public function test_rejects_an_invalid_session_id_with_a_422_response(): void
    {
        $this->postJson('/api/system-visits', ['session_id' => 'not-a-uuid'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['session_id']);

        $this->assertDatabaseCount('system_visits', 0);
    }
}

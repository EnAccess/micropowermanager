<?php

namespace Tests\Feature;

use App\Models\Ticket\Ticket;
use App\Models\Ticket\TicketCategory;
use Tests\CreateEnvironments;
use Tests\TestCase;

class TicketTest extends TestCase {
    use CreateEnvironments;

    public function testUserGetsTicketUserList(): void {
        $this->createTestData();
        $this->createTicketUser();
        $response = $this->actingAs($this->user)->get('/api/tickets/users');
        $response->assertStatus(200);
        $this->assertEquals(1, count($response['data']));
    }

    public function testUserCreatesAnExternalTicketUser(): void {
        $this->createTestData();

        $response = $this->actingAs($this->user)->postJson('/api/tickets/users/external', [
            'username' => 'Field Technician',
            'phone' => '+255 712 345 678',
        ]);

        $response->assertSuccessful();
        $this->assertDatabaseHas('ticket_users', ['user_name' => 'Field Technician', 'out_source' => true], 'tenant');
    }

    public function testCreatingExternalTicketUserWithInvalidPhoneExplainsWhy(): void {
        $this->createTestData();

        $response = $this->actingAs($this->user)->postJson('/api/tickets/users/external', [
            'username' => 'Field Technician',
            'phone' => '0712345678',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors([
            'phone' => 'The phone number must start with + and the country code, e.g. +255 712 345 678.',
        ]);
    }

    public function testUserCreatesATicket(): void {
        $this->createTestData();
        $this->createCluster(1);
        $this->createMiniGrid(1);
        $this->createCity(1);
        $this->createPerson();
        $this->createTicketCategory();
        $this->createTicketUser(userId: $this->user->id);

        $postData = [
            'owner_id' => $this->person->id,
            'dueDate' => date('Y-m-d', strtotime('+1 week')),
            'label' => $this->ticketCategory->id,
            'title' => 'title',
            'description' => 'test description',
            'assignedPerson' => $this->ticketUser->extern_id,
            'outsourcing' => 0,
        ];
        $response = $this->actingAs($this->user)->post('/api/tickets/ticket', $postData);
        $response->assertStatus(201);
    }

    public function testUserGetsTicketList(): void {
        $this->createTestData();
        $this->createCluster(1);
        $this->createMiniGrid(1);
        $this->createCity(1);
        $this->createPerson();
        $this->createTicketCategory();
        $this->createTicketUser(userId: $this->user->id);
        $this->createTicket(1, 1, $this->person->id);
        $response = $this->actingAs($this->user)->get('/api/tickets/ticket');
        $response->assertStatus(200);
        $this->assertEquals(1, count($response['data']));
    }

    public function testUserClosesATicket(): void {
        $this->createTestData();
        $this->createCluster(1);
        $this->createMiniGrid(1);
        $this->createCity(1);
        $this->createPerson();
        $this->createTicketCategory();
        $this->createTicketUser(userId: $this->user->id);
        $this->createTicket(1, 1, $this->person->id);
        $ticketId = $this->ticket->id;
        $response = $this->actingAs($this->user)->delete(sprintf('/api/tickets/ticket/%s', $ticketId));
        $response->assertStatus(200);
    }

    public function testUserGetsAgentsTicketList(): void {
        $this->createTestData();
        $this->createCluster(1);
        $this->createMiniGrid(1);
        $this->createCity(1);
        $this->createPerson();
        $this->createAgentCommission();
        $this->createAgent();
        $this->createTicketCategory();
        $this->createTicketUser(userId: $this->user->id);
        $this->createTicket(1, 1, $this->person->id, $this->agent->id);
        $response = $this->actingAs($this->user)->get(sprintf('/api/tickets/agents/%s', $this->agent->id));
        $response->assertStatus(200);
        $this->assertEquals(1, count($response['data']));
    }

    public function testUserFiltersAndPaginatesAgentsTicketList(): void {
        $this->createTestData();
        $this->createCluster(1);
        $this->createMiniGrid(1);
        $this->createCity(1);
        $this->createPerson();
        $this->createAgentCommission();
        $this->createAgent();
        $this->createTicketCategory();
        $this->createTicketUser(userId: $this->user->id);
        $this->createTicket(3, 0, $this->person->id, $this->agent->id);
        $this->createTicket(2, 1, $this->person->id, $this->agent->id);

        $openResponse = $this->actingAs($this->user)->get(sprintf('/api/tickets/agents/%s?status=0', $this->agent->id));
        $openResponse->assertStatus(200);
        $this->assertEquals(3, $openResponse['total']);

        $closedResponse = $this->actingAs($this->user)->get(sprintf('/api/tickets/agents/%s?status=1&per_page=1', $this->agent->id));
        $this->assertEquals(2, $closedResponse['total']);
        $this->assertCount(1, $closedResponse['data']);

        $allResponse = $this->actingAs($this->user)->get(sprintf('/api/tickets/agents/%s', $this->agent->id));
        $this->assertEquals(5, $allResponse['total']);
        $this->assertCount(5, $allResponse['data']);
    }

    public function testUserCreatesATicketForAnAgent(): void {
        $this->createTestData();
        $this->createCluster(1);
        $this->createMiniGrid(1);
        $this->createCity(1);
        $this->createPerson();
        $this->createAgentCommission();
        $this->createAgent();
        $this->createTicketCategory();

        $postData = [
            'owner_id' => $this->person->id,
            'dueDate' => date('Y-m-d', strtotime('+1 week')),
            'label' => $this->ticketCategory->id,
            'title' => 'title',
            'description' => 'test description',
        ];
        $response = $this->actingAs($this->user)->post(sprintf('/api/tickets/agents/%s', $this->agent->id), $postData);
        $response->assertStatus(201);

        $ticket = Ticket::query()->findOrFail($response['data']['id']);
        $this->assertEquals('agent', $ticket->creator_type);
        $this->assertEquals($this->agent->id, $ticket->creator_id);
        $this->assertEquals('person', $ticket->owner_type);
        $this->assertEquals($this->person->id, $ticket->owner_id);
        $this->assertNull($ticket->assigned_id);

        $listResponse = $this->actingAs($this->user)->get(sprintf('/api/tickets/agents/%s', $this->agent->id));
        $this->assertEquals([$ticket->id], array_column($listResponse['data'], 'id'));
    }

    public function testUserCannotCreateAnAgentTicketWithoutCustomer(): void {
        $this->createTestData();
        $this->createCluster(1);
        $this->createMiniGrid(1);
        $this->createCity(1);
        $this->createAgentCommission();
        $this->createAgent();
        $this->createTicketCategory();

        $postData = [
            'label' => $this->ticketCategory->id,
            'title' => 'title',
            'description' => 'test description',
        ];
        $response = $this->actingAs($this->user)->postJson(sprintf('/api/tickets/agents/%s', $this->agent->id), $postData);
        $response->assertStatus(422);
        $response->assertJsonValidationErrors('owner_id');
        $this->assertEquals(0, Ticket::query()->count());
    }

    public function testUserCreatesATicketCategory(): void {
        $this->createTestData();
        $postData = [
            'labelName' => 'test category',
            'labelColor' => 'red',
            'outSourcing' => 0,
        ];
        $response = $this->actingAs($this->user)->post('/api/tickets/labels', $postData);

        $response->assertStatus(201);
        $ticketCategory = TicketCategory::query()->latest('id')->first();
        $this->assertEquals($ticketCategory->label_name, $postData['labelName']);
    }

    public function testUserGetsTicketCategoryList(): void {
        $this->createTestData();
        $ticketCategoryCount = 5;
        $this->createTicketCategory($ticketCategoryCount);
        $response = $this->actingAs($this->user)->get('/api/tickets/labels');
        $response->assertStatus(200);

        $this->assertEquals($ticketCategoryCount, TicketCategory::query()->count());
    }

    public function testUserGetsTicketListForACustomer(): void {
        $this->createTestData();
        $this->createCluster(1);
        $this->createMiniGrid(1);
        $this->createCity(1);
        $this->createPerson();
        $this->createAgentCommission();
        $this->createAgent();
        $this->createTicketCategory();
        $this->createTicketUser(userId: $this->user->id);
        $this->createTicket(1, 1, $this->person->id);
        $response = $this->actingAs($this->user)->get(sprintf('/api/tickets/user/%s', $this->person->id));
        $response->assertStatus(200);
        $this->assertEquals(1, count($response['data']));
    }
}

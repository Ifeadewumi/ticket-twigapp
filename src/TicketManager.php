<?php

namespace App;

class TicketManager
{
    private string $ticketsFile;

    public function __construct(string $ticketsFile)
    {
        $this->ticketsFile = $ticketsFile;
        if (!file_exists($this->ticketsFile)) {
            file_put_contents($this->ticketsFile, json_encode([]));
        }
    }

    private function getTicketsData(): array
    {
        return json_decode(file_get_contents($this->ticketsFile), true);
    }

    private function saveTicketsData(array $tickets): void
    {
        file_put_contents($this->ticketsFile, json_encode($tickets, JSON_PRETTY_PRINT));
    }

    public function getTicketsByUserId(string $userId): array
    {
        $allTicketsData = $this->getTicketsData();
        $userTickets = [];
        foreach ($allTicketsData as $ticketData) {
            if ($ticketData['userId'] === $userId) {
                $userTickets[] = Ticket::fromArray($ticketData);
            }
        }
        return $userTickets;
    }

    public function getTicketById(string $id, string $userId): ?Ticket
    {
        $allTicketsData = $this->getTicketsData();
        foreach ($allTicketsData as $ticketData) {
            if ($ticketData['id'] === $id && $ticketData['userId'] === $userId) {
                return Ticket::fromArray($ticketData);
            }
        }
        return null;
    }

    public function createTicket(string $userId, array $data): Ticket
    {
        $allTicketsData = $this->getTicketsData();
        $newTicket = Ticket::fromArray(array_merge($data, [
            'id' => uniqid(),
            'userId' => $userId,
            'createdAt' => date('c'),
            'updatedAt' => date('c'),
        ]));
        $allTicketsData[] = $newTicket->toArray();
        $this->saveTicketsData($allTicketsData);
        return $newTicket;
    }

    public function updateTicket(string $userId, string $id, array $data): ?Ticket
    {
        $allTicketsData = $this->getTicketsData();
        $updatedTicket = null;
        foreach ($allTicketsData as $key => $ticketData) {
            if ($ticketData['id'] === $id && $ticketData['userId'] === $userId) {
                $updatedTicket = Ticket::fromArray(array_merge($ticketData, $data, ['updatedAt' => date('c')]));
                $allTicketsData[$key] = $updatedTicket->toArray();
                break;
            }
        }
        $this->saveTicketsData($allTicketsData);
        return $updatedTicket;
    }

    public function deleteTicket(string $id, string $userId): bool
    {
        $allTicketsData = $this->getTicketsData();
        $initialCount = count($allTicketsData);
        $filteredTickets = array_filter($allTicketsData, function ($ticketData) use ($id, $userId) {
            return !($ticketData['id'] === $id && $ticketData['userId'] === $userId);
        });

        if (count($filteredTickets) < $initialCount) {
            $this->saveTicketsData($filteredTickets);
            return true;
        }
        return false;
    }
}

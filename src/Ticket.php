<?php

namespace App;

class Ticket
{
    public string $id;
    public string $userId;
    public string $title;
    public ?string $description;
    public string $status;
    public ?string $priority;
    public string $createdAt;
    public string $updatedAt;

    public function __construct(
        string $id,
        string $userId,
        string $title,
        ?string $description,
        string $status,
        ?string $priority,
        string $createdAt,
        string $updatedAt
    )
    {
        $this->id = $id;
        $this->userId = $userId;
        $this->title = $title;
        $this->description = $description;
        $this->status = $status;
        $this->priority = $priority;
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
    }

    public static function fromArray(array $data): self
    {
        return new self(
            $data['id'] ?? uniqid(),
            $data['userId'],
            $data['title'],
            $data['description'] ?? null,
            $data['status'],
            $data['priority'] ?? null,
            $data['createdAt'] ?? date('c'),
            $data['updatedAt'] ?? date('c')
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'userId' => $this->userId,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status,
            'priority' => $this->priority,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
        ];
    }
}

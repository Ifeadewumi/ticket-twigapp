<?php

namespace App;

class User
{
    public string $id;
    public string $username;
    public string $password;

    public function __construct(string $id, string $username, string $password)
    {
        $this->id = $id;
        $this->username = $username;
        $this->password = $password; // In a real app, hash this password!
    }

    public static function fromArray(array $data): self
    {
        return new self($data['id'], $data['username'], $data['password']);
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'password' => $this->password,
        ];
    }
}

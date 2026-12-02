<?php

declare(strict_types=1);

class Login
{
    private int $idPengguna;
    private string $nama;
    private string $username;
    private string $password;
    private string $role;

    public function __construct(
        int $idPengguna,
        string $nama,
        string $username,
        string $hashPassword,
        string $role
    ) {
        $this->idPengguna = $idPengguna;
        $this->nama = $nama;
        $this->username = $username;
        $this->password = $hashPassword;
        $this->role = $role;
    }

    public function login(string $username, string $password, array &$sesi): bool
    {
        if ($username !== $this->username || !password_verify($password, $this->password)) {
            return false;
        }

        $sesi['pengguna'] = [
            'idPengguna' => $this->idPengguna,
            'nama' => $this->nama,
            'username' => $this->username,
            'role' => $this->role,
        ];

        return true;
    }

    public function logout(array &$sesi): void
    {
        unset($sesi['pengguna']);
    }
}

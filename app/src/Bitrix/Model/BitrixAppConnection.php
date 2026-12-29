<?php

declare(strict_types=1);

namespace App\Bitrix\Model;

class BitrixAppConnection
{
    public function __construct(
        private string $code,
        private string $clientId,
        private string $clientSecret,
        private ?string $memberId = null,
        private ?string $domain = null,
        private ?string $applicationToken = null,
        private ?string $accessToken = null,
        private ?string $refreshToken = null,
        private ?\DateTimeImmutable $expiresAt = null,
    ) {
    }

    public function getCode(): string { return $this->code; }
    public function getClientId(): string { return $this->clientId; }
    public function getClientSecret(): string { return $this->clientSecret; }
    public function getMemberId(): ?string { return $this->memberId; }
    public function getDomain(): ?string { return $this->domain; }
    public function getApplicationToken(): ?string { return $this->applicationToken; }
    public function getAccessToken(): ?string { return $this->accessToken; }
    public function getRefreshToken(): ?string { return $this->refreshToken; }
    public function getExpiresAt(): ?\DateTimeImmutable { return $this->expiresAt; }

    public function installOnPortal(
        string $memberId,
        string $domain,
        string $accessToken,
        string $refreshToken,
        string $applicationToken,
        int $expiresIn = 3600,
    ): void {
        $this->memberId = $memberId;
        $this->domain = $domain;
        $this->accessToken = $accessToken;
        $this->refreshToken = $refreshToken;
        $this->applicationToken = $applicationToken;
        $this->expiresAt = new \DateTimeImmutable("+{$expiresIn} seconds");
    }

    public function updateTokens(string $accessToken, string $refreshToken, int $expiresTimestamp): void
    {
        $this->accessToken = $accessToken;
        $this->refreshToken = $refreshToken;
        $this->expiresAt = (new \DateTimeImmutable())->setTimestamp($expiresTimestamp);
    }
}

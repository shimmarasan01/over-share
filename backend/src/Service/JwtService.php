<?php
namespace App\Service;

use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\UnencryptedToken;
use Lcobucci\JWT\Validation\Constraint\ValidAt;
use Lcobucci\Clock\SystemClock;
use DateTimeImmutable;
use Lcobucci\JWT\Token\Plain;

class JwtService
{
    private Configuration $config;

    public function __construct()
    {
        $secret = $_ENV['JWT_SECRET'] ?? '';
        $this->config = Configuration::forSymmetricSigner(
            new \Lcobucci\JWT\Signer\Hmac\Sha256(),
            \Lcobucci\JWT\Signer\Key\InMemory::plainText($secret)
        );
    }

    /** Create a new token for the given user ID */
    public function createToken(string $userId): string
    {
        $now = new DateTimeImmutable();
        $token = $this->config->builder()
            ->issuedBy('over-share')
            ->permittedFor('over-share-client')
            ->identifiedBy(bin2hex(random_bytes(8)))
            ->issuedAt($now)
            ->expiresAt($now->modify('+1 day'))
            ->withClaim('userId', $userId)
            ->getToken($this->config->signer(), $this->config->signingKey());

        return $token->toString();
    }

    /** Validate and decode token */
    public function validateToken(string $jwt): ?Plain
    {
        try {
            $token = $this->config->parser()->parse($jwt);
            if (!$token instanceof Plain) {
                return null;
            }
    
            $constraints = [
                new ValidAt(SystemClock::fromUTC())
            ];
    
            $this->config->validator()->assert($token, ...$constraints);
    
            return $token;
        } catch (\Throwable $e) {
            return null;
        }
    }
}

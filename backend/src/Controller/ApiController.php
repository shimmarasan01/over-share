<?php
namespace App\Controller;

use App\Service\DynamoDbService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Request;
use Ramsey\Uuid\Uuid;
use Lcobucci\JWT\Configuration;
use App\Service\JwtService;

class ApiController extends AbstractController
{

    private DynamoDbService $dynamo;
    private Configuration $jwtConfig;

    public function __construct(DynamoDbService $dynamo)
    {
        $this->dynamo = $dynamo;

        // Configuring JWT
        $this->jwtConfig = Configuration::forSymmetricSigner(
            new \Lcobucci\JWT\Signer\Hmac\Sha256(),
            \Lcobucci\JWT\Signer\Key\InMemory::plainText($_ENV['JWT_SECRET'] ?? '')
        );
    }

    #[Route('/api/createUser', methods: ['POST'])]
    public function createUser(Request $req, DynamoDbService $dynamo): JsonResponse
    {
        $data = json_decode($req->getContent(), true);

        $username = $data['username'] ?? '';
        $password = $data['password'] ?? '';
    
        if (!$username || !$password) {
            return $this->json(['error' => 'Username and password are required'], 400);
        }

        // Check if username already exists
        $existing = $dynamo->getUserByUsername($username);
        if ($existing) {
            return $this->json(['error' => 'Username already taken'], 409);
        }

        $id = Uuid::uuid4()->toString();

        $result = $dynamo->createUser($id, $data['username'], $data['password']);
        return $this->json($result);
    }

    #[Route('/api/getUser/{userId}', methods: ['GET'])]
    public function getUserById(string $userId, DynamoDbService $dynamo): JsonResponse
    {
        $result = $dynamo->getUserById($userId);

        if (isset($result['error'])) {
            return $this->json(['error' => $result['error']], 404);
        }

        return $this->json($result);
    }

    #[Route('/api/updateUser/{userId}', methods: ['POST'])]
    public function updateUser(string $userId, Request $req, DynamoDbService $dynamo): JsonResponse
    {
        $data = json_decode($req->getContent(), true) ?? [];

        $result = $dynamo->updateUser(
            $userId,
            $data['name'] ?? null,
            $data['bio'] ?? null
        );

        if (isset($result['error'])) {
            return $this->json(['error' => $result['error']], 404);
        }

        return $this->json($result);
    }

    #[Route('/api/user/{userId}', methods: ['POST'])]
    public function getUserHistory(string $userId, Request $req, DynamoDbService $dynamo): JsonResponse
    {
        $data = json_decode($req->getContent(), true);
        $lat = (float) ($data['lat'] ?? 0);
        $lng = (float) ($data['lng'] ?? 0);
        $radius = (float) ($data['radius'] ?? 500);

        $result = $dynamo->getUserPosts($lat, $lng, $radius, $userId);
        return $this->json($result);
    }

    #[Route('/api/createPost', methods: ['POST'])]
    public function createPost(Request $req, DynamoDbService $dynamo): JsonResponse
    {
        $data = json_decode($req->getContent(), true);
        $id = Uuid::uuid4()->toString();
    
        $result = $dynamo->createPost(
            $id,
            $data['userId'],
            $data['content'],
            $data['lat'],
            $data['lng']
        );
    
        return $this->json($result);
    }

    #[Route('/api/toggleReaction', methods: ['POST'])]
    public function toggleReaction(Request $req, DynamoDbService $dynamo): JsonResponse
    {
        $data = json_decode($req->getContent(), true);
        $result = $dynamo->toggleReaction($data['userId'], $data['postId'], $data['reactionType']);
        return $this->json($result);
    }

    #[Route('/api/feed', methods: ['POST'])]
    public function getFeed(Request $req, DynamoDbService $dynamo): JsonResponse
    {
        $data = json_decode($req->getContent(), true);
    
        if (!isset($data['lat'], $data['lng'])) {
            return $this->json(['error' => 'Latitude and longitude required'], 400);
        }
    
        $lat = (float) $data['lat'];
        $lng = (float) $data['lng'];
        $radiusKm = isset($data['radius']) ? (float) $data['radius'] : 500;
        
        $result = $dynamo->getFeed($lat, $lng, $radiusKm, $data['userId']);
    
        return $this->json($result);
    }

    #[Route('/api/login', methods: ['POST'])]
    public function login(Request $req, DynamoDbService $dynamo, JwtService $jwt): JsonResponse
    {
        $data = json_decode($req->getContent(), true);
    
        if (empty($data['username']) || empty($data['password'])) {
            return $this->json(['error' => 'Username and password required'], 400);
        }
    
        $user = $dynamo->getUserByUsername($data['username']);
    
        if (isset($user['error']) || !password_verify($data['password'], $user['password'])) {
            return $this->json(['error' => 'Invalid credentials'], 401);
        }
    
        $token = $jwt->createToken($user['userId']);

        return $this->json([
            'token' => $token,
            'user' => [
                'userId' => $user['userId'],
                'username' => $user['username'],
                'name' => $user['name'],
                'bio' => $user['bio']
            ]
        ]);
    }
}

<?php
namespace App\Service;

use Aws\DynamoDb\DynamoDbClient;
use Aws\DynamoDb\Exception\DynamoDbException;
use Aws\DynamoDb\Marshaler;

class DynamoDbService
{
    private DynamoDbClient $client;
    private Marshaler $marshaler;

    public function __construct()
    {
        $this->client = new DynamoDbClient([
            'region' => 'local',
            'version' => 'latest',
            'endpoint' => $_ENV['AWS_DYNAMODB_ENDPOINT'] ?? '',
        ]);
        $this->marshaler = new Marshaler();
    }
    
    /** Add/Remove a user's reaction for a post */
    public function toggleReaction(string $userId, string $postId, string $reactionType): array
    {
        try {
            // Check if user already reacted
            $existing = $this->client->getItem([
                'TableName' => 'UserReactions',
                'Key' => [
                    'postId' => ['S' => $postId],
                    'userId' => ['S' => $userId],
                ],
            ]);

            if (isset($existing['Item'])) {
                $current = $this->marshaler->unmarshalItem($existing['Item']);
                // If same reaction, remove it
                if ($current['reactionType'] === $reactionType) {
                    $this->client->deleteItem([
                        'TableName' => 'UserReactions',
                        'Key' => [
                            'postId' => ['S' => $postId],
                            'userId' => ['S' => $userId],
                        ],
                    ]);
                    return ['message' => 'Reaction removed', 'active' => false];
                }
            }

            // Otherwise, set the reaction
            $this->client->putItem([
                'TableName' => 'UserReactions',
                'Item' => [
                    'postId' => ['S' => $postId],
                    'userId' => ['S' => $userId],
                    'reactionType' => ['S' => $reactionType],
                    'createdAt' => ['N' => (string) time()],
                ],
            ]);

            return ['message' => 'Reaction added', 'active' => true];
        } catch (\Aws\DynamoDb\Exception\DynamoDbException $e) {
            return ['error' => $e->getMessage()];
        }
    }
    
    /** Create a user */
    public function createUser(string $userId, string $username, string $plainPassword): array
    {
        $hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);

        $item = [
            'userId' => $userId,
            'username' => $username,
            'password' => $hashedPassword,
            'name' => '',
            'bio' => '',
            'createdAt' => time()
        ];

        return $this->putItem('Users', $item);
    }

    /** Getting the user by ID */
    public function getUserById(string $userId): array
    {
        try {
            $result = $this->client->getItem([
                'TableName' => 'Users',
                'Key' => [
                    'userId' => ['S' => $userId],
                ],
            ]);

            if (!isset($result['Item'])) {
                return ['error' => 'User not found'];
            }

            $user = $this->marshaler->unmarshalItem($result['Item']);

            return $user;

        } catch (DynamoDbException $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /** Update user profile */
    public function updateUser(string $userId, ?string $name, ?string $bio): array
    {
        try {
            $updateExpressions = [];
            $expressionAttributeValues = [];
            $expressionAttributeNames = [];

            if ($name !== null) {
                $updateExpressions[] = '#name = :name';
                $expressionAttributeNames['#name'] = 'name';
                $expressionAttributeValues[':name'] = ['S' => $name];
            }
            if ($bio !== null) {
                $updateExpressions[] = '#bio = :bio';
                $expressionAttributeNames['#bio'] = 'bio';
                $expressionAttributeValues[':bio'] = ['S' => $bio];
            }

            if (empty($updateExpressions)) {
                return ['message' => 'Nothing to update'];
            }

            $updateExpression = 'SET ' . implode(', ', $updateExpressions);

            $result = $this->client->updateItem([
                'TableName' => 'Users',
                'Key' => [
                    'userId' => ['S' => $userId],
                ],
                'UpdateExpression' => $updateExpression,
                'ExpressionAttributeNames' => $expressionAttributeNames,
                'ExpressionAttributeValues' => $expressionAttributeValues,
                'ConditionExpression' => 'attribute_exists(userId)',
                'ReturnValues' => 'ALL_NEW',
            ]);

            $updatedUser = $this->marshaler->unmarshalItem($result['Attributes']);

            return $updatedUser;

        } catch (\Aws\DynamoDb\Exception\DynamoDbException $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /** Create a post */
    public function createPost(string $postId, string $userId, string $content, float $lat, float $lng): array
    {
        $item = [
            'postId' => $postId,
            'userId' => $userId,
            'content' => $content,
            'lat' => $lat,
            'lng' => $lng,
            'createdAt' => time()
        ];

        return $this->putItem('Posts', $item);
    }

    /** Get all posts created by the user */
    public function getUserPosts(float $lat, float $lng, float $radiusKm = 500, string $userId): array
    {
        try {
            $result = $this->client->query([
                'TableName' => 'Posts',
                'IndexName' => 'userId-index',
                'KeyConditionExpression' => 'userId = :uid',
                'ExpressionAttributeValues' => [
                    ':uid' => ['S' => $userId],
                ],
            ]);

            if (empty($result['Items'])) {
                return ['message' => 'No posts found for this user', 'posts' => []];
            }

            $posts = [];
            foreach ($result['Items'] as $item) {
                $post = $this->marshaler->unmarshalItem($item);

                if (!isset($post['lat']) || !isset($post['lng'])) {
                    continue;
                }

                $postLat = (float) $post['lat'];
                $postLng = (float) $post['lng'];

                // Calculate KM distance
                $distanceKm = $this->haversineDistance($lat, $lng, $postLat, $postLng);
                $post['distance'] = $distanceKm;

                // Only include if posts within radius
                if ($distanceKm > $radiusKm) {
                    continue;
                }

                // Fetch all reactions for this post
                $reactionsResult = $this->client->query([
                    'TableName' => 'UserReactions',
                    'KeyConditionExpression' => 'postId = :pid',
                    'ExpressionAttributeValues' => [
                        ':pid' => ['S' => $post['postId']],
                    ],
                ]);

                $aggregated = [];
                $userReaction = null;

                foreach ($reactionsResult['Items'] as $item) {
                    $r = $this->marshaler->unmarshalItem($item);
                    $type = $r['reactionType'] ?? 'unknown';
                    $aggregated[$type] = ($aggregated[$type] ?? 0) + 1;

                    if ($userId && $r['userId'] === $userId) {
                        $userReaction = $type;
                    }
                }

                // For getting the "username"
                $user = $this->client->getItem([
                    'TableName' => 'Users',
                    'Key' => ['userId' => ['S' => $post['userId']]],
                ]);

                if (isset($user['Item'])) {
                    $userData = $this->marshaler->unmarshalItem($user['Item']);
                    $post['username'] = $userData['username'];
                }

                $post['reactions'] = $aggregated;
                $post['userReaction'] = $userReaction;

                $posts[] = $post;
            }

            // Sort latest posts first
            usort($posts, fn($a, $b) => $b['createdAt'] <=> $a['createdAt']);

            return ['posts' => $posts];

        } catch (\Aws\DynamoDb\Exception\DynamoDbException $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /** Get posts near the user's current location */
    public function getFeed(float $lat, float $lng, float $radiusKm = 500, string $userId): array
    {
        try {
            $result = $this->client->scan([
                'TableName' => 'Posts',
            ]);

            if (empty($result['Items'])) {
                return ['posts' => []];
            }

            $posts = [];
            foreach ($result['Items'] as $item) {
                $post = $this->marshaler->unmarshalItem($item);

                if (!isset($post['lat']) || !isset($post['lng'])) {
                    continue;
                }

                $postLat = (float) $post['lat'];
                $postLng = (float) $post['lng'];

                // CCalculate KM distance
                $distanceKm = $this->haversineDistance($lat, $lng, $postLat, $postLng);
                $post['distance'] = $distanceKm;

                // Only include if posts within radius
                if ($distanceKm > $radiusKm) {
                    continue;
                }

                // Fetch all reactions for this post
                $reactionsResult = $this->client->query([
                    'TableName' => 'UserReactions',
                    'KeyConditionExpression' => 'postId = :pid',
                    'ExpressionAttributeValues' => [
                        ':pid' => ['S' => $post['postId']],
                    ],
                ]);

                $aggregated = [];
                $userReaction = null;

                foreach ($reactionsResult['Items'] as $item) {
                    $r = $this->marshaler->unmarshalItem($item);
                    $type = $r['reactionType'] ?? 'unknown';
                    $aggregated[$type] = ($aggregated[$type] ?? 0) + 1;

                    if ($userId && $r['userId'] === $userId) {
                        $userReaction = $type;
                    }
                }

                // For getting the "username"
                $user = $this->client->getItem([
                    'TableName' => 'Users',
                    'Key' => ['userId' => ['S' => $post['userId']]],
                ]);

                if (isset($user['Item'])) {
                    $userData = $this->marshaler->unmarshalItem($user['Item']);
                    $post['username'] = $userData['username'];
                }

                $post['reactions'] = $aggregated;
                $post['userReaction'] = $userReaction;

                $posts[] = $post;
            }

            // Sort latest posts first
            usort($posts, fn($a, $b) => $b['createdAt'] <=> $a['createdAt']);

            return ['posts' => $posts];

        } catch (\Aws\DynamoDb\Exception\DynamoDbException $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /** Formula to calculate distance in KM between two points */
    private function haversineDistance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371; // KM
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat/2) * sin($dLat/2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($dLng/2) * sin($dLng/2);
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
        return $earthRadius * $c;
    }

    /** Get user by username */
    public function getUserByUsername(string $username): ?array
    {
        $result = $this->client->scan([
            'TableName' => 'Users',
            'FilterExpression' => 'username = :u',
            'ExpressionAttributeValues' => [
                ':u' => ['S' => $username],
            ],
        ]);
    
        if (!empty($result['Items'])) {
            return $this->marshaler->unmarshalItem($result['Items'][0]);
        }
    
        return null;
    }

    private function putItem(string $table, array $item): array
    {
        try {
            $this->client->putItem([
                'TableName' => $table,
                'Item' => $this->marshaler->marshalItem($item)
            ]);
            return ['message' => "Inserted into $table", 'item' => $item];
        } catch (DynamoDbException $e) {
            return ['error' => $e->getMessage()];
        }
    }
}

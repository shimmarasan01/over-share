<?php
namespace App\Command;

use Aws\DynamoDb\DynamoDbClient;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:dynamodb:migrate')]
class DynamoDbMigrateCommand extends Command
{
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $client = new DynamoDbClient([
            'region' => 'local',
            'version' => 'latest',
            'endpoint' => $_ENV['AWS_DYNAMODB_ENDPOINT'] ?? '',
        ]);

        $tables = $client->listTables()['TableNames'];

        $definitions = [
            'Users' => [
                'AttributeDefinitions' => [
                    ['AttributeName' => 'userId', 'AttributeType' => 'S'],
                ],
                'KeySchema' => [
                    ['AttributeName' => 'userId', 'KeyType' => 'HASH'],
                ],
            ],
            'Posts' => [
                'AttributeDefinitions' => [
                    ['AttributeName' => 'postId', 'AttributeType' => 'S'],
                    ['AttributeName' => 'userId', 'AttributeType' => 'S'],
                ],
                'KeySchema' => [
                    ['AttributeName' => 'postId', 'KeyType' => 'HASH'],
                ],
                'GlobalSecondaryIndexes' => [
                    [
                        'IndexName' => 'userId-index',
                        'KeySchema' => [
                            ['AttributeName' => 'userId', 'KeyType' => 'HASH'],
                        ],
                        'Projection' => ['ProjectionType' => 'ALL'],
                    ],
                ],
            ],
            'UserReactions' => [
                'AttributeDefinitions' => [
                    ['AttributeName' => 'postId', 'AttributeType' => 'S'],
                    ['AttributeName' => 'userId', 'AttributeType' => 'S'],
                ],
                'KeySchema' => [
                    ['AttributeName' => 'postId', 'KeyType' => 'HASH'],
                    ['AttributeName' => 'userId', 'KeyType' => 'RANGE'],
                ],
            ],
        ];

        foreach ($definitions as $name => $schema) {
            if (in_array($name, $tables)) {
                $output->writeln("Table $name already exists");
                continue;
            }

            $client->createTable(array_merge($schema, [
                'TableName' => $name,
                'BillingMode' => 'PAY_PER_REQUEST',
            ]));

            $output->writeln("Created table: $name");
        }

        return Command::SUCCESS;
    }
}

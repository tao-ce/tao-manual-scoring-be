<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20241023221536 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Migrate existing Deliveries and Items to be compatible with new model, to keep them as usable.';
    }

    public function up(Schema $schema): void
    {
        $deliveries = $this->connection->executeQuery('SELECT * from deliveries')->fetchAllAssociative();

        foreach ($deliveries as $delivery) {
            $this->connection->executeQuery(
                'UPDATE items SET tao_delivery_id = :tao_delivery_id, test_title = :test_title, tenant_id = :tenant_id, test_qti_identifier = :test_qti_identifier, received_at = :received_at WHERE delivery_id = :id',
                $delivery
            );
        }

        $items = $this->connection->executeQuery(
            "SELECT id from items where outcome_declarations::text = '[]'"
        )->fetchFirstColumn();

        foreach ($items as $item) {
            $outcomeDeclarations = $this->connection->executeQuery(
                'SELECT id, qti_identifier, interpretation, long_interpretation, minimum_value, maximum_value from outcome_declarations where item_id = :id',
                ['id' => $item]
            )->fetchAllAssociative();

            $newOutcomeDeclarations = [];

            foreach ($outcomeDeclarations as $outcomeDeclaration) {
                $newOutcomeDeclarations[] = [
                    'id' => $outcomeDeclaration['id'],
                    'qtiIdentifier' => $outcomeDeclaration['qti_identifier'],
                    'interpretation' => $outcomeDeclaration['interpretation'],
                    'longInterpretation' => $outcomeDeclaration['long_interpretation'],
                    'minimumValue' => $outcomeDeclaration['minimum_value'],
                    'maximumValue' => $outcomeDeclaration['maximum_value'],
                ];
            }

            $this->connection->executeQuery(
                'UPDATE items SET outcome_declarations = :outcome_declarations where id = :id',
                [
                    'id' => $item,
                    'outcome_declarations' => json_encode($newOutcomeDeclarations),
                ]
            );
        }

    }

    public function down(Schema $schema): void
    {

    }
}

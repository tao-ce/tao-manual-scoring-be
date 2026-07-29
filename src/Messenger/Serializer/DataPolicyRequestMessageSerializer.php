<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Messenger\Serializer;

use App\Messenger\Message\DataPolicy\FullRemovalCheckRequestMessage;
use App\Messenger\Message\DataPolicy\RemovalRequestMessage;
use InvalidArgumentException;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Exception\MessageDecodingFailedException;
use Symfony\Component\Messenger\Transport\Serialization\SerializerInterface;

/**
 * Pub/Sub payload is "double wrapped":
 * - outer JSON object with {headers, body}
 * - inner body is a JSON string.
 */
final class DataPolicyRequestMessageSerializer implements SerializerInterface
{
    public function decode(array $encodedEnvelope): Envelope
    {
        if (!array_key_exists('body', $encodedEnvelope)) {
            throw new MessageDecodingFailedException('Missing "body" key in encoded envelope.');
        }

        $body = $encodedEnvelope['body'];

        if (!is_string($body)) {
            throw new MessageDecodingFailedException('Invalid "body": expected JSON string.');
        }

        $decodedBody = json_decode($body, true);
        if (!is_array($decodedBody)) {
            throw new MessageDecodingFailedException(sprintf(
                'Invalid JSON in "body": %s',
                json_last_error_msg()
            ));
        }

        $body = $decodedBody;

        $headers = $encodedEnvelope['headers'] ?? [];
        $type = is_array($headers) ? ($headers['type'] ?? '') : '';

        try {
            $message = match ($type) {
                'data-policy-removal-topic' => RemovalRequestMessage::fromArray($body),
                'data-policy-full-removal-check-topic' => FullRemovalCheckRequestMessage::fromArray($body),
                default => $this->fallbackMessage($body),
            };
        } catch (InvalidArgumentException $e) {
            throw new MessageDecodingFailedException(
                sprintf('Failed to decode data policy request message: %s', $e->getMessage()),
                0,
                $e
            );
        }

        return new Envelope($message);
    }

    /**
     * `@SuppressWarnings`(PHPMD.UnusedFormalParameter)
     */
    public function encode(Envelope $envelope): array
    {
        // Requests are only consumed; encoding not expected.
        return [];
    }

    /**
     * If header is missing/misconfigured, try to infer based on payload shape.
     */
    private function fallbackMessage(array $body): object
    {
        if (array_key_exists('metadata', $body) || array_key_exists('uniqueId', $body)) {
            return RemovalRequestMessage::fromArray($body);
        }

        return FullRemovalCheckRequestMessage::fromArray($body);
    }
}

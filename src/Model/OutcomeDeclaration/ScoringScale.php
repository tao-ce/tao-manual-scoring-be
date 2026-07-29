<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

namespace App\Model\OutcomeDeclaration;

use InvalidArgumentException;

class ScoringScale
{
    private string $uri;
    private string $label;
    private string $domain;
    private array $scales = [];

    /**
     * @param array $data Outcome declaration interpretation scale information after resolution.
     *  Example:
     *  {
     *       "uri":"http://www.tao.lu/Ontologies/TAO.rdf#CERF-A1-A2",
     *       "label":"CEFR SCALE A1-A2",
     *       "domain":"http://www.tao.lu/Ontologies/TAO.rdf#Scale",
     *       "scale":{
     *           "1":"Under A1",
     *           "2":"A1",
     *           "3":"A2"
     *       }
     *  }
     */
    public function __construct(array $data)
    {
        if (!isset($data['uri']) || !is_string($data['uri'])) {
            throw new InvalidArgumentException('Invalid URI');
        }
        if (!isset($data['label']) || !is_string($data['label'])) {
            throw new InvalidArgumentException('Invalid Label');
        }
        if (!isset($data['domain']) || !is_string($data['domain'])) {
            throw new InvalidArgumentException('Invalid Domain');
        }
        if (!isset($data['scale']) || !is_array($data['scale'])) {
            throw new InvalidArgumentException('Invalid Scale');
        }

        $this->uri = $data['uri'];
        $this->label = $data['label'];
        $this->domain = $data['domain'];
        $this->scales = $data['scale'];
    }

    public function getUri(): string
    {
        return $this->uri;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getDomain(): string
    {
        return $this->domain;
    }

    public function getScales(): array
    {
        return $this->scales;
    }

    public function getScale(int $num)
    {
        return $this->scales[$num] ?? null;
    }
}

<?php

declare(strict_types=1);

namespace AvitoAds\Model;

/**
 * Креатив в дереве аккаунта (`GroupTreeNode::getCreatives()`).
 */
final class CreativeTreeNode extends AbstractModel
{
    public function getId(): ?int
    {
        return $this->getInt('id');
    }

    public function getName(): ?string
    {
        return $this->getString('name');
    }
}

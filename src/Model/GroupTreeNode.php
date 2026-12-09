<?php

declare(strict_types=1);

namespace AvitoAds\Model;

/**
 * Группа в дереве аккаунта (`CampaignTreeNode::getGroups()`).
 */
final class GroupTreeNode extends AbstractModel
{
    public function getId(): ?int
    {
        return $this->getInt('id');
    }

    public function getName(): ?string
    {
        return $this->getString('name');
    }

    /**
     * Креативы группы; [] — креативов нет.
     *
     * @return CreativeTreeNode[]
     */
    public function getCreatives(): array
    {
        return $this->getModelList('creatives', CreativeTreeNode::class);
    }
}

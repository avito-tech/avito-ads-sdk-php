<?php

declare(strict_types=1);

namespace AvitoAds\Model;

/**
 * Кампания в дереве аккаунта (`EntityTree::getCampaigns()`).
 */
final class CampaignTreeNode extends AbstractModel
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
     * Группы кампании; [] — групп нет.
     *
     * @return GroupTreeNode[]
     */
    public function getGroups(): array
    {
        return $this->getModelList('groups', GroupTreeNode::class);
    }
}

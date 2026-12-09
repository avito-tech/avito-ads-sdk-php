<?php

declare(strict_types=1);

namespace AvitoAds\Model;

/**
 * Дерево кампаний, групп и креативов аккаунта (`AccountResource::getEntityTree()`).
 *
 * Для каждой сущности доступны только ID и название.
 */
final class EntityTree extends AbstractModel
{
    /**
     * Кампании с вложенными группами и креативами; [] — кампаний нет.
     *
     * @return CampaignTreeNode[]
     */
    public function getCampaigns(): array
    {
        return $this->getModelList('campaigns', CampaignTreeNode::class);
    }
}

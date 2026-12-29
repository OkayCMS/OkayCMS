<?php


namespace Okay\Modules\OkayCMS\NovaposhtaCost\Entities;


use Okay\Core\Entity\Entity;
use Okay\Entities\OrdersEntity;

class NPCostDeliveryDataEntity extends Entity
{
    protected static $fields = [
        'id',
        'city_id',
        'warehouse_id',
        'order_id',
        'delivery_term',
        'redelivery',
        'city_name',
        'area_name',
        'region_name',
        'street',
        'house',
        'apartment',
    ];

    protected static $table = '__okaycms__np_cost_delivery_data';
    protected static $tableAlias = 'npdd';
    
    public function getByOrderId($orderId)
    {
        if (empty($orderId)) {
            return null;
        }

        $this->setUp();

        $filter['order_id'] = (int)$orderId;

        $this->buildFilter($filter);
        $this->select->cols($this->getAllFields());

        $this->db->query($this->select);
        return $this->getResult();
    }

    public function getPopularCityRefs(int $limit): array
    {
        $sql = $this->queryFactory->newSqlQuery();
        $sql->setStatement(sprintf("
                SELECT npdd.city_id
                FROM %s npdd
                INNER JOIN %s o ON o.id = npdd.order_id
                INNER JOIN %s npc ON npc.ref = npdd.city_id
                WHERE npdd.warehouse_id != ''
                GROUP BY npdd.city_id
                ORDER BY COUNT(npdd.id) DESC, MAX(npdd.id) DESC
                LIMIT %d
            ",
            self::getTable(),
            OrdersEntity::getTable(),
            NPCitiesEntity::getTable(),
            $limit
        ));
        $this->db->query($sql);
        return $this->db->results('city_id');
    }
    
}
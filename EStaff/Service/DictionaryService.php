<?php

namespace App\EStaff\Service;

use Bitrix\Main\Loader;
use App\Entities\Regions\Helper as RegionsHelper;
use App\EStaff\Exceptions\DomainException;

/**
 * Service for importing and updating location records in the regions highload block.
 */
class DictionaryService
{
    /**
     * @param array<int, array{
     *   id:string,
     *   name?:string,
     *   parent_id?:string|null
     * }> $items
     *
     * @return void
     *
     * @throws DomainException
     */
    public function putLocations(array $items): void
    {
        if (!Loader::includeModule('highloadblock')) {
            throw new DomainException('Unable to load highloadblock module');
        }

        $entityClass = RegionsHelper::getEntityClass();

        foreach ($items as $item) {
            $xmlId = $item['id'] ?? null;
            $name = $item['name'] ?? '';
            $parentId = $item['parent_id'] ?? null;

            if (!$xmlId) {
                continue;
            }

            $existing = $entityClass::getList([
                'filter' => ['UF_REGION_ID' => $xmlId],
                'limit' => 1,
            ])->fetch();

            $fields = [
                'UF_REGION_ID' => $xmlId,
                'UF_NAME' => $name,
                'UF_PARENT_ID' => $parentId,
            ];

            if ($existing) {
                $entityClass::update($existing['ID'], $fields);
            } else {
                $entityClass::add($fields);
            }
        }
    }
}

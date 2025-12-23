<?php

namespace App\EStaff\Service;

use Bitrix\Main\LoaderException;
use CIBlockElement;
use Bitrix\Main\Loader;
use App\EStaff\Exceptions\DomainException;

/**
 * Vacancy application service.
 */
class VacancyService
{
    private const IBLOCK_ID = 84;

    /**
     * @param array{
     *   code:string,
     *   name?:string,
     *   commentHtml?:string,
     *   locationId?:string|int|null,
     *   minSalary?:string|int|null,
     *   maxSalary?:string|int|null
     * } $data
     *
     * @return int
     *
     * @throws DomainException
     * @throws LoaderException
     */
    public function add(array $data): int
    {
        $code = trim($data['code'] ?? '');
        $name = trim($data['name'] ?? '');
        $commentHtml = $data['commentHtml'] ?? '';
        $locationId = $data['locationId'] ?? null;
        $minSalary = $data['minSalary'] ?? null;
        $maxSalary = $data['maxSalary'] ?? null;

        // бизнес-валидация
        if ($code === '') {
            throw new DomainException('Vacancy code is required');
        }

        $this->ensureIblock();

        $exists = CIBlockElement::GetList(
            [],
            ['IBLOCK_ID' => self::IBLOCK_ID, '=CODE' => $code],
            false,
            false,
            ['ID']
        )->Fetch();

        if ($exists) {
            throw new DomainException("Vacancy with code {$code} already exists");
        }

        $el = new CIBlockElement();

        $id = $el->Add([
            'IBLOCK_ID' => self::IBLOCK_ID,
            'ACTIVE' => 'Y',
            'NAME' => $name ?: "Вакансия {$code}",
            'CODE' => $code,
            'DETAIL_TEXT' => $commentHtml,
            'PROPERTY_VALUES' => [
                'MIN_SALARY' => $minSalary,
                'MAX_SALARY' => $maxSalary,
                'LOCATION' => $locationId,
            ],
        ]);

        if (!$id) {
            throw new DomainException('Failed to create vacancy: ' . $el->LAST_ERROR);
        }

        return (int)$id;
    }

    /**
     * @param array{
     *   id:int,
     *   code?:string,
     *   name?:string,
     *   commentHtml?:string,
     *   locationId?:string|int|null,
     *   minSalary?:string|int|null,
     *   maxSalary?:string|int|null
     * } $data
     *
     * @return void
     *
     * @throws DomainException
     * @throws LoaderException
     */
    public function edit(array $data): void
    {
        $id = (int)($data['id'] ?? 0);

        if ($id <= 0) {
            throw new DomainException('vacancy_id missing or invalid');
        }

        $this->ensureIblock();

        $fields = [
            'NAME' => $data['name'] ?? null,
            'CODE' => $data['code'] ?? null,
            'DETAIL_TEXT' => $data['commentHtml'] ?? null,
            'PROPERTY_VALUES' => [
                'MIN_SALARY' => $data['minSalary'] ?? null,
                'MAX_SALARY' => $data['maxSalary'] ?? null,
                'LOCATION' => $data['locationId'] ?? null,
            ],
        ];

        // чистим null, чтобы не затирать поля
        $fields = array_filter($fields, static fn($v) => $v !== null);

        $el = new CIBlockElement();

        if (!$el->Update($id, $fields)) {
            throw new DomainException('Failed to update vacancy: ' . $el->LAST_ERROR);
        }
    }


    /**
     * @param array{
     *   vacancyId:int
     * } $data
     *
     * @return void
     *
     * @throws DomainException
     * @throws LoaderException
     */
    public function delete(array $data): void
    {
        $vacancyId = (int)($data['vacancyId'] ?? 0);

        if ($vacancyId <= 0) {
            throw new DomainException('vacancy_id missing or invalid');
        }

        $this->ensureIblock();

        $exists = CIBlockElement::GetByID($vacancyId)->Fetch();
        if (!$exists) {
            throw new DomainException("Vacancy {$vacancyId} not found");
        }

        if (!CIBlockElement::Delete($vacancyId)) {
            throw new DomainException("Failed to delete vacancy {$vacancyId}");
        }
    }


    /**
     * @return array<int, array{
     *   id:int,
     *   name:string,
     *   code:string,
     *   locationId:string|int|null,
     *   minSalary:string|int|null,
     *   maxSalary:string|int|null,
     *   comment:string,
     *   startDate:string
     * }>
     *
     * @throws LoaderException
     */
    public function getList(): array
    {
        $this->ensureIblock();

        $res = CIBlockElement::GetList(
            ['ID' => 'ASC'],
            [
                'IBLOCK_ID' => self::IBLOCK_ID,
                'ACTIVE' => 'Y',
            ],
            false,
            false,
            [
                'ID',
                'NAME',
                'CODE',
                'DATE_CREATE',
                'DETAIL_TEXT',
                'PROPERTY_LOCATION',
                'PROPERTY_MIN_SALARY',
                'PROPERTY_MAX_SALARY',
            ]
        );

        $items = [];

        while ($row = $res->GetNext()) {
            $items[] = [
                'id' => (int)$row['ID'],
                'name' => $row['NAME'],
                'code' => $row['CODE'],
                'locationId' => $row['PROPERTY_LOCATION_VALUE'],
                'minSalary' => $row['PROPERTY_MIN_SALARY_VALUE'],
                'maxSalary' => $row['PROPERTY_MAX_SALARY_VALUE'],
                'comment' => $row['~DETAIL_TEXT'],
                'startDate' => $row['DATE_CREATE'],
            ];
        }

        return $items;
    }

    /**
     * @param int $vacancyId
     * @return string
     *
     * @throws DomainException
     */
    public function getUrl(int $vacancyId): string
    {
        if ($vacancyId <= 0) {
            throw new DomainException('Invalid vacancy_id');
        }

        return "/services/vacancies/{$vacancyId}/";
    }

    /**
     * @throws LoaderException
     * @throws DomainException
     */
    private function ensureIblock(): void
    {
        if (!Loader::includeModule('iblock')) {
            throw new DomainException('Unable to load iblock module');
        }
    }
}

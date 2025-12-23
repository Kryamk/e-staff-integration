<?php

use Bitrix\Main\Application;
use App\EStaff\Service\DictionaryService;
use App\EStaff\Service\VacancyService;
use App\EStaff\Soap\SoapException;
use App\EStaff\Soap\SoapRequest;
use App\EStaff\Soap\SoapResponse;
use App\EStaff\Exceptions\DomainException;

const NO_KEEP_STATISTIC = true;
const NOT_CHECK_PERMISSIONS = true;

if (PHP_SAPI === 'cli') {
    $_SERVER['DOCUMENT_ROOT'] = realpath(__DIR__ . '/../../..');
}

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

try {
    if (!\CModule::IncludeModule('iblock')) {
        throw new SoapException('Unable to load iblock module');
    }

    $request = SoapRequest::fromGlobals();
    $method = $request->getMethod();

    $response = new SoapResponse();

    switch ($method) {
        case 'AddVacancy':
            $body = $request->getBody();

            $data = [
                'code' => trim((string)$body->code),
                'name' => trim((string)$body->position_name),
                'commentHtml' => (string)$body->html_comment,
                'locationId' => (string)$body->location_id,
                'minSalary' => (string)$body->min_salary,
                'maxSalary' => (string)$body->max_salary,
            ];

            $vacancyId = (new VacancyService())->add($data);

            $response->success('AddVacancyResponse', [
                'vacancy_id' => $vacancyId,
            ]);

            break;

        case 'EditVacancy':
            $body = $request->getBody();

            $data = [
                'id' => (int)$body->vacancy_id,
                'code' => trim((string)$body->code),
                'name' => trim((string)$body->position_name),
                'commentHtml' => (string)$body->html_comment,
                'locationId' => (string)$body->location_id,
                'minSalary' => (string)$body->min_salary,
                'maxSalary' => (string)$body->max_salary,
            ];

            (new VacancyService())->edit($data);

            $response->success('EditVacancyResponse');

            break;

        case 'DeleteVacancy':
            $body = $request->getBody();

            $data = [
                'vacancyId' => (int)$body->vacancy_id,
            ];

            (new VacancyService())->delete($data);

            $response->success('DeleteVacancyResponse');
            break;

        case 'GetVacancies':
            $items = (new VacancyService())->getList();

            $response->successList(
                'GetVacanciesResponse',
                'vacancy',
                $items
            );
            break;

        case 'GetVacancyUrl':
            $body = $request->getBody();

            $vacancyId = (int)$body->vacancy_id;

            $path = (new VacancyService())->getUrl($vacancyId);

            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                ? 'https'
                : 'http';

            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

            $response->success('GetVacancyUrlResponse', [
                'url' => "{$scheme}://{$host}{$path}",
            ]);
            break;

        case 'PutList':
            $body = $request->getBody();

            $listId = (string)$body->list_id;

            if (!$listId) {
                throw new DomainException('list_id is required');
            }

            switch ($listId) {
                case 'locations':
                    $items = [];

                    if (isset($body->items->item)) {
                        foreach ($body->items->item as $item) {
                            $items[] = [
                                'id' => trim((string)$item->id),
                                'name' => trim((string)$item->name),
                                'parent_id' => trim((string)$item->parent_id) ?: null,
                            ];
                        }
                    }

                    (new DictionaryService())->putLocations($items);
                    break;

                default:
                    throw new DomainException('Unsupported list_id: ' . $listId);
            }

            $response->success('PutListResponse');
            break;

        default:
            throw new SoapException("Unsupported method: {$method}");
    }

    header('Content-Type: text/xml; charset=UTF-8');
    echo $response->toXml();

} catch (DomainException $e) {
    header('Content-Type: text/xml; charset=UTF-8');
    echo SoapResponse::fault($e->getMessage());

} catch (SoapException $e) {
    header('Content-Type: text/xml; charset=UTF-8');
    echo SoapResponse::fault($e);

} catch (\Throwable $e) {
    Application::getInstance()->getExceptionHandler()->writeToLog($e);

    header('Content-Type: text/xml; charset=UTF-8');
    echo SoapResponse::fault('Server error');
}

exit;
